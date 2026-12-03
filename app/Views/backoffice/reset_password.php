<?php
$error = session()->getFlashdata('error');
$token = $token ?? '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Reset Password — <?= esc(site_business()['business_name'] ?? 'Rental Universal') ?></title>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
    :root {
        --accent: #4F46E5;
        --accent-2: #06B6D4;
        --ink: #0F172A;
        --muted: #64748B;
        --paper: #F4F7FC;
        --line: #E2E8F0;
        --ring: 0 0 0 4px rgba(79, 70, 229, .14);
    }

    * { box-sizing: border-box; }
    html { min-height: 100%; -webkit-text-size-adjust: 100%; }

    body {
        min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 32px;
        background:
            radial-gradient(900px 500px at 0% 100%, rgba(6, 182, 212, .14), transparent 60%),
            radial-gradient(900px 520px at 100% 0%, rgba(79, 70, 229, .13), transparent 60%),
            var(--paper);
        color: var(--ink);
        font-family: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    .auth-shell {
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(390px, .92fr);
        width: min(100%, 980px); min-height: 590px; overflow: hidden;
        border: 1px solid rgba(226, 232, 240, .9); border-radius: 26px;
        background: #fff; box-shadow: 0 32px 80px -38px rgba(15, 23, 42, .38);
        animation: enter .45s ease both;
    }

    .brand-panel {
        position: relative; display: flex; flex-direction: column; justify-content: space-between;
        overflow: hidden; padding: 42px;
        background:
            radial-gradient(420px 360px at 100% 0%, rgba(6, 182, 212, .4), transparent 67%),
            linear-gradient(145deg, #172554 0%, #111C3A 58%, #0B1428 100%);
        color: #fff;
    }

    .brand-panel::after {
        position: absolute; right: -100px; bottom: -155px; width: 390px; height: 390px;
        border: 1px solid rgba(255, 255, 255, .13); border-radius: 50%;
        box-shadow: 0 0 0 38px rgba(255, 255, 255, .035), 0 0 0 78px rgba(255, 255, 255, .025);
        content: ""; pointer-events: none;
    }

    .brand-lockup { display: flex; align-items: center; gap: 12px; font-weight: 600; letter-spacing: -.02em; }

    .brand-mark {
        display: grid; width: 42px; height: 42px; place-items: center;
        border: 1px solid rgba(255, 255, 255, .28); border-radius: 13px;
        background: linear-gradient(135deg, var(--accent), var(--accent-2));
        box-shadow: 0 10px 24px rgba(6, 182, 212, .18);
        font-family: 'Fraunces', serif; font-size: 1rem; font-weight: 600;
    }

    .brand-copy { position: relative; z-index: 1; max-width: 430px; margin: 64px 0; }
    .eyebrow { margin: 0 0 16px; color: #A5F3FC; font-size: .73rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }

    .brand-copy h1 {
        margin: 0 0 18px; font-family: 'Fraunces', Georgia, serif;
        font-size: clamp(2.4rem, 5vw, 3.5rem); font-weight: 500; letter-spacing: -.045em; line-height: 1.08;
    }

    .brand-copy p { max-width: 360px; margin: 0; color: #C7D2FE; font-size: 1rem; line-height: 1.75; }

    .secure-note { position: relative; z-index: 1; display: flex; align-items: center; gap: 10px; color: #CBD5E1; font-size: .82rem; }
    .secure-note svg { width: 18px; height: 18px; flex: 0 0 auto; color: #67E8F9; }

    .login-panel { display: flex; flex-direction: column; justify-content: center; padding: 56px clamp(32px, 5vw, 64px); }
    .login-header { margin-bottom: 30px; }
    .login-header .eyebrow { margin-bottom: 10px; color: var(--accent); letter-spacing: .1em; }
    .login-header h2 { margin: 0 0 8px; font-family: 'Fraunces', Georgia, serif; font-size: 2rem; font-weight: 600; letter-spacing: -.035em; }
    .login-header p { margin: 0; color: var(--muted); font-size: .94rem; line-height: 1.6; }

    .alert { margin: 0 0 20px; padding: 12px 14px; border: 1px solid transparent; border-radius: 12px; font-size: .88rem; line-height: 1.5; }
    .alert-error { border-color: #FECACA; background: #FEF2F2; color: #B91C1C; }

    .field { margin-bottom: 19px; }
    .field label { display: block; margin-bottom: 8px; color: #334155; font-size: .85rem; font-weight: 600; }
    .field input {
        width: 100%; height: 50px; padding: 0 14px; border: 1px solid #CBD5E1; border-radius: 11px;
        outline: 0; background: #F8FAFC; color: var(--ink); font: inherit; font-size: .94rem;
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }
    .field input::placeholder { color: #94A3B8; }
    .field input:hover { border-color: #94A3B8; }
    .field input:focus { border-color: var(--accent); outline: 0; background: #fff; box-shadow: var(--ring); }

    .submit-button {
        display: flex; width: 100%; min-height: 52px; align-items: center; justify-content: center; gap: 10px;
        border: 0; border-radius: 12px;
        background: linear-gradient(115deg, var(--accent), #4338CA 48%, var(--accent-2));
        box-shadow: 0 12px 24px -12px rgba(79, 70, 229, .72);
        color: #fff; font: inherit; font-size: .95rem; font-weight: 700; cursor: pointer;
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }
    .submit-button:hover:not(:disabled) { transform: translateY(-1px); box-shadow: 0 16px 28px -12px rgba(79, 70, 229, .78); filter: saturate(1.08); }
    .submit-button:disabled { cursor: wait; opacity: .76; }
    .submit-button svg { width: 18px; height: 18px; }

    .back-link {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        margin-top: 25px; color: var(--muted); font-size: .84rem; font-weight: 500;
        text-decoration: none; transition: color .18s ease;
    }
    .back-link:hover { color: var(--accent); text-decoration: underline; text-underline-offset: 3px; }
    .back-link svg { width: 18px; height: 18px; flex: 0 0 auto; }

    .password-rules { margin: -8px 0 16px; padding: 0 0 0 18px; color: var(--muted); font-size: .78rem; line-height: 1.7; }

    @keyframes enter { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    @media (max-width: 760px) {
        body { padding: 20px; }
        .auth-shell { grid-template-columns: 1fr; max-width: 480px; min-height: auto; }
        .brand-panel { min-height: 210px; padding: 24px 28px; }
        .brand-copy { margin: 30px 0 4px; }
        .brand-copy h1 { margin-bottom: 8px; font-size: 2rem; }
        .brand-copy p, .secure-note { display: none; }
        .login-panel { padding: 34px 28px; }
    }

    @media (max-width: 380px) {
        body { padding: 12px; }
        .auth-shell { border-radius: 20px; }
        .login-panel { padding: 30px 22px; }
    }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
    }
    </style>
</head>

<body>
    <main class="auth-shell">
        <section class="brand-panel" aria-label="Rental Universal">
            <div class="brand-lockup">
                <span class="brand-mark" aria-hidden="true">RU</span>
                <span>Rental Universal</span>
            </div>

            <div class="brand-copy">
                <p class="eyebrow">Password baru</p>
                <h1>Buat password baru</h1>
                <p>Masukkan password baru untuk akun internal Anda. Pastikan password kuat dan mudah diingat.</p>
            </div>

            <div class="secure-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
                <span>Password akan dienkripsi dan disimpan dengan aman</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="resetTitle">
            <header class="login-header">
                <p class="eyebrow">Reset password</p>
                <h2 id="resetTitle">Password Baru</h2>
                <p>Buat password baru untuk melanjutkan akses ke dashboard internal.</p>
            </header>

            <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>

            <form action="<?= site_url('backoffice/reset-password') ?>" method="post" id="resetForm">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">

                <div class="field">
                    <label for="password">Password baru</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="255"
                        required
                        autofocus>
                </div>

                <ul class="password-rules">
                    <li>Minimal 8 karakter</li>
                    <li>Disarankan campuran huruf besar, kecil, dan angka</li>
                </ul>

                <div class="field">
                    <label for="password_confirm">Konfirmasi password baru</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        placeholder="Ketik ulang password baru"
                        autocomplete="new-password"
                        minlength="8"
                        maxlength="255"
                        required>
                </div>

                <button type="submit" class="submit-button" id="resetBtn">
                    <span>Simpan Password Baru</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14"></path>
                        <path d="m13 6 6 6-6 6"></path>
                    </svg>
                </button>
            </form>

            <a href="<?= site_url('backoffice') ?>" class="back-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"></path>
                    <path d="M9 12h12"></path>
                </svg>
                <span>Kembali ke halaman login</span>
            </a>
        </section>
    </main>

    <script>
    document.getElementById('resetForm').addEventListener('submit', function(e) {
        const pw  = document.getElementById('password').value;
        const pw2 = document.getElementById('password_confirm').value;

        if (pw !== pw2) {
            e.preventDefault();
            alert('Password dan konfirmasi tidak sama.');
            return;
        }

        const btn = document.getElementById('resetBtn');
        btn.querySelector('span').textContent = 'Menyimpan...';
        btn.disabled = true;
    });
    </script>
</body>

</html>
