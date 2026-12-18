<?php
$bizName = $bizName ?? 'Rental Universal';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #1e293b;
        line-height: 1.6;
        margin: 0;
        padding: 0;
        background: #f1f5f9;
    }

    .wrapper {
        max-width: 560px;
        margin: 0 auto;
        padding: 32px 16px;
    }

    .card {
        background: #fff;
        border-radius: 16px;
        padding: 40px 32px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
    }

    .logo {
        text-align: center;
        margin-bottom: 24px;
        font-weight: 700;
        font-size: 1.1rem;
        color: #4f46e5;
    }

    h1 {
        font-size: 1.3rem;
        margin: 0 0 16px;
        color: #0f172a;
    }

    p {
        margin: 0 0 14px;
        color: #475569;
        font-size: .95rem;
    }

    .note {
        font-size: .82rem;
        color: #94a3b8;
        margin-top: 20px;
        border-top: 1px solid #e2e8f0;
        padding-top: 16px;
    }

    .footer {
        text-align: center;
        margin-top: 24px;
        color: #94a3b8;
        font-size: .78rem;
    }
    </style>
</head>

<body
    style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#1e293b;line-height:1.6;">
    <div class="wrapper" style="max-width:560px;margin:0 auto;padding:32px 16px;">
        <div class="card" style="background:#ffffff;border-radius:16px;padding:40px 32px;">
            <div class="logo"
                style="text-align:center;margin-bottom:24px;font-weight:700;font-size:17px;color:#4f46e5;">
                🔑 <?= esc($bizName) ?>
            </div>
            <h1 style="font-size:21px;margin:0 0 16px;color:#0f172a;">Halo, <?= esc($name) ?></h1>
            <p style="margin:0 0 14px;color:#475569;font-size:15px;">Kami menerima permintaan untuk mengatur ulang
                password akun internal Anda.</p>
            <p style="margin:0 0 14px;color:#475569;font-size:15px;">Klik tombol di bawah untuk membuat password baru:
            </p>
            <p style="text-align:center;margin:0 0 14px;">
                <a href="<?= esc($resetLink, 'attr') ?>" class="btn"
                    style="display:inline-block;padding:14px 32px;background-color:#4f46e5;background-image:linear-gradient(115deg,#4f46e5,#06b6d4);color:#ffffff;text-decoration:none;border-radius:10px;font-weight:700;font-size:15px;">
                    Reset Password
                </a>
            </p>
            <p style="margin:0 0 14px;color:#475569;font-size:15px;">Atau salin link ini ke browser Anda:</p>
            <p
                style="word-break:break-all;font-size:13px;color:#64748b;background:#f8fafc;padding:10px 14px;border-radius:8px;margin:0 0 14px;">
                <?= esc($resetLink) ?>
            </p>
            <div class="note"
                style="font-size:13px;color:#94a3b8;margin-top:20px;border-top:1px solid #e2e8f0;padding-top:16px;">
                <p style="margin:0 0 8px;color:#94a3b8;font-size:13px;">⏰ Link ini berlaku selama
                    <strong><?= esc($expiresIn) ?></strong>.</p>
                <p style="margin:0;color:#94a3b8;font-size:13px;">Jika Anda tidak meminta reset password, abaikan email
                    ini. Password Anda tidak akan berubah.</p>
            </div>
        </div>
        <div class="footer" style="text-align:center;margin-top:24px;color:#94a3b8;font-size:12px;">
            Email ini dikirim otomatis oleh sistem <?= esc($bizName) ?>.<br>
            Jangan balas email ini.
        </div>
    </div>
</body>

</html>