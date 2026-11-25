<?php

ob_start();
require __DIR__ . '/../vendor/codeigniter4/framework/system/Test/bootstrap.php';

config('Database')->defaultGroup = 'default';
config('Database')->tests = config('Database')->default;

use App\Controllers\Customer\AuthController;
use App\Libraries\OtpService;
use App\Models\CustomerAccountModel;
use App\Models\CustomerLoginOtpModel;
use App\Models\CustomerModel;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use Config\App;

$logs = [];
$allPassed = true;

function assertScenario(int $num, string $name, bool $pass, string $detail = '') {
    global $allPassed, $logs;
    $status = $pass ? "[PASS]" : "[FAIL]";
    $logs[] = sprintf("Scenario %02d %s: %s %s", $num, $status, $name, $detail ? "({$detail})" : "");
    if (!$pass) {
        $allPassed = false;
    }
}

function req(string $method, string $uri, array $post = [], array $headers = []) {
    $config = new App();
    $uriObj = new URI('http://localhost:8080/' . ltrim($uri, '/'));
    $userAgent = new UserAgent();
    $request = new IncomingRequest($config, $uriObj, null, $userAgent);
    $request->setMethod($method);
    if (!empty($post)) {
        $request->setGlobal('post', $post);
    }
    foreach ($headers as $k => $v) {
        $request->setHeader($k, $v);
    }
    return $request;
}

$db = \Config\Database::connect('default');
$otpModel = new CustomerLoginOtpModel($db);
$accModel = new CustomerAccountModel($db);
$custModel = new CustomerModel($db);
$otpService = new OtpService();

// Clean up any test records for the test phone
$testPhone = '+6285707180115';
$db->table('customer_login_otps')->where('phone', $testPhone)->delete();

// Skenario 1: Membuka halaman login
try {
    $request = req('GET', 'account/login');
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->login();
    $html = is_string($res) ? $res : (string) $res->getBody();
    assertScenario(1, "Membuka halaman login", strpos($html, 'Masuk ke Akun Anda') !== false && strpos($html, 'phoneInput') !== false, "HTML rendered correctly");
} catch (\Throwable $e) {
    assertScenario(1, "Membuka halaman login", false, $e->getMessage());
}

// Skenario 2: Input nomor WhatsApp valid
$valValid = $otpService->validateAndNormalizePhone('085707180115');
assertScenario(2, "Input nomor WhatsApp valid", $valValid['valid'] && $valValid['canonical'] === '+6285707180115', "Normalized to +6285707180115");

// Skenario 3: Input nomor tidak valid
$valInvalid = $otpService->validateAndNormalizePhone('08123');
assertScenario(3, "Input nomor tidak valid", !$valInvalid['valid'] && $valInvalid['error_type'] === 'too_short', "Rejected as too_short");

// Skenario 4: Klik Kirim OTP (Request validation in controller)
try {
    $request = req('POST', 'account/login/send-otp', ['phone' => '123', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->sendOtp();
    $data = json_decode($res->getBody(), true);
    assertScenario(4, "Klik Kirim OTP validasi server", $res->getStatusCode() === 422 && $data['code'] === 'invalid_format', "HTTP 422 format invalid");
} catch (\Throwable $e) {
    assertScenario(4, "Klik Kirim OTP validasi server", false, $e->getMessage());
}

// Skenario 5: OTP berhasil dikirim ke WhatsApp via Device 5
try {
    $request = req('POST', 'account/login/send-otp', ['phone' => '085707180115', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->sendOtp();
    $data = json_decode($res->getBody(), true);
    $latestOtp = $otpModel->latestPendingByPhone($testPhone);
    assertScenario(5, "OTP berhasil dikirim", $res->getStatusCode() === 200 && $data['status'] === 'success' && $latestOtp !== null, "HTTP 200, status=success, DB pending OTP created");
} catch (\Throwable $e) {
    assertScenario(5, "OTP berhasil dikirim", false, $e->getMessage());
}

// Skenario 9: Klik kirim OTP berulang (Cooldown berjalan)
try {
    $request = req('POST', 'account/login/send-otp', ['phone' => '085707180115', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->sendOtp();
    $data = json_decode($res->getBody(), true);
    assertScenario(9, "Klik kirim OTP berulang (Cooldown)", $res->getStatusCode() === 429 && $data['code'] === 'cooldown' && isset($data['remaining']), "HTTP 429 cooldown active, remaining: " . ($data['remaining'] ?? ''));
} catch (\Throwable $e) {
    assertScenario(9, "Klik kirim OTP berulang (Cooldown)", false, $e->getMessage());
}

// Skenario 6: OTP salah (Verifikasi ditolak)
try {
    session()->set('customer_login_phone', $testPhone);
    $request = req('POST', 'account/verify', ['code' => '000000', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->verifyOtp();
    $data = json_decode($res->getBody(), true);
    assertScenario(6, "OTP salah (Verifikasi ditolak)", $res->getStatusCode() === 422 && $data['code'] === 'otp_invalid', "HTTP 422 otp_invalid");
} catch (\Throwable $e) {
    assertScenario(6, "OTP salah (Verifikasi ditolak)", false, $e->getMessage());
}

// Skenario 7: OTP kedaluwarsa
try {
    // Force latest OTP to be expired
    $otp = $otpModel->latestPendingByPhone($testPhone);
    if ($otp) {
        $db->table('customer_login_otps')->where('id', $otp['id'])->update([
            'expires_at' => date('Y-m-d H:i:s', time() - 10)
        ]);
    }
    $request = req('POST', 'account/verify', ['code' => '123456', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->verifyOtp();
    $data = json_decode($res->getBody(), true);
    assertScenario(7, "OTP kedaluwarsa", $res->getStatusCode() === 422 && $data['code'] === 'otp_expired', "HTTP 422 otp_expired");
} catch (\Throwable $e) {
    assertScenario(7, "OTP kedaluwarsa", false, $e->getMessage());
}

// Skenario 8 & 12: OTP benar & Login berhasil -> Session terbentuk
try {
    // Generate fresh OTP
    $account = $accModel->findByLoginPhone($testPhone);
    $correctCode = '882244';
    $newOtpId = $otpModel->insert([
        'customer_account_id' => $account['id'],
        'phone' => $testPhone,
        'purpose' => 'LOGIN',
        'code_hash' => $otpService->hashCode($correctCode),
        'expires_at' => date('Y-m-d H:i:s', time() + 300),
        'attempt_count' => 0,
        'max_attempts' => 5,
        'status' => 'PENDING',
        'requested_ip' => '127.0.0.1',
        'user_agent' => 'TestRunner',
    ], true);

    $request = req('POST', 'account/verify', ['code' => $correctCode, 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->verifyOtp();
    $data = json_decode($res->getBody(), true);
    
    $isLoggedIn = session()->get('customer_logged_in') === true;
    $sessionCustId = session()->get('customer_id');
    
    assertScenario(8, "OTP benar (Verifikasi berhasil)", $res->getStatusCode() === 200 && $data['status'] === 'success', "HTTP 200 success");
    assertScenario(12, "Login berhasil (Session customer terbentuk)", $isLoggedIn && !empty($sessionCustId), "Session customer_logged_in=true, ID={$sessionCustId}");
} catch (\Throwable $e) {
    assertScenario(8, "OTP benar (Verifikasi berhasil)", false, $e->getMessage());
    assertScenario(12, "Login berhasil (Session customer terbentuk)", false, $e->getMessage());
}

// Skenario 13: Refresh halaman setelah login -> Redirect konsisten
try {
    $request = req('GET', 'account/login');
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->login();
    $isRedirect = ($res instanceof \CodeIgniter\HTTP\RedirectResponse);
    assertScenario(13, "Refresh halaman setelah login", $isRedirect, "Redirected to dashboard");
} catch (\Throwable $e) {
    assertScenario(13, "Refresh halaman setelah login", false, $e->getMessage());
}

// Skenario 14: Logout -> Session customer dihapus
try {
    $request = req('POST', 'account/logout');
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->logout();
    $loggedOut = session()->get('customer_logged_in') === null;
    assertScenario(14, "Logout (Session dihapus)", $loggedOut, "Session customer_logged_in removed");
} catch (\Throwable $e) {
    assertScenario(14, "Logout (Session dihapus)", false, $e->getMessage());
}

// Skenario 10: Melebihi batas request (Rate limit per phone/IP)
try {
    // Insert 5 recent OTPs to hit limit
    for ($i = 0; $i < 5; $i++) {
        $otpModel->insert([
            'customer_account_id' => $account['id'],
            'phone' => $testPhone,
            'purpose' => 'LOGIN',
            'code_hash' => 'dummy',
            'expires_at' => date('Y-m-d H:i:s', time() + 300),
            'status' => 'PENDING',
            'requested_ip' => '127.0.0.1',
            'created_at' => date('Y-m-d H:i:s', time() - 70 - ($i * 10)), // past 60s cooldown
        ]);
    }
    
    $request = req('POST', 'account/login/send-otp', ['phone' => '085707180115', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->sendOtp();
    $data = json_decode($res->getBody(), true);
    assertScenario(10, "Melebihi batas request (Rate limiting)", $res->getStatusCode() === 429 && $data['code'] === 'rate_limit_exceeded', "HTTP 429 rate_limit_exceeded with title: " . ($data['title'] ?? ''));
} catch (\Throwable $e) {
    assertScenario(10, "Melebihi batas request (Rate limiting)", false, $e->getMessage());
}

// Skenario 11: Provider WhatsApp gagal -> Status FAILED di DB & HTTP 503/provider_error
try {
    // Temporarily point to invalid URL to simulate provider failure
    $origGateway = config(\Config\Whatsapp::class)->gatewayUrl;
    config(\Config\Whatsapp::class)->gatewayUrl = 'https://invalid-non-existent-domain-123456.com/send';
    
    // Clear cooldown
    $db->table('customer_login_otps')->where('phone', '+6289911223344')->delete();
    
    $request = req('POST', 'account/login/send-otp', ['phone' => '089911223344', 'ajax' => '1'], [
        'X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json',
    ]);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->sendOtp();
    $data = json_decode($res->getBody(), true);
    
    // Check DB record marked as FAILED
    $failedOtp = $db->table('customer_login_otps')->where('phone', '+6289911223344')->orderBy('id', 'DESC')->get()->getRowArray();
    
    // Restore gateway
    config(\Config\Whatsapp::class)->gatewayUrl = $origGateway;
    
    assertScenario(11, "Provider WhatsApp gagal (Error ditangani)", $res->getStatusCode() === 503 && $data['code'] === 'provider_error' && $failedOtp['status'] === 'FAILED', "HTTP 503 provider_error, DB status=FAILED");
} catch (\Throwable $e) {
    assertScenario(11, "Provider WhatsApp gagal (Error ditangani)", false, $e->getMessage());
}

// Skenario 15: Membuka login melalui HP (Responsive check)
try {
    $request = req('GET', 'account/login', [], ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)']);
    $ctrl = new AuthController();
    $ctrl->initController($request, service('response'), service('logger'));
    $res = $ctrl->login();
    $html = is_string($res) ? $res : (string) $res->getBody();
    assertScenario(15, "Membuka login melalui HP (Responsif)", strpos($html, '@media (max-width: 767.98px)') !== false && strpos($html, 'viewport') !== false, "Responsive mobile CSS present");
} catch (\Throwable $e) {
    assertScenario(15, "Membuka login melalui HP (Responsif)", false, $e->getMessage());
}

// Clean up test records
$db->table('customer_login_otps')->where('phone', $testPhone)->delete();
$db->table('customer_login_otps')->where('phone', '+6289911223344')->delete();

ob_end_clean();

echo "\n======================================================\n";
echo "      HASIL 15 SKENARIO PENGUJIAN AUTENTIKASI        \n";
echo "======================================================\n";
foreach ($logs as $log) {
    echo $log . "\n";
}
echo "======================================================\n";
if ($allPassed) {
    echo "🎉 SELURUH 15 SKENARIO BERHASIL LULUS (ALL 15 PASSED)!\n";
} else {
    echo "❌ ADA SKENARIO YANG GAGAL!\n";
}
echo "======================================================\n";
