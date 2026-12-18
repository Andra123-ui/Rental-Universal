<?php

if (!function_exists('smtp_read_r')) {
    function smtp_read_r($fp): string
    {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }
}

if (!function_exists('smtp_cmd_r')) {
    function smtp_cmd_r($fp, string $cmd): string
    {
        fputs($fp, $cmd . "\r\n");
        return smtp_read_r($fp);
    }
}

if (!function_exists('kirim_email_smtp')) {
    /**
     * Kirim email HTML via SMTP (SSL) memakai kredensial dari .env
     */
    function kirim_email_smtp(string $to, string $subject, string $htmlBody, ?string $fromName = null): bool
    {
        $host      = env('email.SMTPHost', 'mail.gusaha.id');
        $port      = (int) env('email.SMTPPort', 465);
        $fromEmail = (string) env('email.SMTPUser', '');
        $fromPass  = (string) env('email.SMTPPass', '');
        $fromName  = $fromName ?: (string) env('email.fromName', 'Rental Universal');

        // Cegah header injection
        $to       = str_replace(["\r", "\n"], '', $to);
        $fromName = str_replace(["\r", "\n"], '', $fromName);

        if ($fromEmail === '' || $fromPass === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            log_message('error', 'kirim_email_smtp: konfigurasi/penerima tidak valid');
            return false;
        }

        $fp = @fsockopen('ssl://' . $host, $port, $errno, $errstr, 15);
        if (!$fp) {
            log_message('error', "kirim_email_smtp: gagal konek SMTP ({$errno}) {$errstr}");
            return false;
        }
        stream_set_timeout($fp, 15);

        smtp_read_r($fp);
        smtp_cmd_r($fp, 'EHLO localhost');
        smtp_cmd_r($fp, 'AUTH LOGIN');
        smtp_cmd_r($fp, base64_encode($fromEmail));
        $auth = smtp_cmd_r($fp, base64_encode($fromPass));

        if (strpos($auth, '235') === false) {
            log_message('error', 'kirim_email_smtp: autentikasi SMTP gagal');
            fclose($fp);
            return false;
        }

        smtp_cmd_r($fp, "MAIL FROM:<{$fromEmail}>");
        $rcpt = smtp_cmd_r($fp, "RCPT TO:<{$to}>");
        if (strpos($rcpt, '250') === false && strpos($rcpt, '251') === false) {
            log_message('error', 'kirim_email_smtp: penerima ditolak: ' . trim($rcpt));
            smtp_cmd_r($fp, 'QUIT');
            fclose($fp);
            return false;
        }

        smtp_cmd_r($fp, 'DATA');

                $domain = substr(strrchr($fromEmail, '@'), 1) ?: 'localhost';

        $msg  = "Date: " . date('r') . "\r\n";
        $msg .= "From: {$fromName} <{$fromEmail}>\r\n";
        $msg .= "To: {$to}\r\n";
        $msg .= "Message-ID: <" . bin2hex(random_bytes(12)) . "@{$domain}>\r\n";
        $msg .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($htmlBody)) . "\r\n.\r\n";

        fputs($fp, $msg);
        $resp = smtp_read_r($fp);
        smtp_cmd_r($fp, 'QUIT');
        fclose($fp);

                $ok = strpos($resp, '250') !== false;
        log_message($ok ? 'info' : 'error', 'kirim_email_smtp: ke=' . $to . ' respon=' . trim($resp));
        return $ok;
    }
}