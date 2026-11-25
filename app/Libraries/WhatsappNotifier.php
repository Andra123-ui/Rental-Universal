<?php

namespace App\Libraries;

/**
 * Pengirim pesan WhatsApp transaksi lewat gateway Walazy (Config\Whatsapp)
 * dan pencatat log ke tabel `notifications`.
 *
 * JANGAN dipakai untuk OTP: OTP login tetap ditangani alur customer_login_otps
 * dan tidak boleh tersimpan sebagai plaintext di tabel notifications.
 *
 * Contoh pemakaian (mis. setelah booking dibuat):
 *   (new \App\Libraries\WhatsappNotifier())->sendAndLog(
 *       $bookingId, $customerId, 'BOOKING_CREATED', $phone, "Booking {$invoice} berhasil dibuat."
 *   );
 */
class WhatsappNotifier
{
    /**
     * Kirim satu pesan. Mengembalikan ['ok' => bool, 'error' => ?string].
     */
    public function send(string $to, string $text): array
    {
        $cfg = config('Whatsapp');

        if (!$cfg || $cfg->gatewayUrl === '' || $cfg->apiKey === '' || (int) $cfg->deviceId === 0) {
            return ['ok' => false, 'error' => 'Konfigurasi WhatsApp di .env belum lengkap.'];
        }

        $number = preg_replace('/\D+/', '', $to);
        if (strlen($number) < 8) {
            return ['ok' => false, 'error' => 'Nomor tujuan tidak valid.'];
        }

        try {
            $client = \Config\Services::curlrequest(['timeout' => 15, 'http_errors' => false]);
            $res    = $client->post($cfg->gatewayUrl, [
                'json' => [
                    'api_key'   => $cfg->apiKey,
                    'device_id' => $cfg->deviceId,
                    'to'        => $number,
                    'type'      => 'text',
                    'text'      => $text,
                ],
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'WhatsApp gateway error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gateway tidak dapat dihubungi: ' . mb_substr($e->getMessage(), 0, 200)];
        }

        $code = $res->getStatusCode();
        $body = (string) $res->getBody();
        $json = json_decode($body, true);

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'error' => 'Gateway membalas HTTP ' . $code . ': ' . mb_substr($body, 0, 300)];
        }

        if (is_array($json)) {
            foreach (['status', 'success'] as $key) {
                if (!array_key_exists($key, $json)) {
                    continue;
                }
                $v = $json[$key];
                if ($v === false || in_array(strtolower((string) $v), ['false', 'error', 'failed', 'fail', '0'], true)) {
                    $msg = $json['message'] ?? $json['error'] ?? 'Gateway menolak pesan.';
                    return ['ok' => false, 'error' => mb_substr(is_string($msg) ? $msg : json_encode($msg), 0, 400)];
                }
            }
        }

        return ['ok' => true, 'error' => null];
    }

    /**
     * Catat ke notifications lalu kirim. Status akhir SENT atau FAILED.
     */
    public function sendAndLog(?int $bookingId, ?int $customerId, string $template, string $to, string $message): array
    {
        $db = db_connect();

        $db->table('notifications')->insert([
            'booking_id'    => $bookingId,
            'customer_id'   => $customerId,
            'channel'       => 'WHATSAPP',
            'template_code' => mb_substr($template, 0, 80),
            'recipient'     => mb_substr($to, 0, 180),
            'subject'       => null,
            'message'       => $message,
            'status'        => 'QUEUED',
        ]);
        $id = (int) $db->insertID();

        $r = $this->send($to, $message);

        $db->table('notifications')->where('id', $id)->update($r['ok']
            ? ['status' => 'SENT', 'sent_at' => date('Y-m-d H:i:s'), 'error_message' => null]
            : ['status' => 'FAILED', 'error_message' => $r['error']]);

        return $r + ['id' => $id];
    }
}
