<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #1e293b; line-height: 1.6; margin: 0; padding: 0; background: #f1f5f9; }
        .wrapper { max-width: 560px; margin: 0 auto; padding: 32px 16px; }
        .card { background: #fff; border-radius: 16px; padding: 40px 32px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        .logo { text-align: center; margin-bottom: 24px; font-weight: 700; font-size: 1.1rem; color: #4f46e5; }
        h1 { font-size: 1.3rem; margin: 0 0 16px; color: #0f172a; }
        p { margin: 0 0 14px; color: #475569; font-size: .95rem; }
        .btn { display: inline-block; padding: 14px 32px; background: linear-gradient(115deg, #4f46e5, #06b6d4); color: #fff !important; text-decoration: none; border-radius: 10px; font-weight: 700; font-size: .95rem; margin: 8px 0 20px; }
        .note { font-size: .82rem; color: #94a3b8; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 16px; }
        .footer { text-align: center; margin-top: 24px; color: #94a3b8; font-size: .78rem; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="logo">🔑 Rental Universal</div>
            <h1>Halo, <?= esc($name) ?></h1>
            <p>Kami menerima permintaan untuk mengatur ulang password akun internal Anda.</p>
            <p>Klik tombol di bawah untuk membuat password baru:</p>
            <p style="text-align:center;">
                <a href="<?= esc($resetLink) ?>" class="btn">Reset Password</a>
            </p>
            <p>Atau salin link ini ke browser Anda:</p>
            <p style="word-break:break-all; font-size:.82rem; color:#64748b; background:#f8fafc; padding:10px 14px; border-radius:8px;">
                <?= esc($resetLink) ?>
            </p>
            <div class="note">
                <p style="margin-bottom:8px;">⏰ Link ini berlaku selama <strong><?= esc($expiresIn) ?></strong>.</p>
                <p style="margin:0;">Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.</p>
            </div>
        </div>
        <div class="footer">
            Email ini dikirim otomatis oleh sistem Rental Universal.<br>
            Jangan balas email ini.
        </div>
    </div>
</body>
</html>
