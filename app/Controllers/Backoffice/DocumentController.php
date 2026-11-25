<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * DOC-01 — Dokumen Transaksi & Customer
 *
 * Dua tab terpisah (identitas tidak dicampur dengan lampiran transaksi):
 *   - booking  : booking_documents (invoice, kwitansi, kontrak, surat jalan)
 *   - customer : customer_documents (KTP/SIM/paspor) + verifikasi
 */
class DocumentController extends BaseController
{
    private const PER_PAGE = 20;
    private const MAX_SIZE = 5242880; // 5 MB

    private const BOOKING_TYPES = [
        'INVOICE'       => 'Invoice',
        'RECEIPT'       => 'Kwitansi',
        'CONTRACT'      => 'Kontrak',
        'DELIVERY_NOTE' => 'Surat jalan',
        'OTHER'         => 'Lainnya',
    ];
    private const VISIBILITY = [
        'CUSTOMER' => 'Customer-facing',
        'INTERNAL' => 'Internal',
    ];
    private const VERIF = ['PENDING', 'UNVERIFIED', 'VERIFIED', 'REJECTED'];

    // MIME yang boleh di-upload ke dokumen booking
    private const UPLOAD_MIME = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];
    // MIME yang boleh ditampilkan inline saat membuka file
    private const INLINE_MIME = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    private $conn;
    private ?int $branchId = null;
    private bool $hasVis = false;

    // ===================================================================
    // GET /backoffice/documents
    // ===================================================================
    public function index()
    {
        $this->boot();

        $canBooking  = $this->canBooking();
        $canIdentity = $this->canIdentity();
        if (!$canBooking && !$canIdentity) {
            return redirect()->to(site_url('backoffice/dashboard'))->with('error', 'Anda tidak memiliki akses ke halaman itu.');
        }

        $f   = $this->filters();
        $tab = $f['tab'];
        if ($tab === 'customer' && !$canIdentity) {
            $tab = 'booking';
        }
        if ($tab === 'booking' && !$canBooking) {
            $tab = 'customer';
        }

        $countBooking  = $canBooking ? $this->bookingQuery($f)->countAllResults() : 0;
        $countCustomer = $canIdentity ? $this->customerQuery($f)->countAllResults() : 0;

        $total = $tab === 'booking' ? $countBooking : $countCustomer;
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);
        $off   = ($page - 1) * self::PER_PAGE;

        $rows = [];
        if ($tab === 'booking') {
            $rows = $this->bookingQuery($f)->orderBy('d.created_at', 'DESC')->orderBy('d.id', 'DESC')
                ->limit(self::PER_PAGE, $off)->get()->getResultArray();
            foreach ($rows as &$r) {
                $enc              = id_encode((int) $r['id']);
                $r['enc']         = $enc;
                $r['ext']         = strtolower(pathinfo((string) $r['file_path'], PATHINFO_EXTENSION));
                $path             = $this->resolvePath((string) $r['file_path']);
                $r['size']        = $path ? (int) filesize($path) : null;
                $r['missing']     = $path === null;
                $r['visibility']  = $this->hasVis ? ($r['visibility'] ?? 'INTERNAL') : null;
                $r['file_url']    = site_url('backoffice/documents/file/booking/' . $enc);
                $r['booking_url'] = site_url('backoffice/bookings/' . id_encode((int) $r['booking_id']));
            }
            unset($r);
        } else {
            $rows = $this->customerQuery($f)->orderBy('cd.created_at', 'DESC')->orderBy('cd.id', 'DESC')
                ->limit(self::PER_PAGE, $off)->get()->getResultArray();
            foreach ($rows as &$r) {
                $enc              = id_encode((int) $r['id']);
                $r['enc']         = $enc;
                $r['ext']         = strtolower(pathinfo((string) $r['file_path'], PATHINFO_EXTENSION));
                $r['missing']     = $this->resolvePath((string) $r['file_path']) === null;
                $r['file_url']    = site_url('backoffice/documents/file/customer/' . $enc);
                $r['customer_url'] = admin_can('customer.view') || admin_can('customer.manage') || admin_can('booking.view')
                    ? site_url('backoffice/customers/' . id_encode((int) $r['customer_id'])) : null;
            }
            unset($r);
        }

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/documents/index', [
            'title'         => 'Dokumen',
            'nav'           => 'dokumen',
            'tab'           => $tab,
            'f'             => $f,
            'rows'          => $rows,
            'total'         => $total,
            'page'          => $page,
            'pages'         => $pages,
            'countBooking'  => $countBooking,
            'countCustomer' => $countCustomer,
            'pendingVerif'  => $canIdentity ? $this->pendingCount() : 0,
            'canBooking'    => $canBooking,
            'canIdentity'   => $canIdentity,
            'canManage'     => admin_can('document.manage'),
            'canVerify'     => admin_can('customer.verify'),
            'hasVis'        => $this->hasVis,
            'bookingTypes'  => self::BOOKING_TYPES,
            'visibilities'  => self::VISIBILITY,
            'verifStatuses' => self::VERIF,
            'customerTypes' => $canIdentity ? $this->customerTypes() : [],
            'pageUrl'       => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // ===================================================================
    // GET /backoffice/documents/file/{booking|customer}/{id}[?download=1]
    // ===================================================================
    public function file(string $type, string $seg)
    {
        $this->boot();

        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }

        if ($type === 'booking') {
            if (!$this->canBooking()) {
                return $this->deny();
            }
            $row = $this->bookingQuery($this->emptyFilters())->where('d.id', (int) $id)->get()->getRowArray();
            $name = $row ? (self::BOOKING_TYPES[$row['document_type']] ?? $row['document_type']) . '-' . ($row['invoice_no'] ?? $id) : '';
        } elseif ($type === 'customer') {
            if (!$this->canIdentity()) {
                return $this->deny();
            }
            $row = $this->customerQuery($this->emptyFilters())->where('cd.id', (int) $id)->get()->getRowArray();
            $name = $row ? ('identitas-' . $row['document_type'] . '-' . $id) : '';
        } else {
            throw PageNotFoundException::forPageNotFound();
        }

        if (!$row) {
            throw PageNotFoundException::forPageNotFound();
        }

        $path = $this->resolvePath((string) $row['file_path']);
        if (!$path) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) . ($ext ? '.' . $ext : '');

        $inline = in_array($mime, self::INLINE_MIME, true) && $this->request->getGet('download') !== '1';

        // Akses ke dokumen identitas dicatat untuk audit
        if ($type === 'customer') {
            $this->logActivity('DOCUMENT_VIEW', 'customer_document', (int) $id, 'view', 'Membuka file identitas customer #' . (int) $row['customer_id']);
        }

        return $this->response
            ->setHeader('Content-Type', $inline ? $mime : 'application/octet-stream')
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="' . $safe . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($path));
    }

    // ===================================================================
    // POST /backoffice/documents/upload   (dokumen booking)
    // ===================================================================
    public function upload()
    {
        $this->boot();

        if (!$this->hasVis) {
            return $this->back('error', 'Kolom visibility belum ada. Jalankan file SQL dulu (ALTER TABLE booking_documents).');
        }

        $invoice = trim((string) $this->request->getPost('invoice_no'));
        $type    = (string) $this->request->getPost('document_type');
        $vis     = (string) $this->request->getPost('visibility');

        if ($invoice === '') {
            return $this->back('error', 'Nomor invoice wajib diisi.');
        }
        if (!isset(self::BOOKING_TYPES[$type])) {
            return $this->back('error', 'Pilih jenis dokumen.');
        }
        if (!isset(self::VISIBILITY[$vis])) {
            return $this->back('error', 'Pilih visibilitas dokumen.');
        }

        $q = $this->conn->table('bookings')->select('id, invoice_no')->where('invoice_no', $invoice);
        if ($this->branchId) {
            $q->where('branch_id', $this->branchId);
        }
        $bk = $q->get()->getRowArray();
        if (!$bk) {
            return $this->back('error', 'Booking dengan invoice tersebut tidak ditemukan.');
        }

        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return $this->back('error', 'File belum dipilih atau gagal diunggah.');
        }
        if ($file->getSize() > self::MAX_SIZE) {
            return $this->back('error', 'Ukuran file maksimal 5 MB.');
        }
        $mime = (string) $file->getMimeType();
        if (!isset(self::UPLOAD_MIME[$mime])) {
            return $this->back('error', 'Format file harus PDF, JPG, atau PNG.');
        }

        $rel = 'uploads/booking_documents/' . (int) $bk['id'];
        $dir = WRITEPATH . $rel;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return $this->back('error', 'Folder penyimpanan tidak dapat dibuat.');
        }

        $name = bin2hex(random_bytes(12)) . '.' . self::UPLOAD_MIME[$mime];
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            log_message('error', 'Upload dokumen booking gagal: ' . $e->getMessage());
            return $this->back('error', 'File gagal disimpan.');
        }

        $docNo = trim((string) $this->request->getPost('document_no'));
        $notes = trim((string) $this->request->getPost('notes'));

        $this->conn->table('booking_documents')->insert([
            'booking_id'          => (int) $bk['id'],
            'document_type'       => $type,
            'document_no'         => $docNo !== '' ? mb_substr($docNo, 0, 100) : null,
            'file_path'           => $rel . '/' . $name,
            'visibility'          => $vis,
            'uploaded_by_type'    => 'USER',
            'uploaded_by_user_id' => $this->uid(),
            'notes'               => $notes !== '' ? mb_substr($notes, 0, 255) : null,
        ]);

        $this->logActivity('DOCUMENT_UPLOAD', 'booking', (int) $bk['id'], 'create',
            'Upload dokumen ' . self::BOOKING_TYPES[$type] . ' (' . self::VISIBILITY[$vis] . ') untuk ' . $bk['invoice_no']);

        return $this->back('success', 'Dokumen untuk ' . $bk['invoice_no'] . ' berhasil diunggah.');
    }

    // ===================================================================
    // POST /backoffice/documents/booking/{id}/visibility
    // ===================================================================
    public function visibility(string $seg)
    {
        $this->boot();

        if (!$this->hasVis) {
            return $this->back('error', 'Kolom visibility belum ada. Jalankan file SQL dulu.');
        }

        $vis = (string) $this->request->getPost('visibility');
        if (!isset(self::VISIBILITY[$vis])) {
            return $this->back('error', 'Visibilitas tidak valid.');
        }

        $id  = id_decode($seg);
        $doc = $id ? $this->bookingQuery($this->emptyFilters())->where('d.id', (int) $id)->get()->getRowArray() : null;
        if (!$doc) {
            return $this->back('error', 'Dokumen tidak ditemukan.');
        }

        $this->conn->table('booking_documents')->where('id', (int) $id)->update(['visibility' => $vis]);

        $this->logActivity('DOCUMENT_VISIBILITY', 'booking', (int) $doc['booking_id'], 'update',
            'Visibilitas dokumen #' . (int) $id . ' (' . $doc['invoice_no'] . ') diubah ke ' . self::VISIBILITY[$vis]);

        return $this->back('success', 'Visibilitas dokumen diubah menjadi ' . self::VISIBILITY[$vis] . '.');
    }

    // ===================================================================
    // POST /backoffice/documents/customer/{id}/verify | reject
    // ===================================================================
    public function verifyCustomerDoc(string $seg)
    {
        return $this->decide($seg, true);
    }

    public function rejectCustomerDoc(string $seg)
    {
        return $this->decide($seg, false);
    }

    private function decide(string $seg, bool $approve)
    {
        $this->boot();

        if (!admin_can('customer.verify')) {
            return $this->deny();
        }

        $id  = id_decode($seg);
        $doc = $id ? $this->customerQuery($this->emptyFilters())->where('cd.id', (int) $id)->get()->getRowArray() : null;
        if (!$doc) {
            return $this->back('error', 'Dokumen tidak ditemukan.');
        }

        if ($approve) {
            $this->conn->table('customer_documents')->where('id', (int) $id)->update([
                'is_verified'         => 1,
                'verification_status' => 'VERIFIED',
                'verified_at'         => date('Y-m-d H:i:s'),
                'verified_by'         => $this->uid(),
                'reject_reason'       => null,
            ]);
            $this->logActivity('DOCUMENT_VERIFY', 'customer_document', (int) $id, 'approve', 'Verifikasi dokumen identitas customer #' . (int) $doc['customer_id']);
            return $this->back('success', 'Dokumen identitas diverifikasi.');
        }

        $reason = trim((string) $this->request->getPost('reason'));
        if (mb_strlen($reason) < 3) {
            return $this->back('error', 'Alasan penolakan wajib diisi (minimal 3 karakter).');
        }

        $this->conn->table('customer_documents')->where('id', (int) $id)->update([
            'is_verified'         => 0,
            'verification_status' => 'REJECTED',
            'verified_at'         => date('Y-m-d H:i:s'),
            'verified_by'         => $this->uid(),
            'reject_reason'       => mb_substr($reason, 0, 255),
        ]);
        $this->logActivity('DOCUMENT_VERIFY', 'customer_document', (int) $id, 'reject', 'Tolak dokumen identitas customer #' . (int) $doc['customer_id'] . ': ' . mb_substr($reason, 0, 200));

        return $this->back('success', 'Dokumen identitas ditolak.');
    }

    // ===================================================================
    // Query
    // ===================================================================

    private function filters(): array
    {
        $g    = $this->request->getGet();
        $date = static fn ($v): string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : '';
        $code = static fn ($v): string => (is_string($v) && preg_match('/^[A-Z_]{1,30}$/', $v)) ? $v : '';

        return [
            'tab'        => (($g['tab'] ?? '') === 'customer') ? 'customer' : 'booking',
            'q'          => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
            'type'       => $code($g['type'] ?? ''),
            'visibility' => $code($g['visibility'] ?? ''),
            'status'     => $code($g['status'] ?? ''),
            'from'       => $date($g['from'] ?? ''),
            'to'         => $date($g['to'] ?? ''),
        ];
    }

    private function emptyFilters(): array
    {
        return ['tab' => '', 'q' => '', 'type' => '', 'visibility' => '', 'status' => '', 'from' => '', 'to' => ''];
    }

    private function bookingQuery(array $f)
    {
        $b = $this->conn->table('booking_documents d')
            ->select('d.*, b.invoice_no, b.customer_name_snapshot, u.name AS uploader')
            ->join('bookings b', 'b.id = d.booking_id')
            ->join('users u', 'u.id = d.uploaded_by_user_id', 'left');

        if (!$this->hasVis) {
            // kolom belum ada: supaya view tidak error
            $b->select("'INTERNAL' AS visibility", false);
        }

        if ($this->branchId) {
            $b->where('b.branch_id', $this->branchId);
        }
        if ($f['q'] !== '') {
            $b->groupStart()
                ->like('b.invoice_no', $f['q'])
                ->orLike('d.document_no', $f['q'])
                ->orLike('b.customer_name_snapshot', $f['q'])
                ->groupEnd();
        }
        if ($f['type'] !== '') {
            $b->where('d.document_type', $f['type']);
        }
        if ($f['visibility'] !== '' && $this->hasVis) {
            $b->where('d.visibility', $f['visibility']);
        }
        if ($f['from'] !== '') {
            $b->where('d.created_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $b->where('d.created_at <', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        }

        return $b;
    }

    private function customerQuery(array $f)
    {
        $b = $this->conn->table('customer_documents cd')
            ->select('cd.*, c.name AS customer_name, c.phone AS customer_phone, vu.name AS verified_by_name')
            ->join('customers c', 'c.id = cd.customer_id')
            ->join('users vu', 'vu.id = cd.verified_by', 'left');

        if ($this->branchId) {
            $b->where('EXISTS (SELECT 1 FROM bookings bb WHERE bb.customer_id = c.id AND bb.branch_id = ' . (int) $this->branchId . ')', null, false);
        }
        if ($f['q'] !== '') {
            $b->groupStart()
                ->like('c.name', $f['q'])
                ->orLike('c.phone', $f['q'])
                ->orLike('cd.document_number', $f['q'])
                ->groupEnd();
        }
        if ($f['type'] !== '') {
            $b->where('cd.document_type', $f['type']);
        }
        if ($f['status'] !== '' && in_array($f['status'], self::VERIF, true)) {
            $b->where('cd.verification_status', $f['status']);
        }
        if ($f['from'] !== '') {
            $b->where('cd.created_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $b->where('cd.created_at <', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        }

        return $b;
    }

    private function pendingCount(): int
    {
        return $this->customerQuery($this->emptyFilters())->where('cd.verification_status', 'PENDING')->countAllResults();
    }

    private function customerTypes(): array
    {
        $rows = $this->conn->table('customer_documents')->select('document_type')->distinct()->orderBy('document_type')->get()->getResultArray();
        return array_column($rows, 'document_type');
    }

    // ===================================================================
    // Helper
    // ===================================================================

    private function boot(): void
    {
        helper(['backoffice', 'report']);

        $this->conn     = db_connect();
        $this->branchId = session()->get('admin_branch_id') ? (int) session()->get('admin_branch_id') : null;
        $this->hasVis   = $this->conn->fieldExists('visibility', 'booking_documents');
    }

    private function canBooking(): bool
    {
        return admin_can('document.view') || admin_can('document.manage');
    }

    private function canIdentity(): bool
    {
        return admin_can('customer.verify') || admin_can('customer.manage') || admin_can('customer.view');
    }

    /**
     * Cari file di disk. Lokasi bisa berbeda per modul (writable/ atau public/),
     * jadi dicoba berurutan dan dipastikan tetap berada di dalam folder dasar.
     */
    private function resolvePath(string $rel): ?string
    {
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        if ($rel === '' || strpos($rel, '..') !== false) {
            return null;
        }

        foreach ([WRITEPATH, ROOTPATH . 'writable/', FCPATH] as $base) {
            $baseReal = realpath($base);
            $real     = realpath($base . $rel);
            if ($baseReal && $real && is_file($real) && strpos($real, $baseReal) === 0) {
                return $real;
            }
        }

        return null;
    }

    private function uid(): int
    {
        return (int) session()->get('admin_id');
    }

    private function deny()
    {
        return redirect()->to(site_url('backoffice/dashboard'))->with('error', 'Anda tidak memiliki akses ke halaman itu.');
    }

    private function back(string $type, string $message)
    {
        return redirect()->back()->with($type, $message);
    }

    private function logActivity(string $event, string $entityType, int $entityId, string $action, string $desc): void
    {
        $this->conn->table('activity_logs')->insert([
            'user_id'     => $this->uid(),
            'event_type'  => $event,
            'module'      => 'document',
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'action'      => $action,
            'description' => mb_substr($desc, 0, 1000),
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);
    }
}
