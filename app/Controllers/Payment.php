<?php

namespace App\Controllers;

use App\Libraries\MidtransService;
use App\Models\AvailabilityModel;
use App\Models\BookingModel;
use App\Models\BookingStatusHistoryModel;
use App\Models\PaymentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use Exception;

class Payment extends BaseController
{
    protected const PAYMENT_WINDOW_MINUTES = 15;

    /**
     * Booking selesai tetap dapat memiliki biaya pasca-sewa yang perlu dibayar.
     */
    protected const BLOCKED_STATUSES = ['CANCELLED'];

    protected BookingModel $bookingModel;
    protected PaymentModel $paymentModel;
    protected BookingStatusHistoryModel $historyModel;
    protected AvailabilityModel $availabilityModel;
    protected MidtransService $midtransService;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, ResponseInterface $response, \Psr\Log\LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->bookingModel      = new BookingModel();
        $this->paymentModel      = new PaymentModel();
        $this->historyModel      = new BookingStatusHistoryModel();
        $this->availabilityModel = new AvailabilityModel();
        $this->midtransService   = new MidtransService();
    }

    /**
     * Halaman pembayaran
     */
    public function index(string $invoiceNo)
    {
        // Pastikan booking yang sudah lewat waktunya diproses
        $this->availabilityModel->expireStaleBookings();

        $booking = $this->bookingModel
            ->where('invoice_no', $invoiceNo)
            ->first();

        if (!$booking) {
            throw PageNotFoundException::forPageNotFound('Invoice tidak ditemukan.');
        }

        // Validasi kepemilikan booking untuk customer yang sedang login
        $customerId = (int) session()->get('customer_id');
        if ($customerId <= 0 || (int) $booking['customer_id'] !== $customerId) {
            return redirect()->to('/account/bookings')
                ->with('error', 'Akses ditolak. Anda tidak berhak membuka halaman pembayaran pesanan ini.');
        }

        // Sudah dibayar
        if ($booking['payment_status'] === 'PAID') {
            return redirect()->to('/track/' . $invoiceNo)
                ->with('success', 'Booking ini sudah dibayar.');
        }

        // Booking sudah expired
        if ($booking['status'] === 'EXPIRED') {
            return redirect()->to('/checkout/berhasil/' . $invoiceNo);
        }

        // Booking dibatalkan
        if (in_array($booking['status'], self::BLOCKED_STATUSES, true)) {
            return redirect()->to('/track/' . $invoiceNo)
                ->with('error', 'Booking tidak dapat dibayar.');
        }

        // Tidak ada sisa tagihan
        if ((float) ($booking['balance_due'] ?? $booking['grand_total']) <= 0) {
            return redirect()->to('/track/' . $invoiceNo)
                ->with('error', 'Tidak ada tagihan yang perlu dibayar.');
        }

        // Timer hanya untuk booking PENDING (batas bayar).
        $secondsLeft = null;
        if ($booking['status'] === 'PENDING' && !empty($booking['expires_at'])) {
            $secondsLeft = max(0, strtotime($booking['expires_at']) - time());

            if ($secondsLeft <= 0) {
                $this->availabilityModel->expireStaleBookings();

                return redirect()->to('/checkout/berhasil/' . $invoiceNo);
            }
        }

        // Ambil data item sewa & biaya tambahan dari database secara aktual
        $bookingId          = (int) $booking['id'];
        $bookingItemModel   = new \App\Models\BookingItemModel();
        $bookingChargeModel = new \App\Models\BookingChargeModel();
        $itemMediaModel     = new \App\Models\ItemMediaModel();

        $items   = $bookingItemModel->where('booking_id', $bookingId)->findAll();
        $charges = $bookingChargeModel->where('booking_id', $bookingId)->findAll();

        $catalogItemIds = array_filter(array_column($items, 'catalog_item_id'));
        $mediaMap = !empty($catalogItemIds) ? $itemMediaModel->getPrimaryImageMap($catalogItemIds) : [];
        foreach ($items as &$it) {
            $cid = (int) ($it['catalog_item_id'] ?? 0);
            $it['image_path'] = $mediaMap[$cid] ?? null;
        }
        unset($it);

        // Ambil transaksi pending terakhir jika ada (untuk kelanjutan seamless)
        $latestPayment     = $this->paymentModel->findLatestByBooking($bookingId);
        $existingSnapToken = null;
        $existingOrderId   = null;
        if ($latestPayment && $latestPayment['status'] === 'PENDING' && !empty($latestPayment['notes'])) {
            if (preg_match('/Snap Token:\s*([a-zA-Z0-9\-]+)/', $latestPayment['notes'], $m)) {
                $existingSnapToken = $m[1];
                $existingOrderId   = $latestPayment['reference_no'];
            }
        }

        $config = $this->midtransService->getConfig();

        return view('pub/payment', [
            'booking'           => $booking,
            'items'             => $items,
            'charges'           => $charges,
            'secondsLeft'       => $secondsLeft,
            'clientKey'         => $config->clientKey,
            'snapJsUrl'         => $config->getSnapJsUrl(),
            'existingSnapToken' => $existingSnapToken,
            'existingOrderId'   => $existingOrderId,
            'pageTitle'         => 'Selesaikan Pembayaran',
            'activeNav'         => 'bookings',
            'breadcrumbs'       => [
                'Riwayat Booking' => 'account/bookings',
                'Pembayaran'      => null,
            ],
        ]);
    }

    /**
     * AJAX endpoint: Buat Snap Token Midtrans untuk transaksi booking
     */
    public function getSnapToken(string $invoiceNo): ResponseInterface
    {
        $this->response->setHeader(config('Security')->headerName, csrf_hash());
        $this->availabilityModel->expireStaleBookings();

        $booking = $this->bookingModel
            ->where('invoice_no', $invoiceNo)
            ->first();

        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Invoice booking tidak ditemukan.',
            ]);
        }

        // Validasi kepemilikan customer
        $customerId = (int) session()->get('customer_id');
        if ($customerId <= 0 || (int) $booking['customer_id'] !== $customerId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak. Transaksi bukan milik Anda.',
            ]);
        }

        // Validasi status transaksi
        if ($booking['payment_status'] === 'PAID') {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'code'    => 'ALREADY_PAID',
                'message' => 'Tagihan booking ini telah lunas.',
            ]);
        }

        if (
            $booking['status'] === 'EXPIRED' ||
            ($booking['status'] === 'PENDING' && !empty($booking['expires_at']) && strtotime($booking['expires_at']) <= time())
        ) {
            $this->availabilityModel->expireStaleBookings();
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'code'    => 'EXPIRED',
                'message' => 'Batas waktu pembayaran untuk booking ini telah berakhir.',
            ]);
        }

        if (in_array($booking['status'], self::BLOCKED_STATUSES, true)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Booking berstatus ' . $booking['status'] . ' tidak dapat diproses pembayarannya.',
            ]);
        }

        $methodCategory = $this->request->getPost('payment_method') ?? $this->request->getVar('payment_method');

        try {
            // Panggil service Midtrans untuk membuat Snap Transaction
            $snapData = $this->midtransService->createSnapTransaction($booking, [], $methodCategory);

            // Simpan / update record pembayaran di tabel payments dengan status PENDING
            $paymentNo = 'PAY-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            $this->paymentModel->insert([
                'booking_id'   => $booking['id'],
                'payment_no'   => $paymentNo,
                'payment_type' => 'RENTAL_PAYMENT',
                'direction'    => 'IN',
                'method'       => $methodCategory ?: 'MIDTRANS_SNAP',
                'provider'     => 'MIDTRANS',
                'reference_no' => $snapData['order_id'],
                'amount'       => $snapData['gross_amount'],
                'gateway_amount' => $snapData['gross_amount'],
                'status'       => 'PENDING',
                'notes'        => 'Snap Token: ' . $snapData['token'],
            ]);

            return $this->response->setJSON([
                'status'       => 'success',
                'snap_token'   => $snapData['token'],
                'order_id'     => $snapData['order_id'],
                'gross_amount' => $snapData['gross_amount'],
                'client_key'   => $snapData['client_key'],
                'redirect_url' => $snapData['redirect_url'],
            ]);
        } catch (Exception $e) {
            log_message('error', 'Error generating Midtrans Snap Token: ' . $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memproses pembayaran. Silakan coba kembali.',
            ]);
        }
    }

    /**
     * AJAX endpoint: Cek status pembayaran secara real-time
     */
    public function checkStatus(string $invoiceNo): ResponseInterface
    {
        $booking = $this->bookingModel
            ->where('invoice_no', $invoiceNo)
            ->first();

        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Invoice tidak ditemukan.',
            ]);
        }

        // Validasi kepemilikan
        $customerId = (int) session()->get('customer_id');
        if ($customerId <= 0 || (int) $booking['customer_id'] !== $customerId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak.',
            ]);
        }

        // Jika booking sudah PAID
        if ($booking['payment_status'] === 'PAID') {
            return $this->response->setJSON([
                'status'         => 'success',
                'payment_status' => 'PAID',
                'is_paid'        => true,
                'invoice_no'     => $invoiceNo,
                'booking_status' => $booking['status'],
                'message'        => 'Pembayaran telah diverifikasi Lunas.',
                'data'           => [
                    'amount'  => (float) $booking['paid_total'],
                    'paid_at' => $booking['updated_at'],
                ],
            ]);
        }

        // Cari transaksi pembayaran terbaru
        $latestPayment = $this->paymentModel->findLatestByBooking($booking['id']);
        if ($latestPayment && !empty($latestPayment['reference_no'])) {
            $midtransStatus = $this->midtransService->checkStatus($latestPayment['reference_no']);

            if ($midtransStatus && isset($midtransStatus->transaction_status)) {
                if (
                    !is_scalar($midtransStatus->order_id ?? null)
                    || !is_scalar($midtransStatus->gross_amount ?? null)
                    || !$this->midtransService->matchesPayment(
                        $latestPayment,
                        (string) $midtransStatus->order_id,
                        (string) $midtransStatus->gross_amount
                    )
                ) {
                    log_message('critical', 'Midtrans status integrity mismatch for Order ID: ' . $latestPayment['reference_no']);

                    return $this->response->setStatusCode(502)->setJSON([
                        'status'  => 'error',
                        'message' => 'Status pembayaran belum dapat diverifikasi. Silakan coba kembali.',
                    ]);
                }

                $mapped = $this->midtransService->mapStatus(
                    $midtransStatus->transaction_status,
                    $midtransStatus->fraud_status ?? null
                );

                if ($mapped === 'PAID') {
                    if (!$this->applyPaymentSuccess($booking, $latestPayment, (array) $midtransStatus)) {
                        return $this->response->setStatusCode(500)->setJSON([
                            'status'  => 'error',
                            'message' => 'Gagal menyimpan status pembayaran. Silakan coba kembali.',
                        ]);
                    }
                    $this->cancelOtherPendingTransactions((int) $booking['id'], (int) $latestPayment['id']);

                    $updatedBooking = $this->bookingModel->find($booking['id']);

                    return $this->response->setJSON([
                        'status'         => 'success',
                        'payment_status' => $updatedBooking['payment_status'],
                        'is_paid'        => $updatedBooking['payment_status'] === 'PAID',
                        'invoice_no'     => $invoiceNo,
                        'booking_status' => $updatedBooking['status'],
                        'message'        => $updatedBooking['payment_status'] === 'PAID'
                            ? 'Pembayaran berhasil diverifikasi Lunas!'
                            : 'Pembayaran berhasil diverifikasi dan saldo booking telah diperbarui.',
                        'data'           => [
                            'method'  => $midtransStatus->payment_type ?? 'Midtrans',
                            'amount'  => (float) $midtransStatus->gross_amount,
                            'paid_at' => $midtransStatus->settlement_time ?? date('Y-m-d H:i:s'),
                        ],
                    ]);
                } elseif ($latestPayment['status'] === 'PENDING' && $mapped === 'EXPIRED') {
                    $this->paymentModel->update($latestPayment['id'], ['status' => 'EXPIRED']);
                } elseif ($latestPayment['status'] === 'PENDING' && $mapped === 'FAILED') {
                    $this->paymentModel->update($latestPayment['id'], ['status' => 'FAILED']);
                }
            }
        }

        // Cek kedaluwarsa waktu booking
        if (
            $booking['status'] === 'EXPIRED' ||
            ($booking['status'] === 'PENDING' && !empty($booking['expires_at']) && strtotime($booking['expires_at']) <= time())
        ) {
            $this->availabilityModel->expireStaleBookings();

            return $this->response->setJSON([
                'status'         => 'success',
                'payment_status' => 'EXPIRED',
                'is_paid'        => false,
                'invoice_no'     => $invoiceNo,
                'booking_status' => 'EXPIRED',
                'message'        => 'Waktu pembayaran transaksi ini telah berakhir.',
            ]);
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'payment_status' => $booking['payment_status'],
            'is_paid'        => false,
            'invoice_no'     => $invoiceNo,
            'booking_status' => $booking['status'],
            'message'        => 'Menunggu penyelesaian pembayaran.',
        ]);
    }

    /**
     * AJAX endpoint: Callback selesai dari Snap Popup Frontend
     * Tetap memverifikasi ke server Midtrans sebelum mengubah data!
     */
    public function finish(string $invoiceNo): ResponseInterface
    {
        $this->response->setHeader(config('Security')->headerName, csrf_hash());
        $postedOrderId = $this->request->getPost('order_id');
        if ($postedOrderId !== null && !is_string($postedOrderId)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Referensi pembayaran tidak valid.',
            ]);
        }
        $orderId = is_string($postedOrderId) ? trim($postedOrderId) : '';

        $booking = $this->bookingModel
            ->where('invoice_no', $invoiceNo)
            ->first();

        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Booking tidak ditemukan.',
            ]);
        }

        // Validasi kepemilikan
        $customerId = (int) session()->get('customer_id');
        if ($customerId <= 0 || (int) $booking['customer_id'] !== $customerId) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Akses ditolak.',
            ]);
        }

        if ($orderId === '') {
            $latestPayment = $this->paymentModel->findLatestByBooking($booking['id']);
            $orderId = (string) ($latestPayment['reference_no'] ?? '');
        }

        if ($orderId === '') {
            return $this->response->setJSON([
                'status'         => 'success',
                'payment_status' => $booking['payment_status'],
                'is_paid'        => ($booking['payment_status'] === 'PAID'),
            ]);
        }

        $payment = $this->paymentModel->findByReference($orderId);
        if (!$payment || (int) $payment['booking_id'] !== (int) $booking['id']) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Transaksi pembayaran tidak ditemukan.',
            ]);
        }

        // Verify the persisted payment, not a client-supplied order ID, with Midtrans.
        $statusObj = $this->midtransService->checkStatus($payment['reference_no']);
        if ($statusObj && isset($statusObj->transaction_status)) {
            if (
                !is_scalar($statusObj->order_id ?? null)
                || !is_scalar($statusObj->gross_amount ?? null)
                || !$this->midtransService->matchesPayment(
                    $payment,
                    (string) $statusObj->order_id,
                    (string) $statusObj->gross_amount
                )
            ) {
                log_message('critical', 'Midtrans status integrity mismatch for Order ID: ' . $payment['reference_no']);

                return $this->response->setStatusCode(502)->setJSON([
                    'status'  => 'error',
                    'message' => 'Status pembayaran belum dapat diverifikasi. Silakan coba kembali.',
                ]);
            }

            $mapped = $this->midtransService->mapStatus(
                $statusObj->transaction_status,
                $statusObj->fraud_status ?? null
            );

            if ($payment && $mapped === 'PAID') {
                if (!$this->applyPaymentSuccess($booking, $payment, (array) $statusObj)) {
                    return $this->response->setStatusCode(500)->setJSON([
                        'status'  => 'error',
                        'message' => 'Gagal menyimpan status pembayaran. Silakan coba kembali.',
                    ]);
                }
                $this->cancelOtherPendingTransactions((int) $booking['id'], (int) $payment['id']);

                $updatedBooking = $this->bookingModel->find($booking['id']);

                return $this->response->setJSON([
                    'status'         => 'success',
                    'payment_status' => $updatedBooking['payment_status'],
                    'is_paid'        => $updatedBooking['payment_status'] === 'PAID',
                    'message'        => $updatedBooking['payment_status'] === 'PAID'
                        ? 'Pembayaran Anda berhasil diverifikasi!'
                        : 'Pembayaran berhasil diverifikasi dan saldo booking telah diperbarui.',
                    'data'           => [
                        'method'  => $statusObj->payment_type ?? 'Midtrans',
                        'amount'  => (float) $statusObj->gross_amount,
                        'paid_at' => $statusObj->settlement_time ?? date('Y-m-d H:i:s'),
                    ],
                ]);
            } elseif ($mapped === 'PENDING') {
                return $this->response->setJSON([
                    'status'         => 'pending',
                    'payment_status' => 'PENDING',
                    'is_paid'        => false,
                    'message'        => 'Transaksi dibuat, menunggu pembayaran Anda.',
                ]);
            }
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'payment_status' => $booking['payment_status'],
            'is_paid'        => ($booking['payment_status'] === 'PAID'),
        ]);
    }

    /**
     * Webhook Notifikasi Server-to-Server dari Midtrans
     * Endpoint ini bebas dari session customer dan dilindungi verifikasi signature SHA512.
     */
    public function notification(): ResponseInterface
    {
        $rawPayload = (string) $this->request->getBody();
        if (empty($rawPayload)) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Empty notification body.',
            ]);
        }

        $notif = json_decode($rawPayload, true);
        if (
            !is_array($notif)
            || !isset($notif['order_id'], $notif['status_code'], $notif['gross_amount'], $notif['signature_key'])
            || !is_string($notif['order_id'])
            || !is_string($notif['status_code'])
            || !is_string($notif['gross_amount'])
            || !is_string($notif['signature_key'])
            || $notif['order_id'] === ''
            || !preg_match('/\A\d{3}\z/D', $notif['status_code'])
            || !preg_match('/\A\d+(?:\.\d{1,2})?\z/D', $notif['gross_amount'])
        ) {
            return $this->response->setStatusCode(400)->setJSON([
                'status'  => 'error',
                'message' => 'Invalid notification payload.',
            ]);
        }

        $orderId     = (string) $notif['order_id'];
        $statusCode  = (string) ($notif['status_code'] ?? '');
        $grossAmount = (string) ($notif['gross_amount'] ?? '');
        $signature   = (string) $notif['signature_key'];

        // 1. Verifikasi Signature Key
        if (!$this->midtransService->verifySignature($orderId, $statusCode, $grossAmount, $signature)) {
            log_message('critical', 'Midtrans Webhook: Invalid signature for Order ID: ' . $orderId);

            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => 'Invalid signature.',
            ]);
        }

        // Resolve only the exact payment reference; never fall back to another payment for the invoice.
        $payment = $this->paymentModel->findByReference($orderId);

        if (!$payment) {
            log_message('error', 'Midtrans Webhook: Payment not found for Order ID: ' . $orderId);

            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Payment transaction not found in database.',
            ]);
        }

        $booking = $this->bookingModel->find($payment['booking_id']);
        if (!$booking) {
            return $this->response->setStatusCode(404)->setJSON([
                'status'  => 'error',
                'message' => 'Associated booking not found.',
            ]);
        }

        if (!$this->midtransService->matchesPayment($payment, $orderId, $grossAmount)) {
            log_message('critical', 'Midtrans notification amount mismatch for Order ID: ' . $orderId);

            return $this->response->setStatusCode(409)->setJSON([
                'status'  => 'error',
                'message' => 'Notification does not match the stored payment.',
            ]);
        }

        // Signature does not cover transaction_status; retrieve the authoritative state from Midtrans.
        $statusObj = $this->midtransService->checkStatus($orderId);
        if (
            !$statusObj
            || !isset($statusObj->transaction_status)
            || !is_scalar($statusObj->order_id ?? null)
            || !is_scalar($statusObj->gross_amount ?? null)
            || !$this->midtransService->matchesPayment(
                $payment,
                (string) $statusObj->order_id,
                (string) $statusObj->gross_amount
            )
        ) {
            log_message('error', 'Midtrans notification status could not be verified for Order ID: ' . $orderId);

            return $this->response->setStatusCode(503)->setJSON([
                'status'  => 'error',
                'message' => 'Payment status could not be verified. Please retry the notification.',
            ]);
        }

        // Use the status retrieved server-to-server, not the unsigned notification field.
        $txStatus    = (string) $statusObj->transaction_status;
        $fraudStatus = isset($statusObj->fraud_status) ? (string) $statusObj->fraud_status : null;
        $mapped      = $this->midtransService->mapStatus($txStatus, $fraudStatus);

        // A repeated or stale event must never downgrade an already-paid order.
        if ($payment['status'] === 'PAID') {
            if ($mapped === 'PAID') {
                $this->cancelOtherPendingTransactions((int) $booking['id'], (int) $payment['id']);
            }
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => 'Transaction already processed as PAID.',
            ]);
        }

        // 5. Perbarui database dalam Database Transaction
        $db = \Config\Database::connect();
        $db->transStart();

        if ($mapped === 'PAID') {
            if (!$this->applyPaymentSuccess($booking, $payment, (array) $statusObj)) {
                $db->transRollback();
                return $this->response->setStatusCode(500)->setJSON([
                    'status'  => 'error',
                    'message' => 'Database transaction failed.',
                ]);
            }
        } elseif ($mapped === 'FAILED') {
            $this->paymentModel->update($payment['id'], [
                'status' => 'FAILED',
                'notes'  => 'Pembayaran ditolak/dibatalkan (' . $txStatus . ')',
            ]);
        } elseif ($mapped === 'EXPIRED') {
            $this->paymentModel->update($payment['id'], [
                'status' => 'EXPIRED',
                'notes'  => 'Waktu pembayaran kedaluwarsa di Midtrans',
            ]);

            if ($booking['status'] === 'PENDING') {
                $this->availabilityModel->expireStaleBookings();
            }
        } elseif ($mapped === 'REFUNDED') {
            $this->paymentModel->update($payment['id'], [
                'status' => 'REFUNDED',
                'notes'  => 'Dana dikembalikan (Refund)',
            ]);
            $this->bookingModel->update($booking['id'], [
                'payment_status' => 'REFUNDED',
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            log_message('error', 'Midtrans Webhook: Transaction commit failed for Order ID: ' . $orderId);

            return $this->response->setStatusCode(500)->setJSON([
                'status'  => 'error',
                'message' => 'Database transaction failed.',
            ]);
        }

        if ($mapped === 'PAID') {
            $this->cancelOtherPendingTransactions((int) $booking['id'], (int) $payment['id']);
        }

        return $this->response->setJSON([
            'status'  => 'success',
            'message' => 'Webhook notification processed successfully.',
        ]);
    }

    /**
     * Fallback proses form submit standar
     */
    public function process(string $invoiceNo)
    {
        return redirect()->to('/track/' . $invoiceNo . '/payment');
    }

    /**
     * Helper privat: Terapkan keberhasilan pembayaran ke database secara atomik
     */
    protected function applyPaymentSuccess(array $booking, array $payment, array $midtransData = []): bool
    {
        $paymentMethod  = $midtransData['payment_type'] ?? ($payment['method'] ?: 'MIDTRANS');
        $provider       = $midtransData['bank'] ?? ($midtransData['issuer'] ?? 'MIDTRANS');
        $settlementTime = $midtransData['settlement_time'] ?? date('Y-m-d H:i:s');
        $db = \Config\Database::connect();

        $db->transStart();

        if (($payment['status'] ?? '') !== 'PAID') {
            if ($db->DBDriver === 'MySQLi') {
                $db->query(
                    'SELECT id FROM ' . $db->protectIdentifiers('bookings') . ' WHERE id = ? FOR UPDATE',
                    [(int) $booking['id']]
                );
            }

            $grossAmount = round((float) ($payment['gateway_amount'] ?? $payment['amount']), 2);
            $depositReceived = (float) ($db->table('payments')->selectSum('amount', 'total')
                ->where('booking_id', (int) $booking['id'])
                ->where('payment_type', 'DEPOSIT')
                ->where('direction', 'IN')
                ->where('status', 'PAID')
                ->get()->getRow('total') ?? 0);
            $depositOutstanding = max(0.0, (float) ($booking['deposit_total'] ?? 0) - $depositReceived);
            $allocation = \App\Libraries\BookingMoney::splitDepositPayment($grossAmount, $depositOutstanding);
            $now = date('Y-m-d H:i:s');

            $update = [
                'payment_type'   => $allocation['rental'] > 0 ? 'RENTAL_PAYMENT' : 'DEPOSIT',
                'amount'         => $allocation['rental'] > 0 ? $allocation['rental'] : $allocation['deposit'],
                'gateway_amount' => $grossAmount,
                'status'         => 'PAID',
                'paid_at'        => $settlementTime,
                'method'         => strtoupper((string) $paymentMethod),
                'provider'       => strtoupper((string) $provider),
                'notes'          => 'Midtrans ' . $paymentMethod . ' (Order ID: ' . ($payment['reference_no'] ?? '') . ')',
                'updated_at'     => $now,
            ];
            $db->table('payments')->where('id', (int) $payment['id'])
                ->where('status', 'PENDING')->update($update);

            if ($db->affectedRows() === 0) {
                $current = $db->table('payments')->where('id', (int) $payment['id'])->get()->getRowArray();
                if (!$current || $current['status'] !== 'PAID') {
                    $db->transRollback();
                    return false;
                }
            } elseif ($allocation['deposit'] > 0 && $allocation['rental'] > 0) {
                $db->table('payments')->insert([
                    'booking_id'          => (int) $booking['id'],
                    'payment_no'          => 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5))),
                    'payment_type'        => 'DEPOSIT',
                    'direction'           => 'IN',
                    'method'              => strtoupper((string) $paymentMethod),
                    'provider'            => strtoupper((string) $provider),
                    'reference_no'        => null,
                    'amount'              => $allocation['deposit'],
                    'gateway_amount'      => $grossAmount,
                    'status'              => 'PAID',
                    'paid_at'             => $settlementTime,
                    'received_by_user_id' => null,
                    'notes'               => 'Alokasi deposit Midtrans Order ID: ' . ($payment['reference_no'] ?? ''),
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }
        }

        // Recalculate from payment rows to keep partial and repeated notifications consistent.
        (new \App\Libraries\BookingMoney($db))->recalc((int) $booking['id']);
        $updatedBooking = $this->bookingModel->find($booking['id']);
        if (!$updatedBooking) {
            $db->transRollback();
            return false;
        }

        // 3. Catat history perubahan status booking jika status berubah
        if ($booking['status'] === 'PENDING' && $updatedBooking['payment_status'] === 'PAID') {
            $this->bookingModel->update($booking['id'], ['status' => 'CONFIRMED']);
            $this->historyModel->insert([
                'booking_id'         => $booking['id'],
                'old_status'         => 'PENDING',
                'new_status'         => 'CONFIRMED',
                'changed_by_user_id' => null,
                'note'               => 'Pembayaran lunas diverifikasi via Midtrans (' . strtoupper($paymentMethod) . ')',
                'changed_at'         => $settlementTime,
            ]);
        }

        $db->transComplete();

        return $db->transStatus() !== false;
    }

    /**
     * Best-effort cancel other open gateway orders after one order has settled.
     * Keep local records pending when Midtrans cannot confirm cancellation.
     */
    private function cancelOtherPendingTransactions(int $bookingId, int $paidPaymentId): void
    {
        $db = \Config\Database::connect();
        $pending = $db->table('payments')
            ->where('booking_id', $bookingId)
            ->where('provider', 'MIDTRANS')
            ->where('status', 'PENDING')
            ->where('id !=', $paidPaymentId)
            ->where('reference_no !=', '')
            ->get()->getResultArray();

        foreach ($pending as $payment) {
            $orderId = (string) $payment['reference_no'];
            if (!$this->midtransService->cancelTransaction($orderId)) {
                log_message('warning', 'Could not cancel competing Midtrans order ' . $orderId . ' after payment #' . $paidPaymentId . ' settled.');
                continue;
            }

            $db->table('payments')
                ->where('id', (int) $payment['id'])
                ->where('status', 'PENDING')
                ->update([
                    'status'     => 'FAILED',
                    'notes'      => mb_substr(trim((string) ($payment['notes'] ?? '') . ' Dibatalkan karena transaksi lain berhasil dibayar.'), 0, 255),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        }
    }
}
