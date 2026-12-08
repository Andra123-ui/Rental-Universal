<?php
$loginUsername = old('username');
if (!is_string($loginUsername) || $loginUsername === '') {
    $loginUsername = $rememberedUsername ?? '';
}

$error   = session()->getFlashdata('error');
$info    = session()->getFlashdata('info');
$success = session()->getFlashdata('success');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login Internal — <?= esc(site_business()['business_name'] ?? 'Rental Universal') ?></title>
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

    * {
        box-sizing: border-box;
    }

    html {
        min-height: 100%;
        -webkit-text-size-adjust: 100%;
    }

    body {
        min-height: 100vh;
        margin: 0;
        display: grid;
        place-items: center;
        padding: 32px;
        background:
            radial-gradient(900px 500px at 0% 100%, rgba(6, 182, 212, .14), transparent 60%),
            radial-gradient(900px 520px at 100% 0%, rgba(79, 70, 229, .13), transparent 60%),
            var(--paper);
        color: var(--ink);
        font-family: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
        -webkit-font-smoothing: antialiased;
    }

    .auth-shell {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(390px, .92fr);
        width: min(100%, 980px);
        min-height: 590px;
        overflow: hidden;
        border: 1px solid rgba(226, 232, 240, .9);
        border-radius: 26px;
        background: #fff;
        box-shadow: 0 32px 80px -38px rgba(15, 23, 42, .38);
        animation: enter .45s ease both;
    }

    .brand-panel {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
        padding: 42px;
        background:
            radial-gradient(420px 360px at 100% 0%, rgba(6, 182, 212, .4), transparent 67%),
            linear-gradient(145deg, #172554 0%, #111C3A 58%, #0B1428 100%);
        color: #fff;
    }

    .brand-panel::after {
        position: absolute;
        right: -100px;
        bottom: -155px;
        width: 390px;
        height: 390px;
        border: 1px solid rgba(255, 255, 255, .13);
        border-radius: 50%;
        box-shadow: 0 0 0 38px rgba(255, 255, 255, .035), 0 0 0 78px rgba(255, 255, 255, .025);
        content: "";
        pointer-events: none;
    }

    .brand-lockup {
        display: flex;
        align-items: center;
        gap: 12px;
        font-weight: 600;
        letter-spacing: -.02em;
    }

    .brand-mark {
        display: grid;
        width: 42px;
        height: 42px;
        place-items: center;
        border: 1px solid rgba(255, 255, 255, .28);
        border-radius: 13px;
        background: linear-gradient(135deg, var(--accent), var(--accent-2));
        box-shadow: 0 10px 24px rgba(6, 182, 212, .18);
        font-family: 'Fraunces', serif;
        font-size: 1rem;
        font-weight: 600;
    }

    .brand-copy {
        position: relative;
        z-index: 1;
        max-width: 430px;
        margin: 64px 0;
    }

    .eyebrow {
        margin: 0 0 16px;
        color: #A5F3FC;
        font-size: .73rem;
        font-weight: 700;
        letter-spacing: .14em;
        text-transform: uppercase;
    }

    .brand-copy h1 {
        margin: 0 0 18px;
        font-family: 'Fraunces', Georgia, serif;
        font-size: clamp(2.4rem, 5vw, 3.5rem);
        font-weight: 500;
        letter-spacing: -.045em;
        line-height: 1.08;
    }

    .brand-copy p {
        max-width: 360px;
        margin: 0;
        color: #C7D2FE;
        font-size: 1rem;
        line-height: 1.75;
    }

    .secure-note {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 10px;
        color: #CBD5E1;
        font-size: .82rem;
    }

    .secure-note svg {
        width: 18px;
        height: 18px;
        flex: 0 0 auto;
        color: #67E8F9;
    }

    .login-panel {
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 56px clamp(32px, 5vw, 64px);
    }

    .login-header {
        margin-bottom: 30px;
    }

    .login-header .eyebrow {
        margin-bottom: 10px;
        color: var(--accent);
        letter-spacing: .1em;
    }

    .login-header h2 {
        margin: 0 0 8px;
        font-family: 'Fraunces', Georgia, serif;
        font-size: 2rem;
        font-weight: 600;
        letter-spacing: -.035em;
    }

    .login-header p {
        margin: 0;
        color: var(--muted);
        font-size: .94rem;
        line-height: 1.6;
    }

    .alert {
        margin: 0 0 20px;
        padding: 12px 14px;
        border: 1px solid transparent;
        border-radius: 12px;
        font-size: .88rem;
        line-height: 1.5;
    }

    .alert-error {
        border-color: #FECACA;
        background: #FEF2F2;
        color: #B91C1C;
    }

    .alert-success {
        border-color: #BBF7D0;
        background: #F0FDF4;
        color: #166534;
    }

    .alert-info {
        border-color: #BFDBFE;
        background: #EFF6FF;
        color: #1D4ED8;
    }

    .field {
        margin-bottom: 19px;
    }

    .field label {
        display: block;
        margin-bottom: 8px;
        color: #334155;
        font-size: .85rem;
        font-weight: 600;
    }

    .field input {
        width: 100%;
        height: 50px;
        padding: 0 14px;
        border: 1px solid #CBD5E1;
        border-radius: 11px;
        outline: 0;
        background: #F8FAFC;
        color: var(--ink);
        font: inherit;
        font-size: .94rem;
        transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .field input::placeholder {
        color: #94A3B8;
    }

    .field input:hover {
        border-color: #94A3B8;
    }

    .field input:focus {
        border-color: var(--accent);
        outline: 0;
        background: #fff;
        box-shadow: var(--ring);
    }

    /* ===== Password toggle ===== */
    .pw-wrap {
        position: relative;
    }

    .pw-wrap input {
        padding-right: 48px;
    }

    .pw-toggle {
        position: absolute;
        top: 50%;
        right: 6px;
        display: grid;
        width: 38px;
        height: 38px;
        place-items: center;
        border: 0;
        border-radius: 9px;
        background: transparent;
        color: #64748B;
        cursor: pointer;
        transform: translateY(-50%);
        transition: background .18s ease, color .18s ease;
    }

    .pw-toggle:hover {
        background: #E2E8F0;
        color: var(--ink);
    }

    .pw-toggle:focus-visible {
        outline: 3px solid rgba(79, 70, 229, .3);
        outline-offset: 2px;
    }

    .pw-toggle svg {
        width: 20px;
        height: 20px;
    }

    .pw-toggle .icon-eye-off {
        display: none;
    }

    .pw-toggle.is-visible .icon-eye {
        display: none;
    }

    .pw-toggle.is-visible .icon-eye-off {
        display: block;
    }

    .login-options {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin: 4px 0 24px;
        font-size: .84rem;
    }

    .remember-label {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: #475569;
        cursor: pointer;
    }

    .remember-label input {
        width: 17px;
        height: 17px;
        margin: 0;
        accent-color: var(--accent);
    }

    .credential-hint {
        margin: -12px 0 20px;
        color: var(--muted);
        font-size: .75rem;
        line-height: 1.5;
    }

    .forgot-link,
    .back-link {
        color: var(--accent);
        font-weight: 600;
        text-decoration: none;
        transition: color .18s ease;
    }

    .forgot-link:hover,
    .back-link:hover {
        color: #3730A3;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    .forgot-link:focus-visible,
    .back-link:focus-visible,
    .remember-label input:focus-visible,
    .submit-button:focus-visible {
        outline: 3px solid rgba(79, 70, 229, .3);
        outline-offset: 3px;
    }

    .submit-button {
        display: flex;
        width: 100%;
        min-height: 52px;
        align-items: center;
        justify-content: center;
        gap: 10px;
        border: 0;
        border-radius: 12px;
        background: linear-gradient(115deg, var(--accent), #4338CA 48%, var(--accent-2));
        box-shadow: 0 12px 24px -12px rgba(79, 70, 229, .72);
        color: #fff;
        font: inherit;
        font-size: .95rem;
        font-weight: 700;
        cursor: pointer;
        transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
    }

    .submit-button:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 16px 28px -12px rgba(79, 70, 229, .78);
        filter: saturate(1.08);
    }

    .submit-button:disabled {
        cursor: wait;
        opacity: .76;
    }

    .submit-button svg {
        width: 18px;
        height: 18px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 25px;
        color: var(--muted);
        font-size: .84rem;
        font-weight: 500;
    }

    .back-link:hover {
        color: var(--accent);
    }

    .back-link svg {
        width: 18px;
        height: 18px;
        flex: 0 0 auto;
    }

    @keyframes enter {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 760px) {
        body {
            padding: 20px;
        }

        .auth-shell {
            grid-template-columns: 1fr;
            max-width: 480px;
            min-height: auto;
        }

        .brand-panel {
            min-height: 210px;
            padding: 24px 28px;
        }

        .brand-copy {
            margin: 30px 0 4px;
        }

        .brand-copy h1 {
            margin-bottom: 8px;
            font-size: 2rem;
        }

        .brand-copy p,
        .secure-note {
            display: none;
        }

        .login-panel {
            padding: 34px 28px;
        }
    }

    @media (max-width: 380px) {
        body {
            padding: 12px;
        }

        .auth-shell {
            border-radius: 20px;
        }

        .login-panel {
            padding: 30px 22px;
        }

        .login-options {
            align-items: flex-start;
            flex-direction: column;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        *,
        *::before,
        *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            scroll-behavior: auto !important;
            transition-duration: .01ms !important;
        }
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
                <p class="eyebrow">Ruang kerja internal</p>
                <h1>Semua operasional, lebih terarah.</h1>
                <p>Masuk untuk mengelola layanan dan aktivitas rental Universal dengan aman.</p>
            </div>

            <div class="secure-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
                <span>Akses khusus untuk tim Rental Universal</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="loginTitle">
            <header class="login-header">
                <p class="eyebrow">Login internal</p>
                <h2 id="loginTitle">Selamat datang</h2>
                <p>Masuk dengan username dan password akun internal Anda.</p>
            </header>

            <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>
            <?php if ($info): ?>
            <div class="alert alert-info" role="status"><?= esc($info) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success" role="status"><?= esc($success) ?></div>
            <?php endif; ?>

            <form action="<?= site_url('backoffice/login') ?>" method="post" id="boLogin" autocomplete="on">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="username">Username atau email</label>
                    <input type="text" id="username" name="username" value="<?= esc($loginUsername, 'attr') ?>"
                        placeholder="Masukkan username atau email" autocomplete="username" maxlength="80" required
                        autofocus>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="pw-wrap">
                        <input type="password" id="password" name="password" placeholder="Masukkan password"
                            autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" id="pwToggle" aria-label="Tampilkan password"
                            aria-pressed="false">
                            <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.8" aria-hidden="true">
                                <path d="M3 3l18 18"></path>
                                <path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"></path>
                                <path d="M9.9 5.2A10.6 10.6 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2"></path>
                                <path d="M6.2 6.2A17.3 17.3 0 0 0 2 12s3.5 7 10 7a10.4 10.4 0 0 0 4.1-.8"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-label" for="remember">
                        <input type="checkbox" id="remember" name="remember" value="1"
                            <?= old('remember') || !empty($rememberedUsername) ? 'checked' : '' ?>>
                        <span>Ingat saya di perangkat ini</span>
                    </label>
                    <a href="<?= site_url('backoffice/forgot-password') ?>" class="forgot-link">Lupa password?</a>
                </div>
                <p class="credential-hint">Username diingat selama 30 hari. Password diisi otomatis oleh browser jika
                    kredensial tersimpan.</p>

                <button type="submit" class="submit-button" id="boBtn">
                    <span>Masuk ke dashboard</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M5 12h14"></path>
                        <path d="m13 6 6 6-6 6"></path>
                    </svg>
                </button>
            </form>

            <a href="<?= site_url('/') ?>" class="back-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m15 18-6-6 6-6"></path>
                    <path d="M9 12h12"></path>
                </svg>
                <span>Kembali ke situs Rental Universal</span>
            </a>
        </section>
    </main>

    <script>
    const loginForm = document.getElementById('boLogin');
    const usernameInput = document.getElementById('username');
    const rememberInput = document.getElementById('remember');
    const usernameStorageKey = 'rental-universal.backoffice.username';
    const usernameExpiryKey = usernameStorageKey + '.expires';

    function forgetUsername() {
        localStorage.removeItem(usernameStorageKey);
        localStorage.removeItem(usernameExpiryKey);
    }

    function rememberUsername() {
        const username = usernameInput.value.trim();
        if (rememberInput.checked && username !== '') {
            localStorage.setItem(usernameStorageKey, username);
            localStorage.setItem(usernameExpiryKey, String(Date.now() + 2592000000));
        }
    }

    const savedUsername = localStorage.getItem(usernameStorageKey);
    const usernameExpiresAt = Number(localStorage.getItem(usernameExpiryKey));
    if (savedUsername && usernameExpiresAt > Date.now()) {
        if (!usernameInput.value) {
            usernameInput.value = savedUsername;
        }
        rememberInput.checked = true;
    } else {
        forgetUsername();
    }

    if (rememberInput.checked) {
        rememberUsername();
    }

    usernameInput.addEventListener('input', function() {
        if (rememberInput.checked) {
            rememberUsername();
        }
    });

    rememberInput.addEventListener('change', function() {
        if (rememberInput.checked) {
            rememberUsername();
        } else {
            forgetUsername();
        }
    });

    loginForm.addEventListener('submit', function() {
        if (rememberInput.checked) {
            rememberUsername();
        } else {
            forgetUsername();
        }

        const button = document.getElementById('boBtn');
        button.querySelector('span').textContent = 'Memproses...';
        button.disabled = true;
    });

    /* ===== Password visibility toggle ===== */
    const pwInput = document.getElementById('password');
    const pwToggle = document.getElementById('pwToggle');

    pwToggle.addEventListener('click', function() {
        const show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        pwToggle.classList.toggle('is-visible', show);
        pwToggle.setAttribute('aria-pressed', String(show));
        pwToggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        pwInput.focus({
            preventScroll: true
        });
    });
    </script>
</body>

</html>