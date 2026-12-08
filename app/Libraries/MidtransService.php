<?php

namespace App\Libraries;

use Config\Midtrans as MidtransConfig;
use Exception;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class MidtransService
{
    protected MidtransConfig $config;

    public function __construct(?MidtransConfig $config = null)
    {
        $this->config = $config ?? config(MidtransConfig::class);
        $this->config->initSdk();
    }

    /**
     * Dapatkan konfigurasi Midtrans
     */
    public function getConfig(): MidtransConfig
    {
        return $this->config;
    }

    /**
     * Generate Snap Token dan data transaksi Midtrans
     */
    public function createSnapTransaction(array $booking, array $items = [], ?string $methodCategory = null): array
    {
        $this->config->initSdk();

        $grossAmount = (int) round((float) ($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']));
        if ($grossAmount <= 0) {
            throw new Exception('Nominal transaksi tidak valid.');
        }

        // A random suffix prevents concurrent retries for the same booking from reusing an order ID.
        $orderId = 'ORD-' . $booking['invoice_no'] . '-' . bin2hex(random_bytes(5));

        // Customer snapshot data
        $custName  = trim((string) ($booking['customer_name_snapshot'] ?? 'Pelanggan'));
        $custPhone = trim((string) ($booking['customer_phone_snapshot'] ?? ''));
        $custEmail = trim((string) ($booking['customer_email_snapshot'] ?? ''));
        if (empty($custEmail)) {
            $custEmail = 'customer@rentaluniversal.test';
        }

        // Normalisasi nomor telepon
        $cleanPhone = preg_replace('/[^0-9]/', '', $custPhone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }

        // Consolidated Item Details agar sum(item_details) = gross_amount persis
        $itemTitle = 'Sewa Peralatan #' . substr($booking['invoice_no'], 0, 30);
        $itemDetails = [
            [
                'id'       => substr($booking['invoice_no'], 0, 50),
                'price'    => $grossAmount,
                'quantity' => 1,
                'name'     => $itemTitle,
            ],
        ];

        // Hitung masa berlaku transaksi (expiry)
        $expiryDuration = $this->config->expiryDuration;
        $expiryUnit     = $this->config->expiryUnit;

        if (!empty($booking['expires_at'])) {
            $diffSeconds = strtotime($booking['expires_at']) - time();
            if ($diffSeconds > 60) {
                $expiryDuration = max(2, (int) ceil($diffSeconds / 60));
                $expiryUnit     = 'minute';
            }
        }

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'first_name' => $custName,
                'email'      => $custEmail,
                'phone'      => $cleanPhone,
            ],
            'item_details' => $itemDetails,
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit'       => $expiryUnit,
                'duration'   => $expiryDuration,
            ],
        ];

        // Filter payment channels jika kategori spesifik dipilih
        $methodCategory = strtoupper(trim((string) $methodCategory));
        if ($methodCategory === 'BANK_TRANSFER') {
            $params['enabled_payments'] = ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'cimb_va', 'other_va', 'echannel'];
        } elseif ($methodCategory === 'QRIS') {
            $params['enabled_payments'] = ['qris', 'gopay', 'shopeepay'];
        } elseif ($methodCategory === 'EWALLET') {
            $params['enabled_payments'] = ['gopay', 'shopeepay'];
        }

        $snapResponse = Snap::createTransaction($params);

        return [
            'token'        => $snapResponse->token,
            'redirect_url' => $snapResponse->redirect_url,
            'order_id'     => $orderId,
            'gross_amount' => $grossAmount,
            'client_key'   => $this->config->clientKey,
            'snap_js_url'  => $this->config->getSnapJsUrl(),
        ];
    }

    /**
     * Verifikasi Signature Key Notifikasi Webhook Midtrans
     * SHA512(order_id + status_code + gross_amount + ServerKey)
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $serverKey = $this->config->serverKey;
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Ensure a gateway response refers to the exact persisted payment and amount.
     */
    public function matchesPayment(array $payment, string $orderId, string $grossAmount): bool
    {
        $referenceNo = (string) ($payment['reference_no'] ?? '');
        $paymentAmount = $payment['gateway_amount'] ?? $payment['amount'] ?? null;

        if (
            $orderId === ''
            || $referenceNo !== $orderId
            || !is_numeric($paymentAmount)
            || !is_finite((float) $paymentAmount)
            || !preg_match('/\A\d+(?:\.\d{1,2})?\z/D', $grossAmount)
        ) {
            return false;
        }

        return number_format((float) $paymentAmount, 2, '.', '')
            === number_format((float) $grossAmount, 2, '.', '');
    }

    /**
     * Cancel an unsettled Midtrans transaction.
     */
    public function cancelTransaction(string $orderId): bool
    {
        try {
            $this->config->initSdk();

            return (string) Transaction::cancel($orderId) === '200';
        } catch (Throwable $e) {
            log_message('error', 'Midtrans cancellation failed for Order ID ' . $orderId . ': ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Cek status transaksi langsung ke server Midtrans API
     */
    public function checkStatus(string $orderId): ?object
    {
        $this->config->initSdk();

        try {
            return Transaction::status($orderId);
        } catch (Exception $e) {
            log_message('error', 'Midtrans status check error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Map status transaksi Midtrans ke status aplikasi internal
     */
    public function mapStatus(string $transactionStatus, ?string $fraudStatus = null): string
    {
        $status = strtolower(trim($transactionStatus));
        $fraud  = strtolower(trim((string) $fraudStatus));

        if ($status === 'capture') {
            return ($fraud === 'challenge') ? 'PENDING' : 'PAID';
        }

        if ($status === 'settlement') {
            return 'PAID';
        }

        if ($status === 'pending') {
            return 'PENDING';
        }

        if ($status === 'deny' || $status === 'cancel') {
            return 'FAILED';
        }

        if ($status === 'expire') {
            return 'EXPIRED';
        }

        if ($status === 'refund' || $status === 'partial_refund') {
            return 'REFUNDED';
        }

        return 'PENDING';
    }
}
