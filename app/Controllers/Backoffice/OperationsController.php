<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use App\Libraries\BookingItemLifecycle;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;

class OperationsController extends BaseController
{
    private const PER_PAGE = 25;

    private $conn;
    private ?int $branchId = null;

    public function assignments()
    {
        $this->boot();

        $statuses = ['PLANNED', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];
        $f = $this->filters($statuses);
        $builder = $this->conn->table('assignments a')
            ->select('a.id, a.assignment_type, a.assignee_name_snapshot, a.user_id, a.resource_id,
                a.start_at, a.end_at, a.status, a.notes, i.item_name_snapshot AS booking_item_name,
                b.id AS booking_id, b.invoice_no,
                b.customer_name_snapshot, b.branch_id, b.start_at AS booking_start, b.end_at AS booking_end')
            ->join('bookings b', 'b.id = a.booking_id');
        $builder->join('booking_items i', 'i.id = a.booking_item_id', 'left');

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $f, ['b.invoice_no', 'b.customer_name_snapshot', 'a.assignee_name_snapshot'], 'a.status', 'a.start_at');
        $data = $this->listPage($builder, 'backoffice/assignments', 'Penugasan (Assignment)', 'ops-assignments', 'penugasan', [
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'assignee_name_snapshot', 'label' => 'Petugas'],
            ['key' => 'assignment_type', 'label' => 'Tugas'],
            ['key' => 'start_at', 'label' => 'Mulai'],
            ['key' => 'end_at', 'label' => 'Selesai'],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'notes', 'label' => 'Catatan'],
        ], $f, $statuses, ['a.start_at', 'a.id']);

        foreach ($data['rows'] as &$row) {
            $assignmentSeg = id_encode((int) $row['id']);
            $row['assignment_seg'] = $assignmentSeg;
            $row['booking_url'] = site_url('backoffice/bookings/' . id_encode((int) $row['booking_id']));
            $row['status_url'] = site_url('backoffice/assignments/' . $assignmentSeg . '/status');
            $row['reassign_url'] = site_url('backoffice/assignments/' . $assignmentSeg . '/reassign');
        }
        unset($row);

        $bookingQuery = $this->conn->table('bookings b')
            ->select('b.id, b.invoice_no, b.customer_name_snapshot, b.status, b.start_at, b.end_at')
            ->whereIn('b.status', ['PENDING', 'CONFIRMED', 'ONGOING'])
            ->orderBy('b.start_at', 'ASC')->limit(300);
        $this->branchScope($bookingQuery, 'b.branch_id');
        $bookingOptions = $bookingQuery->get()->getResultArray();
        $bookingIds = array_map(static fn ($booking) => (int) $booking['id'], $bookingOptions);
        $itemsByBooking = [];
        if ($bookingIds) {
            $itemRows = $this->conn->table('booking_items')
                ->select('id, booking_id, item_name_snapshot, start_at, end_at, quantity')
                ->whereIn('booking_id', $bookingIds)->where('status !=', 'CANCELLED')
                ->orderBy('id')->get()->getResultArray();
            foreach ($itemRows as $item) {
                $item['enc'] = id_encode((int) $item['id']);
                $itemsByBooking[(int) $item['booking_id']][] = $item;
            }
        }
        foreach ($bookingOptions as &$booking) {
            $booking['enc'] = id_encode((int) $booking['id']);
            $booking['items'] = $itemsByBooking[(int) $booking['id']] ?? [];
        }
        unset($booking);

        $userQuery = $this->conn->table('users')->select('id, name')->where('status', 'ACTIVE')->where('deleted_at', null)->orderBy('name');
        if ($this->branchId !== null) {
            $userQuery->groupStart()->where('branch_id', $this->branchId)->orWhere('branch_id', null)->groupEnd();
        }
        $resourceQuery = $this->conn->table('resources')->select('id, resource_name, resource_code, branch_id')
            ->whereIn('resource_type', ['PERSON', 'STAFF'])->where('status', 'AVAILABLE')->where('deleted_at', null)->orderBy('resource_name');
        $this->branchScope($resourceQuery, 'branch_id');

        $data['bookingOptions'] = $bookingOptions;
        $data['userOptions'] = $userQuery->get()->getResultArray();
        $data['resourceOptions'] = $resourceQuery->get()->getResultArray();
        $data['assignmentTypes'] = ['DELIVERY' => 'Antar', 'PICKUP' => 'Jemput', 'DRIVER' => 'Driver', 'TECHNICIAN' => 'Teknisi', 'OTHER' => 'Lainnya'];
        $data['assignUrlBase'] = site_url('backoffice/bookings/__BOOKING__/assign');
        $data['canManage'] = $this->canManageOperations();
        return view('backoffice/operations/assignments', $data);
    }

    public function reassign(string $seg)
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengubah penugasan.');
        }
        $assignmentId = id_decode($seg);
        if (!$assignmentId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('assignments a')
            ->select('a.*, b.branch_id, b.invoice_no')
            ->join('bookings b', 'b.id = a.booking_id')
            ->where('a.id', (int) $assignmentId)
            ->whereIn('a.status', ['PLANNED', 'IN_PROGRESS']);
        $this->branchScope($query, 'b.branch_id');
        $assignment = $query->get()->getRowArray();
        if (!$assignment) {
            return redirect()->to(site_url('backoffice/assignments'))->with('error', 'Penugasan tidak ditemukan atau sudah selesai.');
        }

        $userId = (int) $this->request->getPost('user_id');
        $resourceId = (int) $this->request->getPost('resource_id');
        if (($userId > 0) === ($resourceId > 0)) {
            return redirect()->back()->with('error', 'Pilih tepat satu petugas atau resource person.');
        }

        $assignee = null;
        $field = '';
        $assigneeId = 0;
        if ($userId > 0) {
            $assigneeQuery = $this->conn->table('users')->select('id, name')
                ->where('id', $userId)->where('status', 'ACTIVE')->where('deleted_at', null);
            if ($assignment['branch_id']) {
                $assigneeQuery->groupStart()->where('branch_id', (int) $assignment['branch_id'])->orWhere('branch_id', null)->groupEnd();
            }
            $assignee = $assigneeQuery->get()->getRowArray();
            $field = 'user_id';
            $assigneeId = $userId;
        } else {
            $assigneeQuery = $this->conn->table('resources')->select('id, resource_name, resource_code')
                ->where('id', $resourceId)->whereIn('resource_type', ['PERSON', 'STAFF'])
                ->where('status', 'AVAILABLE')->where('deleted_at', null);
            if ($assignment['branch_id']) {
                $assigneeQuery->groupStart()->where('branch_id', (int) $assignment['branch_id'])->orWhere('branch_id', null)->groupEnd();
            }
            $resource = $assigneeQuery->get()->getRowArray();
            if ($resource) {
                $assignee = ['id' => $resource['id'], 'name' => trim($resource['resource_name'] . ' ' . $resource['resource_code'])];
            }
            $field = 'resource_id';
            $assigneeId = $resourceId;
        }
        if (!$assignee) {
            return redirect()->back()->with('error', 'Petugas/resource tidak aktif atau bukan bagian dari cabang booking.');
        }

        $this->conn->transBegin();
        try {
            if ($this->assignmentConflict($field, $assigneeId, (int) $assignmentId, $assignment['start_at'], $assignment['end_at'])) {
                throw new \DomainException('Petugas/resource sudah memiliki penugasan yang bentrok.');
            }
            $this->conn->table('assignments')->where('id', (int) $assignmentId)->where('status', $assignment['status'])->update([
                'user_id' => $userId > 0 ? (int) $assignee['id'] : null,
                'resource_id' => $resourceId > 0 ? (int) $assignee['id'] : null,
                'assignee_name_snapshot' => $assignee['name'],
            ]);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status penugasan berubah. Muat ulang halaman.');
            }
            $this->logOperation((int) $assignment['booking_id'], 'BOOKING_ASSIGN_REASSIGN', 'assign_reassign',
                "Penugasan pada {$assignment['invoice_no']} dialihkan ke {$assignee['name']}");
            $this->conn->transCommit();
            if ($this->request->getPost('return_to') === 'booking') {
                $bookingUrl = site_url('backoffice/bookings/' . id_encode((int) $assignment['booking_id']));
                return redirect()->to($bookingUrl . '?tab=assignment')->with('success', 'Petugas ditetapkan.');
            }
            return redirect()->to(site_url('backoffice/assignments'))->with('success', 'Penugasan dialihkan.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal mengalihkan penugasan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat mengalihkan penugasan.');
        }
    }

    public function assignmentStatus(string $seg)
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk memperbarui penugasan.');
        }
        $id = id_decode($seg);
        $new = strtoupper((string) $this->request->getPost('status'));
        if (!$id || !in_array($new, ['IN_PROGRESS', 'COMPLETED', 'CANCELLED'], true)) {
            return redirect()->to(site_url('backoffice/assignments'))->with('error', 'Status penugasan tidak valid.');
        }
        $query = $this->conn->table('assignments a')
            ->select('a.id, a.status, a.booking_id, a.user_id, a.resource_id, b.invoice_no, b.branch_id')
            ->join('bookings b', 'b.id = a.booking_id')->where('a.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $assignment = $query->get()->getRowArray();
        $allowed = [
            'PLANNED' => ['IN_PROGRESS', 'CANCELLED'],
            'IN_PROGRESS' => ['COMPLETED', 'CANCELLED'],
        ];
        if (!$assignment || !in_array($new, $allowed[$assignment['status']] ?? [], true)) {
            return redirect()->to(site_url('backoffice/assignments'))->with('error', 'Perubahan status penugasan tidak diizinkan.');
        }
        if ($new === 'IN_PROGRESS' && empty($assignment['user_id']) && empty($assignment['resource_id'])) {
            return redirect()->to(site_url('backoffice/assignments'))->with('error', 'Tetapkan petugas sebelum memulai tugas.');
        }
        $this->conn->transBegin();
        try {
            $this->conn->table('assignments')->where('id', (int) $id)->where('status', $assignment['status'])->update(['status' => $new]);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status penugasan berubah. Muat ulang halaman.');
            }
            $this->logOperation((int) $assignment['booking_id'], 'BOOKING_ASSIGN_STATUS', 'assign_status',
                "Penugasan pada {$assignment['invoice_no']} berubah dari {$assignment['status']} menjadi {$new}");
            $this->conn->transCommit();
            if ($this->request->getPost('return_to') === 'booking') {
                $bookingUrl = site_url('backoffice/bookings/' . id_encode((int) $assignment['booking_id']));
                return redirect()->to($bookingUrl . '?tab=assignment')->with('success', 'Status penugasan diperbarui.');
            }
            return redirect()->to(site_url('backoffice/assignments'))->with('success', 'Status penugasan diperbarui.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->to(site_url('backoffice/assignments'))->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal memperbarui status penugasan: ' . $e->getMessage());
            return redirect()->to(site_url('backoffice/assignments'))->with('error', 'Terjadi kesalahan saat memperbarui penugasan.');
        }
    }

    public function handovers()
    {
        $this->boot();

        $statuses = ['PICKUP', 'RETURN'];
        $f = $this->filters($statuses);
        $queueQuery = $this->conn->table('bookings b')
            ->select('b.id, b.invoice_no, b.customer_name_snapshot, b.status, b.start_at, b.end_at,
                br.branch_name')
            ->join('branches br', 'br.id = b.branch_id', 'left')
            ->whereIn('b.status', ['CONFIRMED', 'ONGOING']);
        $this->branchScope($queueQuery, 'b.branch_id');
        $bookingRows = $queueQuery->orderBy('b.start_at', 'ASC')->get()->getResultArray();
        $queueBookingIds = array_map(static fn ($booking) => (int) $booking['id'], $bookingRows);
        $queueItemsByBooking = [];
        $eventsByBooking = [];
        if ($queueBookingIds) {
            $queueItems = $this->conn->table('booking_items')
                ->select('id, booking_id, item_name_snapshot, start_at, end_at, duration_unit, status')
                ->whereIn('booking_id', $queueBookingIds)->where('status !=', 'CANCELLED')
                ->orderBy('id')->get()->getResultArray();
            foreach ($queueItems as $item) {
                $queueItemsByBooking[(int) $item['booking_id']][] = $item;
            }
            $eventRows = $this->conn->table('handover_details d')
                ->select('h.booking_id, d.booking_item_id, h.handover_type')
                ->join('handovers h', 'h.id = d.handover_id')
                ->whereIn('h.booking_id', $queueBookingIds)->get()->getResultArray();
            foreach ($eventRows as $event) {
                $eventsByBooking[(int) $event['booking_id']][] = $event;
            }
        }

        $queue = [];
        foreach ($bookingRows as $booking) {
            $bookingItems = $queueItemsByBooking[(int) $booking['id']] ?? [];
            $lifecycle = BookingItemLifecycle::summarize(
                $bookingItems,
                $eventsByBooking[(int) $booking['id']] ?? [],
                (string) $booking['status']
            );
            foreach ($bookingItems as $item) {
                $state = $lifecycle['items'][(int) $item['id']] ?? null;
                if (!$state) {
                    continue;
                }
                $type = BookingItemLifecycle::nextAction($state, (string) $booking['status']);
                if (!$type || ($f['status'] !== '' && $f['status'] !== $type)) {
                    continue;
                }
                if ($f['q'] !== '' && stripos(
                    $booking['invoice_no'] . ' ' . $booking['customer_name_snapshot'] . ' ' . $item['item_name_snapshot'],
                    $f['q']
                ) === false) {
                    continue;
                }
                if ($f['from'] !== '' && !empty($item['end_at']) && $item['end_at'] < $f['from'] . ' 00:00:00') {
                    continue;
                }
                if ($f['to'] !== '' && !empty($item['start_at']) && $item['start_at'] > $f['to'] . ' 23:59:59') {
                    continue;
                }

                $bookingSeg = id_encode((int) $booking['id']);
                $itemSeg = id_encode((int) $item['id']);
                $queue[] = [
                    'booking_id' => (int) $booking['id'],
                    'booking_item_id' => (int) $item['id'],
                    'invoice_no' => $booking['invoice_no'],
                    'customer_name_snapshot' => $booking['customer_name_snapshot'],
                    'status' => $booking['status'],
                    'branch_name' => $booking['branch_name'],
                    'item_name_snapshot' => $item['item_name_snapshot'],
                    'start_at' => $item['start_at'],
                    'end_at' => $item['end_at'],
                    'duration_unit' => $item['duration_unit'],
                    'handover_type' => $type,
                    'booking_url'   => site_url('backoffice/bookings/' . $bookingSeg),
                    'form_url'      => site_url('backoffice/handovers/' . $bookingSeg . '?item=' . rawurlencode($itemSeg)),
                    'overdue'       => $type === 'RETURN'
                        && !empty($item['end_at']) && strtotime($item['end_at']) < time(),
                ];
            }
        }
        usort($queue, static fn ($a, $b) => strcmp((string) $a['start_at'], (string) $b['start_at']));
        $queue = array_slice($queue, 0, 200);

        $builder = $this->conn->table('handovers h')
            ->select('h.id, h.handover_type, h.actual_at, h.customer_receiver_name, h.location, h.notes,
                b.id AS booking_id, b.invoice_no, b.customer_name_snapshot, b.start_at, b.end_at,
                br.branch_name, u.name AS handled_by')
            ->join('bookings b', 'b.id = h.booking_id')
            ->join('branches br', 'br.id = b.branch_id', 'left')
            ->join('users u', 'u.id = h.handled_by_user_id', 'left');

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $f, ['b.invoice_no', 'b.customer_name_snapshot', 'h.customer_receiver_name'], 'h.handover_type', 'h.actual_at');
        $data = $this->listPage($builder, 'backoffice/handovers', 'Daftar Serah Terima', 'ops-handovers', 'serah terima', [
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'handover_type', 'label' => 'Jenis'],
            ['key' => 'actual_at', 'label' => 'Waktu aktual'],
            ['key' => 'customer_receiver_name', 'label' => 'Penerima/Pengembali'],
            ['key' => 'handled_by', 'label' => 'Petugas'],
            ['key' => 'detail_url', 'label' => 'Detail', 'linkKey' => 'detail_url', 'linkText' => 'Buka'],
        ], $f, $statuses, ['h.actual_at', 'h.id']);

        foreach ($data['rows'] as &$row) {
            $handoverSeg = id_encode((int) $row['id']);
            $row['booking_url'] = site_url('backoffice/bookings/' . id_encode((int) $row['booking_id']));
            $row['detail_url'] = site_url('backoffice/handovers/detail/' . $handoverSeg);
        }
        unset($row);
        $handoverIds = array_map(static fn ($row) => (int) $row['id'], $data['rows']);
        $itemNamesByHandover = [];
        if ($handoverIds) {
            $detailRows = $this->conn->table('handover_details d')
                ->select('d.handover_id, i.item_name_snapshot')
                ->join('booking_items i', 'i.id = d.booking_item_id', 'left')
                ->whereIn('d.handover_id', $handoverIds)->get()->getResultArray();
            foreach ($detailRows as $detail) {
                if ($detail['item_name_snapshot']) {
                    $itemNamesByHandover[(int) $detail['handover_id']][] = $detail['item_name_snapshot'];
                }
            }
        }
        foreach ($data['rows'] as &$row) {
            $row['item_names'] = $itemNamesByHandover[(int) $row['id']] ?? [];
        }
        unset($row);

        $data['queue'] = $queue;
        $data['filters'] = $f;
        return view('backoffice/operations/handovers', $data);
    }

    public function handover(string $seg)
    {
        $this->boot();
        $bookingId = id_decode($seg);
        if (!$bookingId) {
            throw PageNotFoundException::forPageNotFound();
        }

        $bookingQuery = $this->conn->table('bookings b')
            ->select('b.*')
            ->where('b.id', (int) $bookingId);
        $this->branchScope($bookingQuery, 'b.branch_id');
        $booking = $bookingQuery->get()->getRowArray();
        if (!$booking) {
            throw PageNotFoundException::forPageNotFound();
        }

        $existing = $this->conn->table('handovers')
            ->where('booking_id', (int) $bookingId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
        foreach ($existing as &$handover) {
            $handover['enc'] = id_encode((int) $handover['id']);
        }
        unset($handover);

        $items = $this->conn->table('booking_items')
            ->where('booking_id', (int) $bookingId)
            ->where('status !=', 'CANCELLED')
            ->orderBy('id')
            ->get()->getResultArray();
        $events = $this->conn->table('handover_details d')
            ->select('d.booking_item_id, h.handover_type')
            ->join('handovers h', 'h.id = d.handover_id')
            ->where('h.booking_id', (int) $bookingId)->get()->getResultArray();
        $lifecycle = BookingItemLifecycle::summarize($items, $events, (string) $booking['status']);
        $eligibleItems = [];
        foreach ($items as &$item) {
            $item['enc'] = id_encode((int) $item['id']);
            $item['progress_status'] = $lifecycle['items'][(int) $item['id']]['status'] ?? $item['status'];
            $itemState = $lifecycle['items'][(int) $item['id']] ?? null;
            $item['handover_type'] = $itemState
                ? BookingItemLifecycle::nextAction($itemState, (string) $booking['status'])
                : null;
            if ($item['handover_type']) {
                $eligibleItems[(int) $item['id']] = $item;
            }
        }
        unset($item);

        $requestedItemId = id_decode((string) $this->request->getGet('item'));
        $selectedItem = $requestedItemId ? ($eligibleItems[(int) $requestedItemId] ?? null) : null;
        if (!$selectedItem && $eligibleItems) {
            $selectedItem = reset($eligibleItems);
        }
        $handoverType = $selectedItem['handover_type'] ?? null;

        $allocations = $this->conn->table('booking_resource_allocations a')
            ->select('a.booking_item_id, r.resource_name, r.resource_code')
            ->join('booking_items i', 'i.id = a.booking_item_id')
            ->join('resources r', 'r.id = a.resource_id', 'left')
            ->where('i.booking_id', (int) $bookingId)
            ->whereNotIn('a.allocation_status', ['CANCELLED', 'RELEASED'])
            ->orderBy('a.id')
            ->get()->getResultArray();
        $resourceByItem = [];
        foreach ($allocations as $allocation) {
            $resourceByItem[(int) $allocation['booking_item_id']] = trim(
                (string) ($allocation['resource_name'] ?? '') . ' ' . (string) ($allocation['resource_code'] ?? '')
            );
        }
        foreach ($items as &$item) {
            $item['resource_label'] = $resourceByItem[(int) $item['id']] ?? '—';
        }
        unset($item);
        if ($selectedItem) {
            foreach ($items as $item) {
                if ((int) $item['id'] === (int) $selectedItem['id']) {
                    $selectedItem = $item;
                    break;
                }
            }
        }

        $existingIds = array_map(static fn ($row) => (int) $row['id'], $existing);
        $detailNames = [];
        if ($existingIds) {
            $detailRows = $this->conn->table('handover_details d')
                ->select('d.handover_id, i.item_name_snapshot')
                ->join('booking_items i', 'i.id = d.booking_item_id', 'left')
                ->whereIn('d.handover_id', $existingIds)->get()->getResultArray();
            foreach ($detailRows as $detail) {
                $detailNames[(int) $detail['handover_id']][] = $detail['item_name_snapshot'];
            }
        }
        foreach ($existing as &$handover) {
            $handover['item_names'] = $detailNames[(int) $handover['id']] ?? [];
        }
        unset($handover);

        return view('backoffice/operations/handover_form', [
            'title'        => 'Form Serah Terima & Kondisi',
            'nav'          => 'ops-handovers',
            'booking'      => $booking,
            'bookingSeg'   => $seg,
            'items'        => $items,
            'selectedItem' => $selectedItem,
            'existing'     => $existing,
            'handoverType' => $handoverType,
            'canManage'    => $this->canManageOperations(),
            'postUrl'      => site_url('backoffice/bookings/' . $seg . '/handover'),
            'bookingUrl'   => site_url('backoffice/bookings/' . $seg),
            'nowLocal'     => date('Y-m-d\\TH:i'),
        ]);
    }

    public function handoverDetail(string $seg)
    {
        $this->boot();
        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }

        $query = $this->conn->table('handovers h')
            ->select('h.*, b.id AS booking_id, b.invoice_no, b.customer_name_snapshot, b.branch_id,
                u.name AS handled_by')
            ->join('bookings b', 'b.id = h.booking_id')
            ->join('users u', 'u.id = h.handled_by_user_id', 'left')
            ->where('h.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $handover = $query->get()->getRowArray();

        if (!$handover) {
            throw PageNotFoundException::forPageNotFound();
        }

        $details = $this->conn->table('handover_details d')
            ->select('d.*, i.item_name_snapshot, r.resource_name, r.resource_code')
            ->join('booking_items i', 'i.id = d.booking_item_id')
            ->join('resources r', 'r.id = d.resource_id', 'left')
            ->where('d.handover_id', (int) $id)
            ->orderBy('d.id')
            ->get()->getResultArray();
        $handoverSeg = id_encode((int) $handover['id']);
        $handover['signature_url'] = $handover['signature_path']
            ? site_url('backoffice/handovers/file/' . $handoverSeg . '/signature') : null;
        foreach ($details as &$detail) {
            $detail['photo_url'] = $detail['photo_path']
                ? site_url('backoffice/handovers/file/' . $handoverSeg . '/photo/' . id_encode((int) $detail['id'])) : null;
        }
        unset($detail);

        return view('backoffice/operations/handover_detail', [
            'title'      => 'Detail Serah Terima',
            'nav'        => 'ops-handovers',
            'handover'   => $handover,
            'details'    => $details,
            'bookingUrl' => site_url('backoffice/bookings/' . id_encode((int) $handover['booking_id'])),
        ]);
    }

    public function handoverSignature(string $seg)
    {
        return $this->handoverImage($seg, 'signature');
    }

    public function handoverPhoto(string $seg, string $dseg)
    {
        return $this->handoverImage($seg, 'photo', $dseg);
    }

    public function damages()
    {
        $this->boot();

        $statuses = ['REPORTED', 'REVIEWED', 'CHARGED', 'INVOICED', 'PAID', 'RESOLVED'];
        $f = $this->filters($statuses);
        $builder = $this->conn->table('damages d')
            ->select('d.id, d.damage_type, d.description, d.estimated_cost, d.charged_amount, d.status,
                d.created_at, d.handover_detail_id, d.photo_path AS damage_photo_path, b.id AS booking_id, b.invoice_no,
                b.customer_name_snapshot, b.status AS booking_status, r.id AS resource_id,
                r.resource_name, r.resource_code, hd.condition_status, hd.photo_path,
                h.id AS handover_id, h.handover_type, h.actual_at, u.name AS reported_by')
            ->join('bookings b', 'b.id = d.booking_id')
            ->join('resources r', 'r.id = d.resource_id', 'left')
            ->join('handover_details hd', 'hd.id = d.handover_detail_id', 'left')
            ->join('handovers h', 'h.id = hd.handover_id', 'left')
            ->join('users u', 'u.id = d.created_by_user_id', 'left');

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $f, ['b.invoice_no', 'b.customer_name_snapshot', 'd.description'], 'd.status', 'd.created_at');
        $data = $this->listPage($builder, 'backoffice/damages', 'Kerusakan / Kehilangan', 'ops-damages', 'laporan kerusakan', [
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'resource_name', 'label' => 'Resource'],
            ['key' => 'damage_type', 'label' => 'Jenis'],
            ['key' => 'description', 'label' => 'Deskripsi'],
            ['key' => 'estimated_cost', 'label' => 'Estimasi', 'money' => true],
            ['key' => 'charged_amount', 'label' => 'Dibebankan', 'money' => true],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'created_at', 'label' => 'Dilaporkan'],
        ], $f, $statuses, ['d.created_at', 'd.id']);

        foreach ($data['rows'] as &$row) {
            $row['booking_url'] = site_url('backoffice/bookings/' . id_encode((int) $row['booking_id']));
            $row['damage_seg'] = id_encode((int) $row['id']);
            $row['review_url'] = site_url('backoffice/damages/' . $row['damage_seg'] . '/review');
            $row['charge_url'] = site_url('backoffice/damages/' . $row['damage_seg'] . '/charge');
            $row['close_url'] = site_url('backoffice/damages/' . $row['damage_seg'] . '/close');
            $row['repair_url'] = $row['resource_id']
                ? site_url('backoffice/resources/' . id_encode((int) $row['resource_id']) . '#maintenance') : null;
            $row['evidence_url'] = $row['photo_path'] && $row['handover_id']
                ? site_url('backoffice/handovers/file/' . id_encode((int) $row['handover_id']) . '/photo/' . id_encode((int) $row['handover_detail_id'])) : null;
            if ($row['damage_photo_path']) {
                $row['evidence_url'] = site_url('backoffice/damages/file/' . $row['damage_seg']);
            }
        }
        unset($row);

        $bookingsQuery = $this->conn->table('bookings b')
            ->select('b.id, b.invoice_no, b.customer_name_snapshot, b.status')
            ->whereIn('b.status', ['CONFIRMED', 'ONGOING', 'COMPLETED'])
            ->orderBy('b.created_at', 'DESC')->limit(300);
        $this->branchScope($bookingsQuery, 'b.branch_id');
        $bookings = $bookingsQuery->get()->getResultArray();
        foreach ($bookings as &$booking) {
            $booking['enc'] = id_encode((int) $booking['id']);
        }
        unset($booking);
        $resourceQuery = $this->conn->table('resources')->select('id, resource_name, resource_code, branch_id')
            ->where('deleted_at', null)->orderBy('resource_name');
        $this->branchScope($resourceQuery, 'branch_id');
        $data['bookingOptions'] = $bookings;
        $data['resourceOptions'] = $resourceQuery->get()->getResultArray();
        $requestedBooking = (string) $this->request->getGet('booking');
        $data['prefillBooking'] = null;
        if ($requestedBooking !== '' && id_decode($requestedBooking)) {
            foreach ($bookings as $booking) {
                if ($booking['enc'] === $requestedBooking) {
                    $data['prefillBooking'] = $requestedBooking;
                    break;
                }
            }
        }
        $data['reportUrl'] = site_url('backoffice/damages/report');
        $data['canManage'] = $this->canManageOperations();
        return view('backoffice/operations/damages', $data);
    }

    public function reportDamage()
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk melaporkan kerusakan.');
        }
        $bookingId = id_decode((string) $this->request->getPost('booking_id'));
        if (!$bookingId) {
            return redirect()->back()->withInput()->with('error', 'Pilih booking untuk laporan kerusakan.');
        }
        $bookingQuery = $this->conn->table('bookings')->where('id', (int) $bookingId);
        $this->branchScope($bookingQuery, 'branch_id');
        $booking = $bookingQuery->get()->getRowArray();
        if (!$booking) {
            return redirect()->back()->withInput()->with('error', 'Booking tidak ditemukan.');
        }
        if (!in_array($booking['status'], ['CONFIRMED', 'ONGOING', 'COMPLETED'], true)) {
            return redirect()->back()->withInput()->with('error', 'Laporan kerusakan hanya dapat dibuat untuk booking terkonfirmasi, berjalan, atau selesai.');
        }

        $type = strtoupper(trim((string) $this->request->getPost('damage_type')));
        $description = trim((string) $this->request->getPost('description'));
        $cost = $this->number($this->request->getPost('estimated_cost'));
        $resourceId = (int) $this->request->getPost('resource_id');
        $handoverDetailId = (int) $this->request->getPost('handover_detail_id');
        if (!in_array($type, ['DAMAGE', 'MISSING', 'MINOR_DAMAGE', 'OTHER'], true)
            || mb_strlen($description) < 3 || $cost === null || $cost < 0 || $cost > 999999999999) {
            return redirect()->back()->withInput()->with('error', 'Isi jenis, deskripsi minimal 3 karakter, dan estimasi biaya yang valid.');
        }
        if ($resourceId > 0) {
            $resourceQuery = $this->conn->table('resources')->where('id', $resourceId)->where('deleted_at', null);
            if ($booking['branch_id']) {
                $resourceQuery->groupStart()->where('branch_id', (int) $booking['branch_id'])->orWhere('branch_id', null)->groupEnd();
            }
            if (!$resourceQuery->countAllResults()) {
                return redirect()->back()->withInput()->with('error', 'Resource tidak tersedia di cabang booking ini.');
            }
        }
        if ($handoverDetailId > 0 && !$this->conn->table('handover_details d')
            ->join('handovers h', 'h.id = d.handover_id')
            ->where('d.id', $handoverDetailId)->where('h.booking_id', (int) $bookingId)->countAllResults()) {
            return redirect()->back()->withInput()->with('error', 'Sumber serah terima tidak cocok dengan booking.');
        }

        $relativePhoto = null;
        $absolutePhoto = null;
        $photo = $this->request->getFile('photo');
        if ($photo && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$photo->isValid() || $photo->hasMoved() || $photo->getSize() > 4 * 1024 * 1024
                || !in_array($photo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                return redirect()->back()->withInput()->with('error', 'Foto bukti harus JPG, PNG, atau WebP dan maksimal 4 MB.');
            }
            $target = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'damages' . DIRECTORY_SEPARATOR . (int) $bookingId;
            if (!is_dir($target) && !mkdir($target, 0750, true) && !is_dir($target)) {
                throw new \RuntimeException('Direktori bukti kerusakan tidak dapat dibuat.');
            }
            $name = $photo->getRandomName();
            $photo->move($target, $name);
            $absolutePhoto = $target . DIRECTORY_SEPARATOR . $name;
            $relativePhoto = 'uploads/damages/' . (int) $bookingId . '/' . $name;
        }

        $this->conn->transBegin();
        try {
            $this->conn->table('damages')->insert([
                'booking_id' => (int) $bookingId,
                'handover_detail_id' => $handoverDetailId > 0 ? $handoverDetailId : null,
                'resource_id' => $resourceId > 0 ? $resourceId : null,
                'damage_type' => $type,
                'description' => mb_substr($description, 0, 2000),
                'estimated_cost' => $cost,
                'charged_amount' => 0,
                'status' => 'REPORTED',
                'photo_path' => $relativePhoto,
                'created_by_user_id' => (int) session()->get('admin_id'),
            ]);
            $this->logOperation((int) $bookingId, 'DAMAGE_REPORTED', 'damage_report',
                "Laporan {$type} dibuat untuk {$booking['invoice_no']}: " . mb_substr($description, 0, 300));
            $this->conn->transCommit();
            return redirect()->to(site_url('backoffice/damages'))->with('success', 'Laporan kerusakan dibuat.');
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            if ($absolutePhoto && is_file($absolutePhoto) && !unlink($absolutePhoto)) {
                log_message('error', 'Gagal membersihkan foto laporan kerusakan setelah transaksi gagal.');
            }
            log_message('error', 'Gagal membuat laporan kerusakan: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan saat menyimpan laporan kerusakan.');
        }
    }

    public function damageFile(string $seg)
    {
        $this->boot();
        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('damages d')->select('d.photo_path')
            ->join('bookings b', 'b.id = d.booking_id')->where('d.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $row = $query->get()->getRowArray();
        $relative = $row['photo_path'] ?? null;
        if (!$relative || !preg_match('#^uploads/damages/\d+/[A-Za-z0-9._-]+$#', $relative)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $root = realpath(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'damages');
        $path = realpath(WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative));
        if (!$root || !$path || !is_file($path)
            || strpos(strtolower($path), strtolower($root . DIRECTORY_SEPARATOR)) !== 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Foto bukti kerusakan tidak dapat dibaca.');
        }
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="damage-evidence"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($contents);
    }

    public function reviewDamage(string $seg)
    {
        return $this->updateDamageReview($seg);
    }

    public function createDamageCharge(string $seg)
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin membuat biaya kerusakan.');
        }
        $damageId = id_decode($seg);
        if (!$damageId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('damages d')->select('d.*, b.invoice_no, b.branch_id, hd.booking_item_id')
            ->join('bookings b', 'b.id = d.booking_id')->where('d.id', (int) $damageId);
        $query->join('handover_details hd', 'hd.id = d.handover_detail_id', 'left');
        $this->branchScope($query, 'b.branch_id');
        $damage = $query->get()->getRowArray();
        $amount = $this->number($this->request->getPost('amount'));
        if (!$damage || !$damage['booking_item_id'] || $damage['status'] !== 'REVIEWED'
            || $amount === null || $amount <= 0 || $amount > 999999999999) {
            return redirect()->back()->withInput()->with('error', 'Laporan harus terhubung dengan item yang valid, sudah direview, dan memiliki nominal biaya yang valid.');
        }

        $this->conn->transBegin();
        try {
            $this->conn->table('booking_charges')->insert([
                'booking_id' => (int) $damage['booking_id'],
                'booking_item_id' => $damage['booking_item_id'] ? (int) $damage['booking_item_id'] : null,
                'charge_type' => 'DAMAGE',
                'description' => '[DAMAGE:' . (int) $damageId . '] ' . mb_substr($damage['description'], 0, 235),
                'quantity' => 1,
                'unit_price' => $amount,
                'amount' => $amount,
                'status' => 'PENDING',
                'created_by_user_id' => (int) session()->get('admin_id'),
            ]);
            $this->conn->table('damages')->where('id', (int) $damageId)
                ->where('status', 'REVIEWED')
                ->update(['charged_amount' => 0, 'status' => 'INVOICED']);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status laporan berubah. Muat ulang halaman.');
            }
            (new \App\Libraries\BookingMoney($this->conn))->recalc((int) $damage['booking_id']);
            $this->logOperation((int) $damage['booking_id'], 'DAMAGE_CHARGE_CREATED', 'damage_charge',
                "Biaya kerusakan Rp " . number_format($amount, 0, ',', '.') . " ditambahkan ke {$damage['invoice_no']}");
            $this->conn->transCommit();
            return redirect()->to(site_url('backoffice/damages'))->with('success', 'Biaya kerusakan ditambahkan ke tagihan booking.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal membuat biaya kerusakan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat membuat biaya kerusakan.');
        }
    }

    public function closeDamage(string $seg)
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menutup laporan kerusakan.');
        }
        $damageId = id_decode($seg);
        if (!$damageId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('damages d')->select('d.id, d.booking_id, d.status, b.invoice_no')
            ->join('bookings b', 'b.id = d.booking_id')->where('d.id', (int) $damageId);
        $this->branchScope($query, 'b.branch_id');
        $damage = $query->get()->getRowArray();
        if (!$damage || !in_array($damage['status'], ['REPORTED', 'REVIEWED'], true)) {
            return redirect()->back()->with('error', 'Hanya laporan yang belum ditagihkan yang dapat ditutup.');
        }
        $this->conn->transBegin();
        try {
            $this->conn->table('damages')->where('id', (int) $damageId)
                ->whereIn('status', ['REPORTED', 'REVIEWED'])
                ->update(['status' => 'RESOLVED', 'charged_amount' => 0, 'resolved_at' => date('Y-m-d H:i:s')]);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status laporan berubah. Muat ulang halaman.');
            }
            $this->logOperation((int) $damage['booking_id'], 'DAMAGE_CLOSED', 'damage_close',
                "Laporan kerusakan #{$damageId} ditutup tanpa biaya pada {$damage['invoice_no']}");
            $this->conn->transCommit();
            return redirect()->to(site_url('backoffice/damages'))->with('success', 'Laporan kerusakan ditutup.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal menutup laporan kerusakan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menutup laporan kerusakan.');
        }
    }

    private function updateDamageReview(string $seg)
    {
        $this->boot();
        if (!$this->canManageOperations()) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin mereview kerusakan.');
        }
        $damageId = id_decode($seg);
        if (!$damageId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('damages d')->select('d.id, d.booking_id, d.status, d.description, b.invoice_no')
            ->join('bookings b', 'b.id = d.booking_id')->where('d.id', (int) $damageId);
        $this->branchScope($query, 'b.branch_id');
        $damage = $query->get()->getRowArray();
        $cost = $this->number($this->request->getPost('estimated_cost'));
        $description = trim((string) $this->request->getPost('description'));
        if (!$damage || $damage['status'] !== 'REPORTED' || $cost === null || $cost < 0 || $cost > 999999999999
            || mb_strlen($description) < 3) {
            return redirect()->back()->withInput()->with('error', 'Hanya laporan berstatus REPORTED yang dapat direview dengan data valid.');
        }
        $this->conn->transBegin();
        try {
            $this->conn->table('damages')->where('id', (int) $damageId)->where('status', 'REPORTED')
                ->update(['estimated_cost' => $cost, 'description' => mb_substr($description, 0, 2000), 'status' => 'REVIEWED']);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status laporan berubah. Muat ulang halaman.');
            }
            $this->logOperation((int) $damage['booking_id'], 'DAMAGE_REVIEWED', 'damage_review',
                "Laporan kerusakan #{$damageId} direview pada {$damage['invoice_no']}");
            $this->conn->transCommit();
            return redirect()->to(site_url('backoffice/damages'))->with('success', 'Hasil review disimpan.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal mereview laporan kerusakan: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan review.');
        }
    }

    public function maintenance()
    {
        $this->boot();

        $statuses = ['SCHEDULED', 'IN_PROGRESS', 'DONE', 'CANCELLED'];
        $f = $this->filters($statuses);
        $builder = $this->conn->table('maintenance_records m')
            ->select('m.id, m.maintenance_type, m.start_at, m.end_at, m.status, m.description, m.cost, m.vendor, m.meter_value,
                r.id AS resource_id, r.resource_name, r.resource_code, ci.name AS item_name, br.branch_name')
            ->join('resources r', 'r.id = m.resource_id')
            ->join('catalog_items ci', 'ci.id = r.catalog_item_id')
            ->join('branches br', 'br.id = r.branch_id', 'left');

        $this->branchScope($builder, 'r.branch_id');
        $this->applyFilters($builder, $f, ['r.resource_code', 'r.resource_name', 'ci.name', 'm.description', 'm.vendor'], 'm.status', 'm.start_at');
        $data = $this->listPage($builder, 'backoffice/maintenance', 'Maintenance', 'ops-maintenance', 'maintenance', [
            ['key' => 'resource_name', 'label' => 'Resource', 'linkKey' => 'resource_url'],
            ['key' => 'item_name', 'label' => 'Item'],
            ['key' => 'maintenance_type', 'label' => 'Jenis'],
            ['key' => 'start_at', 'label' => 'Mulai'],
            ['key' => 'end_at', 'label' => 'Selesai'],
            ['key' => 'description', 'label' => 'Pekerjaan'],
            ['key' => 'vendor', 'label' => 'Vendor'],
            ['key' => 'cost', 'label' => 'Biaya', 'money' => true],
            ['key' => 'status', 'label' => 'Status'],
        ], $f, $statuses, ['m.start_at', 'm.id']);

        foreach ($data['rows'] as &$row) {
            $maintenanceSeg = id_encode((int) $row['id']);
            $resourceSeg = id_encode((int) $row['resource_id']);
            $row['resource_url'] = site_url('backoffice/resources/' . id_encode((int) $row['resource_id']));
            $row['status_url'] = site_url('backoffice/resources/' . $resourceSeg . '/maintenance/' . $maintenanceSeg . '/status');
        }
        unset($row);

        $resourceQuery = $this->conn->table('resources r')
            ->select('r.id, r.resource_name, r.resource_code, r.branch_id, ci.name AS item_name')
            ->join('catalog_items ci', 'ci.id = r.catalog_item_id')
            ->where('r.deleted_at', null)->whereNotIn('r.status', ['INACTIVE'])
            ->orderBy('r.resource_name')->limit(500);
        $this->branchScope($resourceQuery, 'r.branch_id');
        $data['resourceOptions'] = $resourceQuery->get()->getResultArray();
        foreach ($data['resourceOptions'] as &$resource) {
            $resource['enc'] = id_encode((int) $resource['id']);
        }
        unset($resource);
        $data['maintenanceTypes'] = ['ROUTINE' => 'Rutin', 'REPAIR' => 'Perbaikan', 'INSPECTION' => 'Inspeksi', 'CLEANING' => 'Pembersihan'];
        $data['maintenanceUrlBase'] = site_url('backoffice/resources/__RESOURCE__/maintenance');
        $data['canManage'] = admin_can('resource.manage') || admin_can('product.manage');
        return view('backoffice/operations/maintenance', $data);
    }

    private function listPage(
        BaseBuilder $builder,
        string $path,
        string $title,
        string $nav,
        string $countLabel,
        array $columns,
        array $filters,
        array $statuses,
        array $orderColumns
    ): array {
        $total = (clone $builder)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        foreach ($orderColumns as $column) {
            $builder->orderBy($column, 'DESC');
        }
        $rows = $builder->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();

        $query = $this->request->getGet();
        unset($query['page']);

        return [
            'title'          => $title,
            'nav'            => $nav,
            'rows'           => $rows,
            'columns'        => $columns,
            'filters'        => $filters,
            'statuses'       => $statuses,
            'showDateFilter' => true,
            'total'          => $total,
            'countLabel'     => $countLabel,
            'page'           => $page,
            'pages'          => $pages,
            'filterUrl'      => site_url($path),
            'pageUrl'        => static fn (int $next): string => site_url($path) . '?' . http_build_query(array_merge($query, ['page' => $next])),
        ];
    }

    private function filters(array $statuses): array
    {
        $get = $this->request->getGet();
        $status = is_string($get['status'] ?? null) ? strtoupper(trim($get['status'])) : '';

        return [
            'q'      => mb_substr(is_string($get['q'] ?? null) ? trim($get['q']) : '', 0, 100),
            'status' => in_array($status, $statuses, true) ? $status : '',
            'from'   => $this->validDate($get['from'] ?? null),
            'to'     => $this->validDate($get['to'] ?? null),
        ];
    }

    private function applyFilters(BaseBuilder $builder, array $filters, array $searchFields, string $statusField, string $dateField): void
    {
        if ($filters['q'] !== '') {
            $builder->groupStart();
            foreach ($searchFields as $index => $field) {
                if ($index === 0) {
                    $builder->like($field, $filters['q']);
                } else {
                    $builder->orLike($field, $filters['q']);
                }
            }
            $builder->groupEnd();
        }
        if ($filters['status'] !== '') {
            $builder->where($statusField, $filters['status']);
        }
        if ($filters['from'] !== '') {
            $builder->where($dateField . ' >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $builder->where($dateField . ' <=', $filters['to'] . ' 23:59:59');
        }
    }

    private function branchScope(BaseBuilder $builder, string $field): void
    {
        if ($this->branchId !== null) {
            $builder->where($field, $this->branchId);
        }
    }

    private function assignmentConflict(string $field, int $assigneeId, int $excludeId, ?string $start, ?string $end): bool
    {
        if (!$start || !$end) {
            return false;
        }
        return $this->conn->table('assignments')
            ->where($field, $assigneeId)
            ->where('id !=', $excludeId)
            ->whereIn('status', ['PLANNED', 'IN_PROGRESS'])
            ->groupStart()->where('start_at <', $end)->orWhere('start_at', null)->groupEnd()
            ->groupStart()->where('end_at >', $start)->orWhere('end_at', null)->groupEnd()
            ->countAllResults() > 0;
    }

    private function logOperation(int $bookingId, string $event, string $action, string $description): void
    {
        $this->conn->table('activity_logs')->insert([
            'user_id' => (int) session()->get('admin_id'),
            'event_type' => $event,
            'module' => 'operations',
            'action' => $action,
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'description' => mb_substr($description, 0, 1000),
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);
    }

    private function number($value): ?float
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = trim((string) $value);
        return $value !== '' && is_numeric($value) ? (float) $value : null;
    }

    private function validDate($value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year) ? $value : '';
    }

    private function canManageOperations(): bool
    {
        return admin_can('operations.manage') || admin_can('booking.manage');
    }

    private function boot(): void
    {
        helper('backoffice');
        $this->conn = db_connect();
        $branch = session()->get('admin_branch_id');
        $this->branchId = $branch ? (int) $branch : null;
    }

    private function handoverImage(string $seg, string $kind, ?string $dseg = null)
    {
        $this->boot();
        $handoverId = id_decode($seg);
        if (!$handoverId) {
            throw PageNotFoundException::forPageNotFound();
        }

        $query = $this->conn->table('handovers h')
            ->select($kind === 'signature' ? 'h.signature_path' : 'd.photo_path')
            ->join('bookings b', 'b.id = h.booking_id');
        if ($kind === 'photo') {
            $detailId = id_decode((string) $dseg);
            if (!$detailId) {
                throw PageNotFoundException::forPageNotFound();
            }
            $query->join('handover_details d', 'd.handover_id = h.id')
                ->where('d.id', (int) $detailId);
        }
        $query->where('h.id', (int) $handoverId);
        $this->branchScope($query, 'b.branch_id');
        $row = $query->get()->getRowArray();
        $relative = $row[$kind === 'signature' ? 'signature_path' : 'photo_path'] ?? null;
        if (!$relative || !preg_match('#^uploads/handovers/\d+/[A-Za-z0-9._-]+$#', $relative)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $root = realpath(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'handovers');
        $path = realpath(WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative));
        if (!$root || !$path || !is_file($path)
            || strpos(strtolower($path), strtolower($root . DIRECTORY_SEPARATOR)) !== 0) {
            throw PageNotFoundException::forPageNotFound();
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('File serah terima tidak dapat dibaca.');
        }
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="handover-image"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($contents);
    }
}
