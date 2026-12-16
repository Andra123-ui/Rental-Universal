<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * RPT-01 Dashboard Laporan      GET /backoffice/reports
 * RPT-02 Laporan Booking        GET /backoffice/reports/bookings
 * RPT-03 Laporan Keuangan       GET /backoffice/reports/finance
 * RPT-04 Utilisasi Resource     GET /backoffice/reports/utilization
 * RPT-05 Laporan Customer       GET /backoffice/reports/customers
 * Export PDF                    GET /backoffice/reports/export/{summary|bookings|finance|utilization|customers}
 *
 * DEFINISI (dipakai konsisten di semua laporan):
 *  - Booking dihitung per tanggal DIBUAT (bookings.created_at).
 *  - Nilai sewa = grand_total - deposit_total (deposit refundable bukan pendapatan).
 *  - Booking CANCELLED / EXPIRED tidak masuk nilai sewa, tetapi tetap dihitung di jumlah & tingkat batal.
 *  - Kas masuk/keluar dihitung dari payments berstatus PAID per tanggal paid_at;
 *    payment_type DEPOSIT dipisahkan dari kas sewa.
 *  - Utilisasi = menit terpakai (allocation aktif x qty) / (menit periode - downtime) x kapasitas.
 */
class ReportController extends BaseController
{
    private const PER_PAGE      = 25;
    private const EXPORT_MAX    = 10000;
    private const MAX_UTIL_DAYS = 92;

    private const DEAD       = "('CANCELLED','EXPIRED')";
    private const LIVE       = "('PENDING','CONFIRMED','ONGOING','COMPLETED')";
    private const CHARGE_OFF = "('WAIVED','CANCELLED','VOID')";

    private const STATUSES = ['PENDING', 'CONFIRMED', 'ONGOING', 'COMPLETED', 'CANCELLED', 'EXPIRED'];
    private const SOURCES  = ['WEB', 'WALKIN', 'PHONE', 'ADMIN'];
    private const ACCOUNTS = ['ACTIVE', 'PENDING', 'SUSPENDED', 'CLOSED'];

    private $conn;
    private ?int $branchId = null;

    // ===================================================================
    // RPT-01 — Dashboard Laporan
    // ===================================================================
    public function index()
    {
        $this->boot();

        $f       = $this->base();
        $finance = $this->canFinance();
        $util    = $this->utilization($f, [], false);

        return view('backoffice/reports/dashboard', $this->common($f, 'dashboard', 'Dashboard Laporan', 'summary') + [
            's'           => $this->summary($f, $finance),
            'trend'       => $this->trend($f),
            'util'        => $util['summary'],
            'utilClamped' => $util['clamped'],
            'finance'     => $finance,
        ]);
    }

    // ===================================================================
    // RPT-02 — Laporan Booking
    // ===================================================================
    public function bookings()
    {
        $this->boot();

        $f = $this->base();
        $x = $this->bookingFilters();
        [$w, $p] = $this->bw($f, $x);

        $statusRows = $this->rows(
            "SELECT b.status, COUNT(*) n, COALESCE(SUM(CASE WHEN b.status NOT IN " . self::DEAD . " THEN b.grand_total - b.deposit_total ELSE 0 END),0) v
               FROM bookings b WHERE $w GROUP BY b.status", $p);
        $byStatus = array_fill_keys(self::STATUSES, ['n' => 0, 'v' => 0]);
        $total = 0;
        $value = 0.0;
        foreach ($statusRows as $r) {
            $byStatus[$r['status']] = ['n' => (int) $r['n'], 'v' => (float) $r['v']];
            $total += (int) $r['n'];
            $value += (float) $r['v'];
        }
        $dead = $byStatus['CANCELLED']['n'] + $byStatus['EXPIRED']['n'];

        $act = $x['status'] === '' ? ' AND b.status NOT IN ' . self::DEAD : '';

        $bySource = $this->rows(
            "SELECT b.booking_source name, COUNT(*) n, COALESCE(SUM(b.grand_total - b.deposit_total),0) v
               FROM bookings b WHERE $w$act GROUP BY b.booking_source ORDER BY n DESC", $p);

        $byItem = $this->rows(
            "SELECT MAX(i.item_name_snapshot) name, COUNT(DISTINCT b.id) n, COALESCE(SUM(i.quantity),0) qty, COALESCE(SUM(i.subtotal),0) v
               FROM booking_items i JOIN bookings b ON b.id = i.booking_id
              WHERE $w$act AND i.status <> 'CANCELLED'
              GROUP BY i.catalog_item_id ORDER BY n DESC, v DESC LIMIT 15", $p);

        $byCategory = $this->rows(
            "SELECT COALESCE(cat.name, 'Tanpa kategori') name, COUNT(DISTINCT b.id) n, COALESCE(SUM(i.subtotal),0) v
               FROM booking_items i
               JOIN bookings b ON b.id = i.booking_id
               JOIN catalog_items ci ON ci.id = i.catalog_item_id
               LEFT JOIN categories cat ON cat.id = ci.category_id
              WHERE $w$act AND i.status <> 'CANCELLED'
              GROUP BY cat.id ORDER BY n DESC, v DESC LIMIT 15", $p);

        $count = (int) ($this->row("SELECT COUNT(*) n FROM bookings b WHERE $w", $p)['n'] ?? 0);
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $this->rows($this->bookingListSql($w) . ' LIMIT ? OFFSET ?', array_merge($p, [self::PER_PAGE, ($page - 1) * self::PER_PAGE]));
        foreach ($rows as &$r) {
            $r['url'] = site_url('backoffice/bookings/' . id_encode((int) $r['id']));
        }
        unset($r);

        $extra = [
            ['name' => 'status', 'label' => 'Status', 'value' => $x['status'], 'options' => $this->opt(self::STATUSES)],
            ['name' => 'source', 'label' => 'Sumber', 'value' => $x['source'], 'options' => $this->opt(self::SOURCES)],
            ['name' => 'category', 'label' => 'Kategori', 'value' => $x['category'], 'options' => $this->categoryOptions()],
            ['name' => 'item', 'label' => 'Item', 'value' => $x['item'], 'options' => $this->itemOptions()],
        ];

        return view('backoffice/reports/bookings', $this->common($f, 'bookings', 'Laporan Booking', 'bookings', $extra) + [
            'byStatus'   => $byStatus,
            'bySource'   => $bySource,
            'byItem'     => $byItem,
            'byCategory' => $byCategory,
            'total'      => $total,
            'dead'       => $dead,
            'value'      => $value,
            'rows'       => $rows,
            'count'      => $count,
            'page'       => $page,
            'pages'      => $pages,
        ]);
    }

    // ===================================================================
    // RPT-03 — Laporan Keuangan
    // ===================================================================
    public function finance()
    {
        $this->boot();

        if (!$this->canFinance()) {
            return redirect()->to(site_url('backoffice/reports'))->with('error', 'Anda tidak memiliki akses ke laporan keuangan.');
        }

        $f = $this->base();
        $x = $this->financeFilters();
        $d = $this->financeData($f, $x);

        $count = (int) ($this->row("SELECT COUNT(*) n FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE {$d['w']}", $d['p'])['n'] ?? 0);
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $this->rows($this->paymentListSql($d['w']) . ' LIMIT ? OFFSET ?', array_merge($d['p'], [self::PER_PAGE, ($page - 1) * self::PER_PAGE]));
        foreach ($rows as &$r) {
            $r['url'] = site_url('backoffice/bookings/' . id_encode((int) $r['booking_id']));
        }
        unset($r);

        $extra = [
            ['name' => 'method', 'label' => 'Metode', 'value' => $x['method'], 'options' => $this->opt($this->distinct('payments', 'method'))],
            ['name' => 'ptype', 'label' => 'Tipe pembayaran', 'value' => $x['ptype'], 'options' => $this->opt($this->distinct('payments', 'payment_type'))],
        ];

        return view('backoffice/reports/finance', $this->common($f, 'finance', 'Laporan Keuangan', 'finance', $extra) + $d + [
            'rows'  => $rows,
            'count' => $count,
            'page'  => $page,
            'pages' => $pages,
        ]);
    }

    // ===================================================================
    // RPT-04 — Utilisasi Resource
    // ===================================================================
    public function utilizationPage()
    {
        $this->boot();

        $f = $this->base();
        $x = $this->utilFilters();
        $u = $this->utilization($f, $x, true);

        $sorted = $u['rows'];
        usort($sorted, static fn ($a, $b) => $b['pct'] <=> $a['pct']);
        $top = array_slice($sorted, 0, 5);
        $low = array_slice(array_reverse($sorted), 0, 5);

        $extra = [
            ['name' => 'item', 'label' => 'Item', 'value' => $x['item'], 'options' => $this->itemOptions()],
            ['name' => 'rtype', 'label' => 'Tipe resource', 'value' => $x['rtype'], 'options' => $this->opt($this->distinct('resources', 'resource_type'))],
        ];

        return view('backoffice/reports/utilization', $this->common($f, 'utilization', 'Utilisasi Resource', 'utilization', $extra) + [
            'u'       => $u,
            'top'     => $top,
            'low'     => $low,
            'clamped' => $u['clamped'],
            'uFrom'   => $u['from'],
            'uTo'     => $u['to'],
        ]);
    }

    // ===================================================================
    // RPT-05 — Laporan Customer
    // ===================================================================
    public function customers()
    {
        $this->boot();

        $f = $this->base();
        $x = $this->customerFilters();
        $d = $this->customerData($f, $x);

        $count = $d['count'];
        $pages = max(1, (int) ceil($count / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $this->customerRows($f, $x, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $canOpen = admin_can('customer.view') || admin_can('customer.manage') || admin_can('booking.view');
        foreach ($rows as &$r) {
            $r['url'] = $canOpen ? site_url('backoffice/customers/' . id_encode((int) $r['id'])) : null;
        }
        unset($r);
        foreach ($d['top'] as &$t) {
            $t['url'] = $canOpen ? site_url('backoffice/customers/' . id_encode((int) $t['id'])) : null;
        }
        unset($t);

        $extra = [
            ['name' => 'account', 'label' => 'Status akun', 'value' => $x['account'], 'options' => ['NONE' => 'Belum punya akun'] + $this->opt(self::ACCOUNTS)],
        ];

        return view('backoffice/reports/customers', $this->common($f, 'customers', 'Laporan Customer', 'customers', $extra) + $d + [
            'rows'  => $rows,
            'page'  => $page,
            'pages' => $pages,
        ]);
    }

    // ===================================================================
    // Export PDF
    // ===================================================================
    public function export(string $key)
    {
        $this->boot();

        if (!in_array($key, ['summary', 'bookings', 'finance', 'utilization', 'customers'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (!admin_can('report.export')) {
            return redirect()->to(site_url('backoffice/reports'))->with('error', 'Anda tidak memiliki izin export (report.export).');
        }
        if ($key === 'finance' && !$this->canFinance()) {
            return redirect()->to(site_url('backoffice/reports'))->with('error', 'Anda tidak memiliki akses ke laporan keuangan.');
        }

        $f = $this->base();
        $head = [];
        $data = [];

        switch ($key) {
            case 'summary':
                $s = $this->summary($f, $this->canFinance());
                $head = ['Metrik', 'Nilai'];
                $data[] = ['Periode', $f['from'] . ' s/d ' . $f['to']];
                $data[] = ['Total booking', $s['total']];
                foreach (self::STATUSES as $st) {
                    $data[] = ['Booking ' . $st, $s['st'][$st] ?? 0];
                }
                $data[] = ['Customer aktif', $s['active_customers']];
                $data[] = ['Customer repeat (>=2 booking)', $s['repeat_customers']];
                if ($this->canFinance()) {
                    $data[] = ['Nilai sewa (di luar deposit)', rpt_rp($s['revenue'])];
                    $data[] = ['Kas masuk sewa', rpt_rp($s['cash_in'])];
                    $data[] = ['Refund sewa', rpt_rp($s['refund'])];
                    $data[] = ['Outstanding', rpt_rp($s['outstanding'])];
                }
                $data[] = ['Utilisasi (%)', $this->utilization($f, [], false)['summary']['pct']];
                break;

            case 'bookings':
                [$w, $p] = $this->bw($f, $this->bookingFilters());
                $head = ['Invoice', 'Dibuat', 'Customer', 'Sumber', 'Mulai', 'Selesai', 'Status', 'Status Bayar', 'Nilai Sewa', 'Grand Total', 'Cabang'];
                foreach ($this->rows($this->bookingListSql($w) . ' LIMIT ' . self::EXPORT_MAX, $p) as $r) {
                    $data[] = [$r['invoice_no'], $r['created_at'], $r['customer_name_snapshot'], $r['booking_source'], $r['start_at'], $r['end_at'],
                        $r['status'], $r['payment_status'], rpt_rp($r['rental_total']), rpt_rp($r['grand_total']), $r['branch_name'] ?? ''];
                }
                break;

            case 'finance':
                $d = $this->financeData($f, $this->financeFilters());
                $head = ['No Pembayaran', 'Dibayar', 'Invoice', 'Customer', 'Tipe', 'Arah', 'Metode', 'Nominal', 'Status', 'Cabang'];
                foreach ($this->rows($this->paymentListSql($d['w']) . ' LIMIT ' . self::EXPORT_MAX, $d['p']) as $r) {
                    $data[] = [$r['payment_no'], $r['paid_at'], $r['invoice_no'], $r['customer_name_snapshot'], $r['payment_type'],
                        $r['direction'], $r['method'], rpt_rp($r['amount']), $r['status'], $r['branch_name'] ?? ''];
                }
                break;

            case 'utilization':
                $u = $this->utilization($f, $this->utilFilters(), false);
                $head = ['Kode', 'Resource', 'Item', 'Tipe', 'Cabang', 'Kapasitas', 'Jam Terpakai', 'Jam Downtime', 'Utilisasi (%)'];
                foreach ($u['rows'] as $r) {
                    $data[] = [$r['resource_code'], $r['resource_name'], $r['item_name'], $r['resource_type'], $r['branch_name'] ?? '',
                        $r['cap'], round($r['booked_min'] / 60, 1), round($r['down_min'] / 60, 1), $r['pct']];
                }
                break;

            case 'customers':
                $head = ['Nama', 'Telepon (disamarkan)', 'Status Akun', 'Telepon Terverifikasi', 'Booking (periode)', 'Nilai Sewa (periode)', 'Booking Terakhir', 'Login Terakhir'];
                foreach ($this->customerRows($f, $this->customerFilters(), self::EXPORT_MAX, 0) as $r) {
                    $data[] = [$r['name'], rpt_mask_phone($r['phone'], '***'), $r['acc_status'] ?: 'TANPA AKUN',
                        $r['phone_verified_at'] ? 'YA' : 'TIDAK', $r['bookings'], rpt_rp($r['value']), $r['last_booking'], $r['last_login_at']];
                }
                break;
        }

        $titles = [
            'summary'     => 'Dashboard Laporan',
            'bookings'    => 'Laporan Booking',
            'finance'     => 'Laporan Keuangan',
            'utilization' => 'Utilisasi Resource',
            'customers'   => 'Laporan Customer',
        ];

        $branchName = 'Semua cabang';
        if ($f['branch']) {
            $branch = $this->conn->table('branches')->select('branch_name')->where('id', $f['branch'])->get()->getRowArray();
            $branchName = $branch['branch_name'] ?? 'Cabang #' . $f['branch'];
        }

        $html = view('backoffice/reports/export_pdf', [
            'title'      => $titles[$key],
            'key'        => $key,
            'f'          => $f,
            'branchName' => $branchName,
            'head'       => $head,
            'data'       => $data,
        ]);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $pdf = $dompdf->output();

        $this->conn->table('activity_logs')->insert([
            'user_id'     => (int) session()->get('admin_id'),
            'event_type'  => 'REPORT_EXPORT',
            'module'      => 'report',
            'entity_type' => null,
            'entity_id'   => null,
            'action'      => 'export_pdf',
            'description' => 'Export PDF laporan ' . $key . ' ' . $f['from'] . ' s/d ' . $f['to'] . ' (' . count($data) . ' baris)',
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);

        $filename = 'laporan-' . $key . '-' . $f['from'] . '-sd-' . $f['to'] . '.pdf';
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setStatusCode(200)
            ->setBody($pdf);
    }

    // ===================================================================
    // DATA — RPT-01
    // ===================================================================

    private function summary(array $f, bool $finance): array
    {
        [$w, $p] = $this->bw($f);

        $st = $this->row(
            "SELECT COUNT(*) total,
                    COALESCE(SUM(b.status='PENDING'),0) PENDING, COALESCE(SUM(b.status='CONFIRMED'),0) CONFIRMED,
                    COALESCE(SUM(b.status='ONGOING'),0) ONGOING, COALESCE(SUM(b.status='COMPLETED'),0) COMPLETED,
                    COALESCE(SUM(b.status='CANCELLED'),0) CANCELLED, COALESCE(SUM(b.status='EXPIRED'),0) EXPIRED
               FROM bookings b WHERE $w", $p);

        $s = [
            'total' => (int) ($st['total'] ?? 0),
            'st'    => [],
        ];
        foreach (self::STATUSES as $k) {
            $s['st'][$k] = (int) ($st[$k] ?? 0);
        }

        $cust = $this->row(
            "SELECT COUNT(*) active, COALESCE(SUM(t.n >= 2),0) repeat_n
               FROM (SELECT b.customer_id, COUNT(*) n FROM bookings b
                      WHERE $w AND b.status NOT IN " . self::DEAD . " GROUP BY b.customer_id) t", $p);
        $s['active_customers'] = (int) ($cust['active'] ?? 0);
        $s['repeat_customers'] = (int) ($cust['repeat_n'] ?? 0);

        $s['topItems'] = $this->rows(
            "SELECT MAX(i.item_name_snapshot) name, COUNT(DISTINCT b.id) n, COALESCE(SUM(i.quantity),0) qty, COALESCE(SUM(i.subtotal),0) v
               FROM booking_items i JOIN bookings b ON b.id = i.booking_id
              WHERE $w AND b.status NOT IN " . self::DEAD . " AND i.status <> 'CANCELLED'
              GROUP BY i.catalog_item_id ORDER BY n DESC, v DESC LIMIT 5", $p);

        $bc = $f['branch'] ? ' AND b.branch_id = ?' : '';
        $bp = $f['branch'] ? [$f['branch']] : [];

        $s['alerts'] = [
            'overdue' => (int) ($this->row("SELECT COUNT(*) n FROM bookings b WHERE b.status = 'ONGOING' AND b.end_at < NOW()$bc", $bp)['n'] ?? 0),
            'maint'   => (int) ($this->row(
                "SELECT COUNT(*) n FROM maintenance_records m JOIN resources r ON r.id = m.resource_id
                  WHERE m.status IN ('SCHEDULED','IN_PROGRESS') AND m.start_at < DATE_ADD(NOW(), INTERVAL 7 DAY)
                    AND (m.end_at IS NULL OR m.end_at > NOW())" . ($f['branch'] ? ' AND r.branch_id = ?' : ''), $bp)['n'] ?? 0),
            'blackout' => (int) ($this->row(
                "SELECT COUNT(*) n FROM blackout_periods bp
                  WHERE bp.status = 'ACTIVE' AND bp.start_at < DATE_ADD(NOW(), INTERVAL 7 DAY) AND bp.end_at > NOW()"
                . ($f['branch'] ? ' AND (bp.branch_id = ? OR bp.branch_id IS NULL)' : ''), $bp)['n'] ?? 0),
        ];

        $s['revenue'] = $s['cash_in'] = $s['refund'] = $s['outstanding'] = 0.0;
        $s['mix'] = [];
        $s['alerts']['unpaid_n'] = $s['alerts']['unpaid_v'] = $s['alerts']['pending_pay'] = 0;

        if ($finance) {
            $s['revenue'] = (float) ($this->row("SELECT COALESCE(SUM(b.grand_total - b.deposit_total),0) v FROM bookings b WHERE $w AND b.status NOT IN " . self::DEAD, $p)['v'] ?? 0);
            $s['outstanding'] = (float) ($this->row("SELECT COALESCE(SUM(b.balance_due),0) v FROM bookings b WHERE $w AND b.status IN " . self::LIVE, $p)['v'] ?? 0);

            [$pw, $pp] = $this->pw($f);
            $c = $this->row(
                "SELECT COALESCE(SUM(CASE WHEN p.direction='IN' AND p.payment_type <> 'DEPOSIT' THEN p.amount ELSE 0 END),0) cin,
                        COALESCE(SUM(CASE WHEN p.direction='OUT' AND p.payment_type <> 'DEPOSIT' THEN p.amount ELSE 0 END),0) cout
                   FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE $pw", $pp);
            $s['cash_in'] = (float) ($c['cin'] ?? 0);
            $s['refund']  = (float) ($c['cout'] ?? 0);

            $s['mix'] = $this->rows(
                "SELECT p.method name, COUNT(*) n, COALESCE(SUM(p.amount),0) v
                   FROM payments p JOIN bookings b ON b.id = p.booking_id
                  WHERE $pw AND p.direction = 'IN' AND p.payment_type <> 'DEPOSIT'
                  GROUP BY p.method ORDER BY v DESC", $pp);

            $u = $this->row("SELECT COUNT(*) n, COALESCE(SUM(b.balance_due),0) v FROM bookings b WHERE b.status IN ('CONFIRMED','ONGOING','COMPLETED') AND b.balance_due > 0$bc", $bp);
            $s['alerts']['unpaid_n'] = (int) ($u['n'] ?? 0);
            $s['alerts']['unpaid_v'] = (float) ($u['v'] ?? 0);
            $s['alerts']['pending_pay'] = (int) ($this->row("SELECT COUNT(*) n FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.status = 'PENDING'$bc", $bp)['n'] ?? 0);
        }

        return $s;
    }

    private function trend(array $f): array
    {
        $monthly = $f['days'] > 62;
        $fmt     = $monthly ? '%Y-%m' : '%Y-%m-%d';

        $keys = [];
        $cur  = strtotime($monthly ? date('Y-m-01', strtotime($f['from'])) : $f['from']);
        $end  = strtotime($f['to']);
        while ($cur <= $end) {
            $keys[] = date($monthly ? 'Y-m' : 'Y-m-d', $cur);
            $cur    = strtotime($monthly ? '+1 month' : '+1 day', $cur);
        }

        [$w, $p] = $this->bw($f);
        $db = $this->rows(
            "SELECT DATE_FORMAT(b.created_at, '$fmt') k, COUNT(*) n,
                    COALESCE(SUM(CASE WHEN b.status NOT IN " . self::DEAD . " THEN b.grand_total - b.deposit_total ELSE 0 END),0) v
               FROM bookings b WHERE $w GROUP BY k", $p);
        $map = [];
        foreach ($db as $r) {
            $map[$r['k']] = $r;
        }

        $labels = $n = $v = [];
        foreach ($keys as $k) {
            $labels[] = date($monthly ? 'M Y' : 'd M', strtotime($monthly ? $k . '-01' : $k));
            $n[]      = (int) ($map[$k]['n'] ?? 0);
            $v[]      = (float) ($map[$k]['v'] ?? 0);
        }

        return ['labels' => $labels, 'bookings' => $n, 'revenue' => $v, 'monthly' => $monthly];
    }

    // ===================================================================
    // DATA — RPT-02
    // ===================================================================

    private function bookingFilters(): array
    {
        $g = $this->request->getGet();
        return [
            'status'   => in_array($g['status'] ?? '', self::STATUSES, true) ? $g['status'] : '',
            'source'   => in_array($g['source'] ?? '', self::SOURCES, true) ? $g['source'] : '',
            'item'     => ctype_digit((string) ($g['item'] ?? '')) ? (string) (int) $g['item'] : '',
            'category' => ctype_digit((string) ($g['category'] ?? '')) ? (string) (int) $g['category'] : '',
        ];
    }

    /** WHERE bookings (alias b) untuk periode + cabang + filter tambahan. */
    private function bw(array $f, array $x = []): array
    {
        $w = 'b.created_at >= ? AND b.created_at < ?';
        $p = [$f['fromDt'], $f['toDt']];

        if ($f['branch']) {
            $w .= ' AND b.branch_id = ?';
            $p[] = $f['branch'];
        }
        if (!empty($x['status'])) {
            $w .= ' AND b.status = ?';
            $p[] = $x['status'];
        }
        if (!empty($x['source'])) {
            $w .= ' AND b.booking_source = ?';
            $p[] = $x['source'];
        }
        if (!empty($x['item'])) {
            $w .= ' AND EXISTS (SELECT 1 FROM booking_items bi WHERE bi.booking_id = b.id AND bi.catalog_item_id = ?)';
            $p[] = (int) $x['item'];
        }
        if (!empty($x['category'])) {
            $w .= ' AND EXISTS (SELECT 1 FROM booking_items bi JOIN catalog_items ci ON ci.id = bi.catalog_item_id WHERE bi.booking_id = b.id AND ci.category_id = ?)';
            $p[] = (int) $x['category'];
        }

        return [$w, $p];
    }

    private function bookingListSql(string $w): string
    {
        return "SELECT b.id, b.invoice_no, b.customer_name_snapshot, b.booking_source, b.start_at, b.end_at, b.status, b.payment_status,
                       b.grand_total, b.deposit_total, (b.grand_total - b.deposit_total) AS rental_total, b.created_at, br.branch_name
                  FROM bookings b LEFT JOIN branches br ON br.id = b.branch_id
                 WHERE $w ORDER BY b.created_at DESC, b.id DESC";
    }

    // ===================================================================
    // DATA — RPT-03
    // ===================================================================

    private function financeFilters(): array
    {
        $g = $this->request->getGet();
        $clean = static fn ($v): string => (is_string($v) && preg_match('/^[A-Za-z0-9_]{1,30}$/', $v)) ? $v : '';
        return ['method' => $clean($g['method'] ?? ''), 'ptype' => $clean($g['ptype'] ?? '')];
    }

    /** WHERE payments (alias p) + bookings (alias b): hanya PAID, per paid_at. */
    private function pw(array $f, array $x = []): array
    {
        $w = "p.status = 'PAID' AND p.paid_at >= ? AND p.paid_at < ?";
        $p = [$f['fromDt'], $f['toDt']];

        if ($f['branch']) {
            $w .= ' AND b.branch_id = ?';
            $p[] = $f['branch'];
        }
        if (!empty($x['method'])) {
            $w .= ' AND p.method = ?';
            $p[] = $x['method'];
        }
        if (!empty($x['ptype'])) {
            $w .= ' AND p.payment_type = ?';
            $p[] = $x['ptype'];
        }

        return [$w, $p];
    }

    private function paymentListSql(string $w): string
    {
        return "SELECT p.id, p.booking_id, p.payment_no, p.payment_type, p.direction, p.method, p.amount, p.status, p.paid_at,
                       b.invoice_no, b.customer_name_snapshot, br.branch_name
                  FROM payments p
                  JOIN bookings b ON b.id = p.booking_id
                  LEFT JOIN branches br ON br.id = b.branch_id
                 WHERE $w ORDER BY p.paid_at DESC, p.id DESC";
    }

    private function financeData(array $f, array $x): array
    {
        [$w, $p]   = $this->pw($f, $x);
        [$bw, $bp] = $this->bw($f);

        $sum = $this->row(
            "SELECT COALESCE(SUM(CASE WHEN p.direction='IN'  AND p.payment_type <> 'DEPOSIT' THEN p.amount ELSE 0 END),0) rental_in,
                    COALESCE(SUM(CASE WHEN p.direction='OUT' AND p.payment_type <> 'DEPOSIT' THEN p.amount ELSE 0 END),0) refund_out,
                    COALESCE(SUM(CASE WHEN p.direction='IN'  AND p.payment_type =  'DEPOSIT' THEN p.amount ELSE 0 END),0) dep_in,
                    COALESCE(SUM(CASE WHEN p.direction='OUT' AND p.payment_type =  'DEPOSIT' THEN p.amount ELSE 0 END),0) dep_out
               FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE $w", $p);

        $bc = $f['branch'] ? ' AND b.branch_id = ?' : '';
        $bpp = $f['branch'] ? [$f['branch']] : [];

        $billed = (float) ($this->row("SELECT COALESCE(SUM(b.grand_total - b.deposit_total),0) v FROM bookings b WHERE $bw AND b.status NOT IN " . self::DEAD, $bp)['v'] ?? 0);
        $outstanding = (float) ($this->row("SELECT COALESCE(SUM(b.balance_due),0) v FROM bookings b WHERE $bw AND b.status IN " . self::LIVE, $bp)['v'] ?? 0);

        // Saldo deposit ditahan: seluruh waktu (bukan hanya periode)
        $held = $this->row(
            "SELECT COALESCE(SUM(CASE WHEN p.direction='IN' THEN p.amount ELSE -p.amount END),0) v
               FROM payments p JOIN bookings b ON b.id = p.booking_id
              WHERE p.status = 'PAID' AND p.payment_type = 'DEPOSIT'$bc", $bpp);

        $withheld = $this->row(
            "SELECT COALESCE(SUM(d.charged_amount),0) v FROM damages d JOIN bookings b ON b.id = d.booking_id
              WHERE d.status IN ('CHARGED','INVOICED','PAID') AND d.created_at >= ? AND d.created_at < ?$bc",
            array_merge([$f['fromDt'], $f['toDt']], $bpp));

        $pending = $this->row(
            "SELECT COUNT(*) n, COALESCE(SUM(p.amount),0) v FROM payments p JOIN bookings b ON b.id = p.booking_id
              WHERE p.status = 'PENDING' AND p.direction = 'IN'$bc", $bpp);

        $charges = $this->rows(
            "SELECT c.charge_type name, COUNT(*) n, COALESCE(SUM(c.amount),0) v
               FROM booking_charges c JOIN bookings b ON b.id = c.booking_id
              WHERE c.created_at >= ? AND c.created_at < ? AND c.status NOT IN " . self::CHARGE_OFF . "$bc
              GROUP BY c.charge_type ORDER BY v DESC",
            array_merge([$f['fromDt'], $f['toDt']], $bpp));

        $methods = $this->rows(
            "SELECT p.method name, COUNT(*) n,
                    COALESCE(SUM(CASE WHEN p.direction='IN'  THEN p.amount ELSE 0 END),0) v_in,
                    COALESCE(SUM(CASE WHEN p.direction='OUT' THEN p.amount ELSE 0 END),0) v_out
               FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE $w
              GROUP BY p.method ORDER BY v_in DESC", $p);

        // Arus kas per hari / bulan (tanpa deposit)
        $monthly = $f['days'] > 62;
        $fmt     = $monthly ? '%Y-%m' : '%Y-%m-%d';
        $keys    = [];
        $cur     = strtotime($monthly ? date('Y-m-01', strtotime($f['from'])) : $f['from']);
        $end     = strtotime($f['to']);
        while ($cur <= $end) {
            $keys[] = date($monthly ? 'Y-m' : 'Y-m-d', $cur);
            $cur    = strtotime($monthly ? '+1 month' : '+1 day', $cur);
        }
        $cf = $this->rows(
            "SELECT DATE_FORMAT(p.paid_at, '$fmt') k,
                    COALESCE(SUM(CASE WHEN p.direction='IN'  THEN p.amount ELSE 0 END),0) v_in,
                    COALESCE(SUM(CASE WHEN p.direction='OUT' THEN p.amount ELSE 0 END),0) v_out
               FROM payments p JOIN bookings b ON b.id = p.booking_id
              WHERE $w AND p.payment_type <> 'DEPOSIT' GROUP BY k", $p);
        $map = [];
        foreach ($cf as $r) {
            $map[$r['k']] = $r;
        }
        $labels = $cin = $cout = [];
        foreach ($keys as $k) {
            $labels[] = date($monthly ? 'M Y' : 'd M', strtotime($monthly ? $k . '-01' : $k));
            $cin[]    = (float) ($map[$k]['v_in'] ?? 0);
            $cout[]   = (float) ($map[$k]['v_out'] ?? 0);
        }

        return [
            'w'           => $w,
            'p'           => $p,
            'sum'         => $sum,
            'billed'      => $billed,
            'outstanding' => $outstanding,
            'depHeld'     => (float) ($held['v'] ?? 0),
            'withheld'    => (float) ($withheld['v'] ?? 0),
            'pendingN'    => (int) ($pending['n'] ?? 0),
            'pendingV'    => (float) ($pending['v'] ?? 0),
            'charges'     => $charges,
            'methods'     => $methods,
            'cash'        => ['labels' => $labels, 'in' => $cin, 'out' => $cout],
        ];
    }

    // ===================================================================
    // DATA — RPT-04
    // ===================================================================

    private function utilFilters(): array
    {
        $g = $this->request->getGet();
        return [
            'item'  => ctype_digit((string) ($g['item'] ?? '')) ? (string) (int) $g['item'] : '',
            'rtype' => (is_string($g['rtype'] ?? null) && preg_match('/^[A-Z_]{1,25}$/', $g['rtype'])) ? $g['rtype'] : '',
        ];
    }

    private function utilization(array $f, array $x, bool $timeline): array
    {
        $clamped = false;
        if ($f['days'] > self::MAX_UTIL_DAYS) {
            $clamped        = true;
            $f['from']      = date('Y-m-d', strtotime($f['to'] . ' -' . (self::MAX_UTIL_DAYS - 1) . ' days'));
            $f['fromDt']    = $f['from'] . ' 00:00:00';
            $f['days']      = self::MAX_UTIL_DAYS;
        }

        $totalMin = (int) round((strtotime($f['toDt']) - strtotime($f['fromDt'])) / 60);

        $where = ' r.deleted_at IS NULL';
        $b     = ['from' => $f['fromDt'], 'to' => $f['toDt']];
        if ($f['branch']) {
            $where .= ' AND r.branch_id = :branch:';
            $b['branch'] = $f['branch'];
        }
        if (!empty($x['item'])) {
            $where .= ' AND r.catalog_item_id = :item:';
            $b['item'] = (int) $x['item'];
        }
        if (!empty($x['rtype'])) {
            $where .= ' AND r.resource_type = :rtype:';
            $b['rtype'] = $x['rtype'];
        }

        $rows = $this->rows(
            "SELECT r.id, r.resource_code, r.resource_name, r.resource_type, r.capacity, br.branch_name, ci.name item_name,
                    COALESCE((SELECT SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(a.start_at, :from:), LEAST(a.end_at, :to:))) * a.allocated_qty)
                                FROM booking_resource_allocations a
                               WHERE a.resource_id = r.id AND a.allocation_status NOT IN ('CANCELLED','RELEASED')
                                 AND a.start_at < :to: AND a.end_at > :from:), 0) AS booked_min,
                    COALESCE((SELECT SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(bp.start_at, :from:), LEAST(bp.end_at, :to:))))
                                FROM blackout_periods bp
                               WHERE bp.status = 'ACTIVE' AND bp.block_type = 'FULL'
                                 AND (bp.resource_id = r.id
                                      OR (bp.resource_id IS NULL AND bp.catalog_item_id = r.catalog_item_id)
                                      OR (bp.resource_id IS NULL AND bp.catalog_item_id IS NULL AND bp.branch_id = r.branch_id))
                                 AND bp.start_at < :to: AND bp.end_at > :from:), 0) AS blackout_min,
                    COALESCE((SELECT SUM(GREATEST(0, TIMESTAMPDIFF(MINUTE, GREATEST(m.start_at, :from:), LEAST(COALESCE(m.end_at, :to:), :to:))))
                                FROM maintenance_records m
                               WHERE m.resource_id = r.id AND m.status <> 'CANCELLED'
                                 AND m.start_at < :to: AND COALESCE(m.end_at, :to:) > :from:), 0) AS maint_min
               FROM resources r
               JOIN catalog_items ci ON ci.id = r.catalog_item_id
               LEFT JOIN branches br ON br.id = r.branch_id
              WHERE $where
              ORDER BY r.resource_code
              LIMIT 500", $b);

        $sumBooked = $sumAvail = $sumDown = $sumCap = 0.0;
        $idle = 0;
        foreach ($rows as &$r) {
            $cap    = max(1.0, (float) ($r['capacity'] ?? 1));
            $down   = min($totalMin, (int) $r['blackout_min'] + (int) $r['maint_min']);
            $avail  = max(1, $totalMin - $down) * $cap;
            $booked = (float) $r['booked_min'];

            $r['cap']        = $cap;
            $r['booked_min'] = $booked;
            $r['down_min']   = $down;
            $r['pct']        = min(100.0, round($booked / $avail * 100, 1));

            $sumBooked += $booked;
            $sumAvail  += $avail;
            $sumDown   += $down;
            $sumCap    += $cap;
            if ($booked <= 0) {
                $idle++;
            }
        }
        unset($r);

        $out = [
            'rows'    => $rows,
            'clamped' => $clamped,
            'from'    => $f['from'],
            'to'      => $f['to'],
            'summary' => [
                'pct'       => $sumAvail > 0 ? min(100.0, round($sumBooked / $sumAvail * 100, 1)) : 0.0,
                'resources' => count($rows),
                'booked_h'  => round($sumBooked / 60, 1),
                'down_h'    => round($sumDown / 60, 1),
                'idle'      => $idle,
            ],
            'timeline' => ['labels' => [], 'pct' => []],
        ];

        if ($timeline && $rows && $sumCap > 0) {
            $allocs = $this->rows(
                "SELECT a.start_at, a.end_at, a.allocated_qty q
                   FROM booking_resource_allocations a JOIN resources r ON r.id = a.resource_id
                  WHERE a.allocation_status NOT IN ('CANCELLED','RELEASED')
                    AND a.start_at < :to: AND a.end_at > :from: AND $where", $b);

            $parsed = [];
            foreach ($allocs as $a) {
                $parsed[] = [strtotime($a['start_at']), strtotime($a['end_at']), (float) $a['q']];
            }

            $cur = strtotime($f['from']);
            $end = strtotime($f['to']);
            while ($cur <= $end) {
                $ds   = $cur;
                $de   = strtotime('+1 day', $cur);
                $busy = 0.0;
                foreach ($parsed as [$s, $e, $q]) {
                    $os = max($s, $ds);
                    $oe = min($e, $de);
                    if ($oe > $os) {
                        $busy += ($oe - $os) / 86400 * $q;
                    }
                }
                $out['timeline']['labels'][] = date('d M', $ds);
                $out['timeline']['pct'][]    = min(100.0, round($busy / $sumCap * 100, 1));
                $cur = $de;
            }
        }

        return $out;
    }

    // ===================================================================
    // DATA — RPT-05
    // ===================================================================

    private function customerFilters(): array
    {
        $g   = $this->request->getGet();
        $acc = $g['account'] ?? '';
        return ['account' => ($acc === 'NONE' || in_array($acc, self::ACCOUNTS, true)) ? $acc : ''];
    }

    private function custBinds(array $f, array $x = []): array
    {
        $b = ['from' => $f['fromDt'], 'to' => $f['toDt']];
        if ($f['branch']) {
            $b['branch'] = $f['branch'];
        }
        if (!empty($x['account']) && $x['account'] !== 'NONE') {
            $b['acc'] = $x['account'];
        }
        return $b;
    }

    /** Batasi customer ke yang pernah bertransaksi di cabang admin. */
    private function custScope(array $f): string
    {
        return $f['branch']
            ? ' AND EXISTS (SELECT 1 FROM bookings sb WHERE sb.customer_id = c.id AND sb.branch_id = :branch:)'
            : '';
    }

    private function customerData(array $f, array $x): array
    {
        $b     = $this->custBinds($f, $x);
        $scope = $this->custScope($f);
        $bb    = $f['branch'] ? ' AND b.branch_id = :branch:' : '';

        $new = (int) ($this->row(
            "SELECT COUNT(*) n FROM customers c WHERE c.created_at >= :from: AND c.created_at < :to:$scope", $b)['n'] ?? 0);

        $act = $this->row(
            "SELECT COUNT(*) active, COALESCE(SUM(t.n >= 2),0) repeat_n
               FROM (SELECT b.customer_id, COUNT(*) n FROM bookings b
                      WHERE b.created_at >= :from: AND b.created_at < :to: AND b.status NOT IN " . self::DEAD . "$bb
                      GROUP BY b.customer_id) t", $b);

        $acc = $this->row(
            "SELECT COUNT(*) total,
                    COALESCE(SUM(ca.status = 'ACTIVE'),0) active,
                    COALESCE(SUM(ca.status = 'SUSPENDED'),0) suspended,
                    COALESCE(SUM(ca.phone_verified_at IS NOT NULL),0) verified,
                    COALESCE(SUM(ca.last_login_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)),0) login30
               FROM customer_accounts ca JOIN customers c ON c.id = ca.customer_id WHERE 1 = 1$scope",
            $f['branch'] ? ['branch' => $f['branch']] : []);

        $unclaimed = (int) ($this->row(
            "SELECT COUNT(*) n FROM customers c LEFT JOIN customer_accounts ca ON ca.customer_id = c.id WHERE ca.id IS NULL$scope",
            $f['branch'] ? ['branch' => $f['branch']] : [])['n'] ?? 0);

        $top = $this->rows(
            "SELECT c.id, c.name, c.phone, COUNT(*) bookings, COALESCE(SUM(b.grand_total - b.deposit_total),0) value
               FROM bookings b JOIN customers c ON c.id = b.customer_id
              WHERE b.created_at >= :from: AND b.created_at < :to: AND b.status NOT IN " . self::DEAD . "$bb
              GROUP BY c.id ORDER BY value DESC, bookings DESC LIMIT 10", $b);

        $count = (int) ($this->row(
            "SELECT COUNT(*) n FROM customers c LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
              WHERE EXISTS (SELECT 1 FROM bookings b WHERE b.customer_id = c.id AND b.created_at >= :from: AND b.created_at < :to:$bb)"
            . $this->custAccountSql($x) . $scope, $b)['n'] ?? 0);

        return [
            'k' => [
                'new'       => $new,
                'active'    => (int) ($act['active'] ?? 0),
                'repeat'    => (int) ($act['repeat_n'] ?? 0),
                'unclaimed' => $unclaimed,
                'acc_total' => (int) ($acc['total'] ?? 0),
                'acc_active' => (int) ($acc['active'] ?? 0),
                'suspended' => (int) ($acc['suspended'] ?? 0),
                'verified'  => (int) ($acc['verified'] ?? 0),
                'login30'   => (int) ($acc['login30'] ?? 0),
            ],
            'top'   => $top,
            'count' => $count,
        ];
    }

    private function custAccountSql(array $x): string
    {
        if (empty($x['account'])) {
            return '';
        }
        return $x['account'] === 'NONE' ? ' AND ca.id IS NULL' : ' AND ca.status = :acc:';
    }

    private function customerRows(array $f, array $x, int $limit, int $offset): array
    {
        $b     = $this->custBinds($f, $x);
        $scope = $this->custScope($f);
        $bb    = $f['branch'] ? ' AND b.branch_id = :branch:' : '';
        $live  = 'b.customer_id = c.id AND b.created_at >= :from: AND b.created_at < :to: AND b.status NOT IN ' . self::DEAD . $bb;

        return $this->rows(
            "SELECT c.id, c.name, c.phone, ca.status acc_status, ca.phone_verified_at, ca.last_login_at,
                    (SELECT COUNT(*) FROM bookings b WHERE $live) AS bookings,
                    (SELECT COALESCE(SUM(b.grand_total - b.deposit_total),0) FROM bookings b WHERE $live) AS value,
                    (SELECT MAX(b.created_at) FROM bookings b WHERE b.customer_id = c.id" . ($f['branch'] ? ' AND b.branch_id = :branch:' : '') . ") AS last_booking
               FROM customers c LEFT JOIN customer_accounts ca ON ca.customer_id = c.id
              WHERE EXISTS (SELECT 1 FROM bookings b WHERE b.customer_id = c.id AND b.created_at >= :from: AND b.created_at < :to:$bb)"
            . $this->custAccountSql($x) . $scope . "
              ORDER BY value DESC, bookings DESC, c.id DESC
              LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $b);
    }

    // ===================================================================
    // Helper
    // ===================================================================

    private function boot(): void
    {
        helper(['backoffice', 'report']);

        $this->conn     = db_connect();
        $this->branchId = session()->get('admin_branch_id') ? (int) session()->get('admin_branch_id') : null;
    }

    private function canFinance(): bool
    {
        return admin_can('report.finance') || admin_can('dashboard.finance');
    }

    private function base(): array
    {
        $g = $this->request->getGet();
        $d = static fn ($v): string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : '';

        $from = $d($g['from'] ?? '') ?: date('Y-m-01');
        $to   = $d($g['to'] ?? '') ?: date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ((strtotime($to) - strtotime($from)) > 366 * 86400) {
            $from = date('Y-m-d', strtotime($to . ' -366 days'));
        }

        $branch = $this->branchId;
        if (!$branch && ctype_digit((string) ($g['branch'] ?? '')) && (int) $g['branch'] > 0) {
            $branch = (int) $g['branch'];
        }

        return [
            'from'   => $from,
            'to'     => $to,
            'branch' => $branch,
            'fromDt' => $from . ' 00:00:00',
            'toDt'   => date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00',
            'days'   => (int) round((strtotime($to) - strtotime($from)) / 86400) + 1,
        ];
    }

    private function common(array $f, string $rpt, string $title, string $exportKey, array $extra = []): array
    {
        $get = $this->request->getGet();
        unset($get['page']);

        $today = date('Y-m-d');
        return [
            'title'      => $title,
            'nav'        => 'laporan-' . $rpt,
            'rpt'        => $rpt,
            'f'          => $f,
            'extra'      => $extra,
            'presets'    => [
                'Bulan ini'  => [date('Y-m-01'), $today],
                '30 hari'    => [date('Y-m-d', strtotime('-29 days')), $today],
                'Bulan lalu' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))],
                'Tahun ini'  => [date('Y-01-01'), $today],
            ],
            'branches'   => $this->branchId ? [] : $this->conn->table('branches')->select('id, branch_name')
                ->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray(),
            'lockBranch' => $this->branchId !== null,
            'canFinance' => $this->canFinance(),
            'canExport'  => admin_can('report.export'),
            'exportUrl'  => site_url('backoffice/reports/export/' . $exportKey) . '?' . http_build_query($get),
            'pageUrl'    => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ];
    }

    private function row(string $sql, array $binds = []): array
    {
        return $this->conn->query($sql, $binds)->getRowArray() ?: [];
    }

    private function rows(string $sql, array $binds = []): array
    {
        return $this->conn->query($sql, $binds)->getResultArray();
    }

    /** ['A','B'] -> ['A'=>'A','B'=>'B'] */
    private function opt(array $values): array
    {
        $out = [];
        foreach ($values as $v) {
            if ($v !== null && $v !== '') {
                $out[$v] = $v;
            }
        }
        return $out;
    }

    private function distinct(string $table, string $col): array
    {
        $rows = $this->conn->table($table)->select($col)->distinct()->orderBy($col)->get()->getResultArray();
        return array_column($rows, $col);
    }

    private function itemOptions(): array
    {
        $out = [];
        foreach ($this->conn->table('catalog_items')->select('id, name')->where('deleted_at', null)->orderBy('name')->get()->getResultArray() as $r) {
            $out[$r['id']] = $r['name'];
        }
        return $out;
    }

    private function categoryOptions(): array
    {
        $out = [];
        foreach ($this->conn->table('categories')->select('id, name')->orderBy('name')->get()->getResultArray() as $r) {
            $out[$r['id']] = $r['name'];
        }
        return $out;
    }

    /** Cegah formula injection saat CSV dibuka di Excel. */
    private function csvCell($v)
    {
        if (is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false) {
            return "'" . $v;
        }
        return $v;
    }
}
