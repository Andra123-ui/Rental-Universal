<?php

declare(strict_types=1);

/**
 * Suite Pengujian Fungsional Midtrans Payment System (18 Skenario)
 * Berdasarkan Master Prompt Final Bagian 15
 */

ob_start();
require __DIR__ . '/../vendor/codeigniter4/framework/system/Test/bootstrap.php';

config('Database')->defaultGroup = 'default';
config('Database')->tests = config('Database')->default;

use App\Controllers\Payment;
use App\Libraries\MidtransService;
use App\Models\BookingModel;
use App\Models\CustomerAccountModel;
use App\Models\CustomerModel;
use App\Models\PaymentModel;
use CodeIgniter\Config\Services;
use Config\Database;

$db = Database::connect();
$bookingModel = new BookingModel();
$paymentModel = new PaymentModel();
$customerModel = new CustomerModel();
$accountModel = new CustomerAccountModel();
$midtransService = new MidtransService();

$passed = 0;
$total = 18;
$results = [];

function recordResult(int $scenarioNum, string $title, bool $ok, string $details = ''): void
{
    global $results, $passed;
    if ($ok) {
        $passed++;
        $results[] = sprintf("[PASS] Skenario %02d: %s (%s)", $scenarioNum, $title, $details);
    } else {
        $results[] = sprintf("[FAIL] Skenario %02d: %s (%s)", $scenarioNum, $title, $details);
    }
}

function injectMidtransService(Payment $controller, MidtransService $service): void
{
    $property = (new ReflectionClass(Payment::class))->getProperty('midtransService');
    $property->setAccessible(true);
    $property->setValue($controller, $service);
}

// -------------------------------------------------------------
// SETUP DATA TESTING
// -------------------------------------------------------------
$customer1 = $customerModel->first();
if (!$customer1) {
    die("Customer data not found.\n");
}
$customerId1 = (int) $customer1['id'];

// Ambil customer lain untuk testing Skenario 17 (Unauthorized access)
$customer2 = $customerModel->where('id !=', $customerId1)->first();
$customerId2 = $customer2 ? (int) $customer2['id'] : 999999;

// Buat Test Booking untuk Customer 1
$testInvoiceNo = 'INV-TEST-MID-' . date('Ymd') . '-' . substr(strtoupper(md5(uniqid())), 0, 6);
$now = date('Y-m-d H:i:s');
$expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

$testBookingId = $bookingModel->insert([
    'invoice_no'              => $testInvoiceNo,
    'business_id'             => 1,
    'customer_id'             => $customerId1,
    'booking_source'          => 'WEB',
    'start_at'                => date('Y-m-d 09:00:00', strtotime('+1 day')),
    'end_at'                  => date('Y-m-d 18:00:00', strtotime('+2 days')),
    'customer_name_snapshot'  => $customer1['name'] ?? 'Satria Tester',
    'customer_phone_snapshot' => $customer1['phone'] ?? '085707180115',
    'status'                  => 'PENDING',
    'payment_status'          => 'UNPAID',
    'subtotal'                => 500000.00,
    'grand_total'             => 500000.00,
    'paid_total'              => 0.00,
    'balance_due'             => 500000.00,
    'expires_at'              => $expiresAt,
]);

$testBooking = $bookingModel->find($testBookingId);

// -------------------------------------------------------------
// SKENARIO 1: Customer membuka halaman pembayaran (Invoice tampil)
// -------------------------------------------------------------
try {
    session()->set([
        'customer_logged_in' => true,
        'customer_id'        => $customerId1,
    ]);

    $controller = new Payment();
    $controller->initController(Services::request(), Services::response(), Services::logger());
    $html = (string) $controller->index($testInvoiceNo);

    $ok1 = (strpos($html, $testInvoiceNo) !== false &&
            strpos($html, 'Selesaikan Pembayaran') !== false &&
            strpos($html, 'Rp 500.000') !== false);

    recordResult(1, 'Customer membuka halaman pembayaran', $ok1, 'Invoice & nominal Rp 500.000 tampil pada View');
} catch (Throwable $e) {
    recordResult(1, 'Customer membuka halaman pembayaran', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 2: Customer memilih metode pembayaran (Pilihan tersedia)
// -------------------------------------------------------------
try {
    $ok2 = (strpos($html, 'BANK_TRANSFER') !== false &&
            strpos($html, 'QRIS') !== false &&
            strpos($html, 'EWALLET') !== false);
    recordResult(2, 'Customer memilih metode', $ok2, 'Metode Transfer Bank, QRIS, & E-Wallet tersedia di form');
} catch (Throwable $e) {
    recordResult(2, 'Customer memilih metode', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 3: Klik Bayar Sekarang (Snap Token berhasil dibuat dari Midtrans Sandbox)
// -------------------------------------------------------------
$generatedSnapToken = null;
$generatedOrderId = null;
try {
    $request = Services::request();
    $request->setMethod('POST');
    $request->setGlobal('post', ['payment_method' => 'BANK_TRANSFER']);

    $controller = new Payment();
    $controller->initController($request, Services::response(), Services::logger());
    $res = $controller->getSnapToken($testInvoiceNo);
    $data = json_decode((string) $res->getBody(), true);

    $ok3 = ($res->getStatusCode() === 200 &&
            !empty($data['snap_token']) &&
            !empty($data['order_id']) &&
            $data['gross_amount'] === 500000);

    if ($ok3) {
        $generatedSnapToken = $data['snap_token'];
        $generatedOrderId = $data['order_id'];
    }

    recordResult(3, 'Klik Bayar Sekarang', $ok3, 'Snap Token dibuat: ' . substr((string)$generatedSnapToken, 0, 15) . '...');
} catch (Throwable $e) {
    recordResult(3, 'Klik Bayar Sekarang', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 4: Midtrans Snap dibuka (Token dan client key valid)
// -------------------------------------------------------------
try {
    $config = $midtransService->getConfig();
    $ok4 = (!empty($generatedSnapToken) &&
            !empty($config->clientKey) &&
            strpos($config->getSnapJsUrl(), 'midtrans.com/snap/snap.js') !== false);
    recordResult(4, 'Midtrans Snap dibuka', $ok4, 'Client Key & Snap JS URL valid');
} catch (Throwable $e) {
    recordResult(4, 'Midtrans Snap dibuka', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 5: Transfer Bank (Parameter enabled_payments VA aktif)
// -------------------------------------------------------------
try {
    $resVa = $midtransService->createSnapTransaction($testBooking, [], 'BANK_TRANSFER');
    $ok5 = (!empty($resVa['token']) && !empty($resVa['order_id']));
    recordResult(5, 'Transfer Bank', $ok5, 'Transaksi VA Midtrans berhasil dibuat');
} catch (Throwable $e) {
    recordResult(5, 'Transfer Bank', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 6: QRIS (Parameter enabled_payments QRIS aktif)
// -------------------------------------------------------------
try {
    $resQris = $midtransService->createSnapTransaction($testBooking, [], 'QRIS');
    $ok6 = (!empty($resQris['token']) && !empty($resQris['order_id']));
    recordResult(6, 'QRIS', $ok6, 'Transaksi QRIS Midtrans berhasil dibuat');
} catch (Throwable $e) {
    recordResult(6, 'QRIS', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 7: E-Wallet (Parameter enabled_payments E-Wallet aktif)
// -------------------------------------------------------------
try {
    $resEwallet = $midtransService->createSnapTransaction($testBooking, [], 'EWALLET');
    $ok7 = (!empty($resEwallet['token']) && !empty($resEwallet['order_id']));
    recordResult(7, 'E-Wallet', $ok7, 'Transaksi E-Wallet Midtrans berhasil dibuat');
} catch (Throwable $e) {
    recordResult(7, 'E-Wallet', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 8: Pembayaran berhasil (Database menjadi LUNAS & CONFIRMED)
// -------------------------------------------------------------
try {
    $paymentRow = $paymentModel->findByReference($generatedOrderId);
    if (!$paymentRow) {
        $paymentRow = $paymentModel->findLatestByBooking($testBookingId);
    }

    // Simulasi verifikasi sukses pembayaran
    $finishRequest = Services::request();
    $finishRequest->setMethod('POST');
    $finishRequest->setGlobal('post', ['order_id' => $generatedOrderId]);

    // Update langsung lewat helper applyPaymentSuccess di controller
    $pCtrl = new Payment();
    $pCtrl->initController($finishRequest, Services::response(), Services::logger());

    // Panggil reflection untuk applyPaymentSuccess
    $reflection = new ReflectionClass(Payment::class);
    $method = $reflection->getMethod('applyPaymentSuccess');
    $method->setAccessible(true);
    $method->invoke($pCtrl, $testBooking, $paymentRow, [
        'payment_type'    => 'bank_transfer',
        'bank'            => 'bca',
        'settlement_time' => date('Y-m-d H:i:s'),
    ]);

    // Verifikasi database
    $updatedBooking = $bookingModel->find($testBookingId);
    $updatedPayment = $paymentModel->find($paymentRow['id']);

    $ok8 = ($updatedBooking['payment_status'] === 'PAID' &&
            $updatedBooking['status'] === 'CONFIRMED' &&
            (float)$updatedBooking['balance_due'] === 0.00 &&
            $updatedPayment['status'] === 'PAID');

    recordResult(8, 'Pembayaran berhasil', $ok8, 'Status Booking: ' . $updatedBooking['status'] . ', Payment: ' . $updatedBooking['payment_status']);
} catch (Throwable $e) {
    recordResult(8, 'Pembayaran berhasil', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 9: Pembayaran pending (Status Menunggu / PENDING)
// -------------------------------------------------------------
try {
    $mappedPending = $midtransService->mapStatus('pending');
    $ok9 = ($mappedPending === 'PENDING');
    recordResult(9, 'Pembayaran pending', $ok9, 'Mapped transaction_status pending -> PENDING');
} catch (Throwable $e) {
    recordResult(9, 'Pembayaran pending', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 10: Pembayaran gagal (deny/cancel -> FAILED)
// -------------------------------------------------------------
try {
    $mappedDeny = $midtransService->mapStatus('deny');
    $mappedCancel = $midtransService->mapStatus('cancel');
    $ok10 = ($mappedDeny === 'FAILED' && $mappedCancel === 'FAILED');
    recordResult(10, 'Pembayaran gagal', $ok10, 'Deny/Cancel dimapping ke status FAILED');
} catch (Throwable $e) {
    recordResult(10, 'Pembayaran gagal', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 11: Pembayaran expired (Status Kedaluwarsa)
// -------------------------------------------------------------
try {
    $mappedExpire = $midtransService->mapStatus('expire');
    $ok11 = ($mappedExpire === 'EXPIRED');
    recordResult(11, 'Pembayaran expired', $ok11, 'Expire dimapping ke status EXPIRED');
} catch (Throwable $e) {
    recordResult(11, 'Pembayaran expired', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 12: Customer menutup popup (Tidak otomatis lunas)
// -------------------------------------------------------------
try {
    // Buat booking kedua untuk test onClose
    $invClose = 'INV-TEST-CLOSE-' . date('Ymd') . '-' . substr(strtoupper(md5(uniqid())), 0, 4);
    $bCloseId = $bookingModel->insert([
        'invoice_no'              => $invClose,
        'business_id'             => 1,
        'customer_id'             => $customerId1,
        'booking_source'          => 'WEB',
        'start_at'                => date('Y-m-d 09:00:00', strtotime('+1 day')),
        'end_at'                  => date('Y-m-d 18:00:00', strtotime('+2 days')),
        'customer_name_snapshot'  => 'Satria Tester',
        'customer_phone_snapshot' => '085707180115',
        'status'                  => 'PENDING',
        'payment_status'          => 'UNPAID',
        'grand_total'             => 250000.00,
        'balance_due'             => 250000.00,
        'expires_at'              => date('Y-m-d H:i:s', strtotime('+15 minutes')),
    ]);

    $ctrlCheck = new Payment();
    $ctrlCheck->initController(Services::request(), Services::response(), Services::logger());
    $resCheck = $ctrlCheck->checkStatus($invClose);
    $dataCheck = json_decode((string)$resCheck->getBody(), true);

    $ok12 = ($dataCheck['payment_status'] === 'UNPAID' && $dataCheck['is_paid'] === false);
    recordResult(12, 'Customer menutup popup', $ok12, 'Transaksi tetap UNPAID, tidak menjadi lunas otomatis');
} catch (Throwable $e) {
    recordResult(12, 'Customer menutup popup', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 13: Webhook masuk (Verifikasi Signature & Update Status)
// -------------------------------------------------------------
try {
    // Siapkan booking ketiga untuk uji webhook
    $invWh = 'INV-TEST-WH-' . date('Ymd') . '-' . substr(strtoupper(md5(uniqid())), 0, 4);
    $bWhId = $bookingModel->insert([
        'invoice_no'              => $invWh,
        'business_id'             => 1,
        'customer_id'             => $customerId1,
        'booking_source'          => 'WEB',
        'start_at'                => date('Y-m-d 09:00:00', strtotime('+1 day')),
        'end_at'                  => date('Y-m-d 18:00:00', strtotime('+2 days')),
        'customer_name_snapshot'  => 'Satria Tester',
        'customer_phone_snapshot' => '085707180115',
        'status'                  => 'PENDING',
        'payment_status'          => 'UNPAID',
        'grand_total'             => 300000.00,
        'balance_due'             => 300000.00,
        'expires_at'              => date('Y-m-d H:i:s', strtotime('+15 minutes')),
    ]);

    $orderIdWh = 'ORD-' . $invWh . '-123456';
    $paymentModel->insert([
        'booking_id'   => $bWhId,
        'payment_no'   => 'PAY-' . date('Ymd') . '-WH01',
        'payment_type' => 'RENTAL_PAYMENT',
        'direction'    => 'IN',
        'method'       => 'BANK_TRANSFER',
        'provider'     => 'MIDTRANS',
        'reference_no' => $orderIdWh,
        'amount'       => 300000.00,
        'status'       => 'PENDING',
    ]);

    // Generate Signature yang valid
    $serverKey = $midtransService->getConfig()->serverKey;
    $statusCode = '200';
    $grossAmount = '300000.00';
    $validSignature = hash('sha512', $orderIdWh . $statusCode . $grossAmount . $serverKey);

    $notifPayload = [
        'order_id'           => $orderIdWh,
        'status_code'        => $statusCode,
        'gross_amount'       => $grossAmount,
        'signature_key'      => $validSignature,
        'transaction_status' => 'pending',
        'payment_type'       => 'bank_transfer',
        'bank'               => 'bni',
        'settlement_time'    => date('Y-m-d H:i:s'),
    ];
    $verifiedStatus = (object) [
        'order_id'           => $orderIdWh,
        'gross_amount'       => $grossAmount,
        'transaction_status' => 'settlement',
        'payment_type'       => 'bank_transfer',
        'bank'               => 'bni',
        'settlement_time'    => date('Y-m-d H:i:s'),
    ];
    $statusService = new class($midtransService->getConfig(), $verifiedStatus) extends MidtransService {
        private object $verifiedStatus;

        public function __construct($config, object $verifiedStatus)
        {
            parent::__construct($config);
            $this->verifiedStatus = $verifiedStatus;
        }

        public function checkStatus(string $orderId): ?object
        {
            return $orderId === $this->verifiedStatus->order_id ? $this->verifiedStatus : null;
        }
    };

    $whRequest = Services::request();
    $whRequest->setMethod('POST');
    $whRequest->setBody(json_encode($notifPayload));

    $whCtrl = new Payment();
    $whCtrl->initController($whRequest, Services::response(), Services::logger());
    injectMidtransService($whCtrl, $statusService);
    $whRes = $whCtrl->notification();

    $bWhUpdated = $bookingModel->find($bWhId);
    $ok13 = ($whRes->getStatusCode() === 200 &&
             $bWhUpdated['payment_status'] === 'PAID' &&
             $bWhUpdated['status'] === 'CONFIRMED');

    recordResult(13, 'Webhook masuk', $ok13, 'Signature valid, Booking menjadi PAID & CONFIRMED');
} catch (Throwable $e) {
    recordResult(13, 'Webhook masuk', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 14: Webhook duplikat (Idempotency - tidak ada duplikasi data)
// -------------------------------------------------------------
try {
    // Kirim ulang payload yang sama persis
    $dupCtrl = new Payment();
    $dupCtrl->initController($whRequest, Services::response(), Services::logger());
    injectMidtransService($dupCtrl, $statusService);
    $dupRes = $dupCtrl->notification();
    $dupBody = json_decode((string)$dupRes->getBody(), true);

    $ok14 = ($dupRes->getStatusCode() === 200 &&
             strpos($dupBody['message'] ?? '', 'already processed') !== false);

    recordResult(14, 'Webhook duplikat', $ok14, 'Notifikasi duplikat direspons aman tanpa error: ' . ($dupBody['message'] ?? ''));
} catch (Throwable $e) {
    recordResult(14, 'Webhook duplikat', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 15: Refresh halaman (Status tetap konsisten)
// -------------------------------------------------------------
try {
    $refCtrl = new Payment();
    $refCtrl->initController(Services::request(), Services::response(), Services::logger());
    $refRes = $refCtrl->checkStatus($invWh);
    $refData = json_decode((string)$refRes->getBody(), true);

    $ok15 = ($refData['is_paid'] === true && $refData['payment_status'] === 'PAID');
    recordResult(15, 'Refresh halaman', $ok15, 'Status konsisten: is_paid=true, payment_status=PAID');
} catch (Throwable $e) {
    recordResult(15, 'Refresh halaman', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 16: Customer membuka invoice (Invoice menampilkan Lunas)
// -------------------------------------------------------------
try {
    $bookingDocCtrl = new \App\Controllers\Customer\BookingDetail();
    $bookingDocCtrl->initController(Services::request(), Services::response(), Services::logger());
    $invHtml = (string) $bookingDocCtrl->print($invWh);

    $ok16 = (strpos($invHtml, 'Lunas') !== false && strpos($invHtml, $invWh) !== false);
    recordResult(16, 'Customer membuka invoice', $ok16, 'Invoice resmi menampilkan badge Lunas');
} catch (Throwable $e) {
    recordResult(16, 'Customer membuka invoice', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 17: Customer lain mengakses invoice (Akses ditolak)
// -------------------------------------------------------------
try {
    session()->set([
        'customer_logged_in' => true,
        'customer_id'        => $customerId2, // User berbeda
    ]);

    $secCtrl = new Payment();
    $secCtrl->initController(Services::request(), Services::response(), Services::logger());
    $secRes = $secCtrl->index($invWh);

    // Harus dialihkan / ditolak karena booking milik Customer 1
    $isRedirected = ($secRes instanceof \CodeIgniter\HTTP\RedirectResponse);

    recordResult(17, 'Customer lain mengakses invoice', $isRedirected, 'Akses diblokir dan dialihkan dengan aman');
} catch (Throwable $e) {
    recordResult(17, 'Customer lain mengakses invoice', false, $e->getMessage());
}

// -------------------------------------------------------------
// SKENARIO 18: Klik bayar berkali-kali (Pencegahan duplikasi)
// -------------------------------------------------------------
try {
    session()->set([
        'customer_logged_in' => true,
        'customer_id'        => $customerId1,
    ]);

    // Tagihan yang sudah PAID tidak boleh dapat meminta token Snap lagi
    $multiCtrl = new Payment();
    $multiCtrl->initController($request, Services::response(), Services::logger());
    $multiRes = $multiCtrl->getSnapToken($invWh);
    $multiData = json_decode((string)$multiRes->getBody(), true);

    $ok18 = ($multiRes->getStatusCode() === 400 && $multiData['code'] === 'ALREADY_PAID');
    recordResult(18, 'Klik bayar berkali-kali', $ok18, 'Request pembayaran pada tagihan lunas ditolak: ALREADY_PAID');
} catch (Throwable $e) {
    recordResult(18, 'Klik bayar berkali-kali', false, $e->getMessage());
}

// -------------------------------------------------------------
// CLEANUP DATA TESTING
// -------------------------------------------------------------
$allTestBookingIds = array_filter([$testBookingId, $bCloseId ?? null, $bWhId ?? null]);
if (!empty($allTestBookingIds)) {
    $db->table('booking_status_history')->whereIn('booking_id', $allTestBookingIds)->delete();
    $db->table('payments')->whereIn('booking_id', $allTestBookingIds)->delete();
    $bookingModel->whereIn('id', $allTestBookingIds)->delete();
}

// -------------------------------------------------------------
// TAMPILKAN LAPORAN
// -------------------------------------------------------------
echo "\n======================================================\n";
echo "    HASIL PENGUJIAN 18 SKENARIO MIDTRANS PAYMENT       \n";
echo "======================================================\n";
foreach ($results as $res) {
    echo $res . "\n";
}
echo "======================================================\n";
if ($passed === $total) {
    echo "🎉 SELURUH 18 SKENARIO BERHASIL LULUS (ALL 18 PASSED)!\n";
} else {
    echo "⚠️ $passed DARI $total SKENARIO LULUS.\n";
}
echo "======================================================\n\n";

exit($passed === $total ? 0 : 1);
