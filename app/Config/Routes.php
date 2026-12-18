<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =====================================================
// PUBLIC
// =====================================================

$routes->get('/', 'Home::index');

// Katalog
$routes->get('/catalog', 'Katalog::index');
$routes->get('/item/cek-tersedia/(:any)', 'Katalog::cekTersedia/$1');
$routes->get('/item/(:any)', 'Katalog::detail/$1');

// =====================================================
// CART
// =====================================================

$routes->get('/cart', 'Cart::index');
$routes->post('/cart/tambah', 'Cart::tambah');
$routes->post('/cart/update', 'Cart::update');

// Key cart berbentuk: 4_9608d5630bb5d1885f30e8510d4b0527
// Jadi gunakan (:segment), bukan (:num)
$routes->get('/cart/hapus/(:segment)', 'Cart::hapus/$1');

// =====================================================
// CHECKOUT
// =====================================================

$routes->get('/checkout', 'Checkout::index', ['filter' => 'customerAuth']);
// POST publik: simpan pilihan ke session, lalu arahkan ke login bila belum login
$routes->post('/checkout/langsung', 'Checkout::langsung');
// GET: dipakai setelah login untuk melanjutkan checkout langsung
$routes->get('/checkout/langsung', 'Checkout::langsungLanjut', ['filter' => 'customerAuth']);
$routes->post('/checkout/simpan-customer', 'Checkout::simpanCustomer', ['filter' => 'customerAuth']);

$routes->get('/checkout/fulfillment', 'Checkout::fulfillment', ['filter' => 'customerAuth']);
$routes->post('/checkout/fulfillment', 'Checkout::simpanFulfillment', ['filter' => 'customerAuth']);

$routes->get('/checkout/review', 'Checkout::review', ['filter' => 'customerAuth']);
$routes->post('/checkout/proses', 'Checkout::proses', ['filter' => 'customerAuth']);
$routes->get('/checkout/berhasil/(:segment)', 'Checkout::berhasil/$1', ['filter' => 'customerAuth']);

// =====================================================
// CEK BOOKING (guest, tanpa login)
// =====================================================

$routes->get('/cek-booking', 'CekBooking::index');

// TERMS & CONDITIONS
$routes->get('/terms', 'Terms::index');

// =====================================================
// BANTUAN / FAQ
// =====================================================

$routes->get('/help', 'Help::index');

// =====================================================
// TRACKING & PAYMENT
// =====================================================

$routes->get('/track/(:segment)', 'Tracking::index/$1', ['filter' => 'customerAuth']);
$routes->get('/track/(:segment)/payment', 'Payment::index/$1', ['filter' => 'customerAuth']);
$routes->post('/track/(:segment)/payment/process', 'Payment::process/$1', ['filter' => 'customerAuth']);
$routes->post('/track/(:segment)/payment/snap-token', 'Payment::getSnapToken/$1', ['filter' => 'customerAuth']);
$routes->get('/track/(:segment)/payment/check-status', 'Payment::checkStatus/$1', ['filter' => 'customerAuth']);
$routes->post('/track/(:segment)/payment/finish', 'Payment::finish/$1', ['filter' => 'customerAuth']);

// MIDTRANS WEBHOOK (Server-to-Server)
$routes->post('/payment/notification', 'Payment::notification');
$routes->post('/midtrans/notification', 'Payment::notification');
$routes->post('/api/midtrans/webhook', 'Payment::notification');

// =====================================================
// CUSTOMER PORTAL & AUTH (OTP WhatsApp)
// =====================================================

$routes->group('account', [
    'namespace' => 'App\Controllers\Customer',
], static function ($routes) {

    // -------------------------------------------------
    // CAUTH-01: Login (nomor HP)
    // -------------------------------------------------
    $routes->get('login',           'AuthController::login');
    $routes->post('login/send-otp', 'AuthController::sendOtp');

    // -------------------------------------------------
    // CAUTH-02: Verifikasi OTP
    // -------------------------------------------------
    $routes->get('verify',              'AuthController::verifyForm');
    $routes->post('verify',             'AuthController::verifyOtp');
    $routes->post('verify/resend',      'AuthController::resendOtp');
    $routes->get('verify/change-phone', 'AuthController::changePhone');

    // -------------------------------------------------
    // CAUTH-03: Onboarding (wajib login, session sudah dibuat di verifyOtp)
    // -------------------------------------------------
    $routes->get('onboarding',  'AuthController::onboardingForm',   ['filter' => 'customerAuth']);
    $routes->post('onboarding', 'AuthController::onboardingSubmit', ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CAUTH-04: Logout
    // -------------------------------------------------
    $routes->post('logout', 'AuthController::logout');

    // -------------------------------------------------
    // CUS-01: Dashboard Customer
    // -------------------------------------------------
    $routes->get('/', 'Dashboard::index', ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-02: Riwayat Booking
    // -------------------------------------------------
    $routes->get('bookings', 'Bookings::index', ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-03: Detail Booking & Cetak Invoice
    // -------------------------------------------------
    $routes->get('bookings/(:segment)/print', 'BookingDetail::print/$1', ['filter' => 'customerAuth']);
    $routes->get('bookings/(:segment)',       'BookingDetail::show/$1',  ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-04: Pembayaran Saya
    // -------------------------------------------------
    $routes->get('payments', 'Payments::index', ['filter' => 'customerAuth']);
    $routes->post('payments/upload-proof/(:segment)', 'Payments::uploadProof/$1', ['filter' => 'customerAuth']);
    $routes->get('payments/receipt/(:segment)',       'Payments::receipt/$1',     ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-05: Invoice & Dokumen
    // -------------------------------------------------
    $routes->get('documents', 'Documents::index', ['filter' => 'customerAuth']);
    $routes->get('documents/download/(:num)', 'Documents::download/$1', ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-06: Profil Saya
    // -------------------------------------------------
    $routes->get('profile',        'Profile::index',  ['filter' => 'customerAuth']);
    $routes->post('profile/update', 'Profile::update', ['filter' => 'customerAuth']);
    $routes->get('profile/photo',   'Profile::photo',  ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-07: Dokumen Identitas
    // -------------------------------------------------
    $routes->get('identity-documents', 'IdentityDocuments::index', ['filter' => 'customerAuth']);
    $routes->post('identity-documents/upload', 'IdentityDocuments::upload', ['filter' => 'customerAuth']);
    $routes->post('identity-documents/delete/(:num)', 'IdentityDocuments::delete/$1', ['filter' => 'customerAuth']);
    $routes->get('identity-documents/file/(:num)',    'IdentityDocuments::file/$1',   ['filter' => 'customerAuth']);

    // -------------------------------------------------
    // CUS-08: Keamanan Akun
    // -------------------------------------------------
    $routes->get('security', 'Security::index', ['filter' => 'customerAuth']);
    $routes->post('security/phone/request-otp', 'Security::requestPhoneOtp', ['filter' => 'customerAuth']);
    $routes->post('security/phone/verify-otp',  'Security::verifyPhoneOtp',  ['filter' => 'customerAuth']);
    $routes->post('security/phone/cancel-otp',  'Security::cancelPhoneOtp',  ['filter' => 'customerAuth']);
});

// =====================================================
// BACKOFFICE
// =====================================================

$routes->group('backoffice', ['namespace' => 'App\Controllers\Backoffice'], static function ($routes) {
    $routes->get('/', 'AuthController::login');
    $routes->post('login', 'AuthController::attempt');
    $routes->post('logout', 'AuthController::logout');
    $routes->get('forgot-password', 'AuthController::forgotPassword');
    $routes->post('forgot-password', 'AuthController::forgotPasswordProcess');
    $routes->get('reset-password', 'AuthController::resetPassword');
    $routes->post('reset-password', 'AuthController::resetPasswordProcess');

    $routes->get('dashboard', 'DashboardController::index', ['filter' => 'backofficeAuth']);

    // Produk: lihat daftar
    $routes->get('produk', 'ProdukController::index', ['filter' => 'backofficeAuth:product.view,product.manage']);

        // Produk: tambah / ubah / aktif-nonaktif / duplikat / media CAT 01-02
    $routes->group('produk', ['filter' => 'backofficeAuth:product.manage'], static function ($routes) {
        $routes->get('baru', 'ProdukController::create');
        $routes->post('simpan', 'ProdukController::store');
        $routes->get('ubah/(:segment)', 'ProdukController::edit/$1');
        $routes->post('ubah/(:segment)', 'ProdukController::update/$1');
        $routes->post('status/(:segment)', 'ProdukController::status/$1');
        $routes->post('duplikat/(:segment)', 'ProdukController::duplicate/$1');
        $routes->post('media/(:segment)', 'ProdukController::media/$1');
    });

    // CAT-03: Kategori
    $routes->group('kategori', ['filter' => 'backofficeAuth:category.manage,product.manage'], static function ($routes) {
        $routes->get('/', 'CategoryController::index');
        $routes->get('baru', 'CategoryController::create');
        $routes->post('simpan', 'CategoryController::store');
        $routes->get('ubah/(:segment)', 'CategoryController::edit/$1');
        $routes->post('ubah/(:segment)', 'CategoryController::update/$1');
        $routes->post('status/(:segment)', 'CategoryController::status/$1');
        $routes->post('urutan/(:segment)', 'CategoryController::move/$1');
    });

    // Jenis
    $routes->group('jenis', ['filter' => 'backofficeAuth:jenis.manage'], static function ($routes) {
        $routes->get('/', 'JenisController::index');
        $routes->get('baru', 'JenisController::create');
        $routes->post('simpan', 'JenisController::store');
        $routes->get('ubah/(:segment)', 'JenisController::edit/$1');
        $routes->post('ubah/(:segment)', 'JenisController::update/$1');
        $routes->post('status/(:segment)', 'JenisController::status/$1');
    });

    // Verifikasi identitas customer
    $routes->group('verifikasi-identitas', ['filter' => 'backofficeAuth:customer.verify'], static function ($routes) {
        $routes->get('/', 'CustomerVerification::index');
        $routes->get('(:segment)', 'CustomerVerification::show/$1');
        $routes->get('(:segment)/file', 'CustomerVerification::file/$1');
        $routes->post('(:segment)/approve', 'CustomerVerification::approve/$1');
        $routes->post('(:segment)/reject', 'CustomerVerification::reject/$1');
    });

    $routes->get('customer-photo/(:num)', 'CustomerVerification::profilePhoto/$1', ['filter' => 'backofficeAuth:customer.verify']);

        // Booking backoffice: BOOK-01 s/d BOOK-04
    // Route literal HARUS sebelum '(:segment)'.
    $routes->group('bookings', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:booking.view'];
        $manage = ['filter' => 'backofficeAuth:booking.manage'];
        $verify = ['filter' => 'backofficeAuth:payment.verify,booking.manage'];
        $create = ['filter' => 'backofficeAuth:booking.create,booking.manage'];
        $update = ['filter' => 'backofficeAuth:booking.update,booking.manage'];

        $routes->get('export', 'BookingController::export', $manage);

        // BOOK-03
        $routes->get('baru', 'BookingCreateController::create', $create);
        $routes->get('check', 'BookingCreateController::check', $create);
        $routes->get('customers', 'BookingCreateController::customers', $create);
        $routes->post('simpan', 'BookingCreateController::store', $create);

        // BOOK-01 / BOOK-02
        $routes->get('/', 'BookingController::index', $view);
        $routes->get('(:segment)', 'BookingDetailController::show/$1', $view);
        $routes->get('(:segment)/invoice', 'BookingDetailController::invoice/$1', ['filter' => 'backofficeAuth:document.view,payment.view,booking.manage']);

        // BOOK-04
        $routes->get('(:segment)/ubah', 'BookingEditController::edit/$1', $update);
        $routes->get('(:segment)/ubah/check', 'BookingEditController::check/$1', $update);
        $routes->post('(:segment)/ubah', 'BookingEditController::update/$1', $update);

        $routes->post('(:segment)/confirm', 'BookingController::confirm/$1', ['filter' => 'backofficeAuth:booking.approve,booking.manage']);
        $routes->post('(:segment)/cancel', 'BookingController::cancel/$1', ['filter' => 'backofficeAuth:booking.cancel,booking.manage']);
        $routes->post('(:segment)/payment', 'BookingDetailController::payment/$1', ['filter' => 'backofficeAuth:payment.manage,payment.refund,booking.manage']);
        $routes->post('(:segment)/payment/(:segment)/verify', 'BookingDetailController::verifyPayment/$1/$2', $verify);
        $routes->post('(:segment)/payment/(:segment)/reject', 'BookingDetailController::rejectPayment/$1/$2', $verify);
        $routes->post('(:segment)/charge', 'BookingDetailController::charge/$1', ['filter' => 'backofficeAuth:charge.manage,booking.manage']);
        $routes->post('(:segment)/charge/(:segment)/void', 'BookingDetailController::voidCharge/$1/$2', ['filter' => 'backofficeAuth:charge.manage,booking.manage']);
        $routes->post('(:segment)/assign', 'BookingDetailController::assign/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
        $routes->post('(:segment)/assign/(:segment)/cancel', 'BookingDetailController::cancelAssign/$1/$2', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
        $routes->post('(:segment)/handover', 'BookingDetailController::handover/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
        $routes->post('(:segment)/note', 'BookingDetailController::note/$1', $manage);
    });

    // FIN-01..04: Keuangan
    $paymentView = ['filter' => 'backofficeAuth:payment.view,payment.verify,payment.refund,booking.manage'];
    $depositView = ['filter' => 'backofficeAuth:deposit.view,deposit.manage,payment.refund,booking.manage'];
    $chargeView = ['filter' => 'backofficeAuth:charge.view,charge.manage,booking.manage'];
    $routes->get('payments', 'FinanceController::payments', $paymentView);
    $routes->get('payments/export', 'FinanceController::exportPayments', ['filter' => 'backofficeAuth:report.export,booking.manage']);
    $routes->get('payments/(:segment)/proof', 'FinanceController::proof/$1', $paymentView);
    $routes->get('payments/(:segment)', 'FinanceController::payment/$1', $paymentView);
    $routes->get('deposits', 'FinanceController::deposits', $depositView);
    $routes->post('deposits/deduct', 'FinanceController::deductDeposit', ['filter' => 'backofficeAuth:deposit.manage,booking.manage']);
    $routes->post('deposits/(:segment)/close', 'FinanceController::closeDeposit/$1', ['filter' => 'backofficeAuth:deposit.manage,booking.manage']);
    $routes->get('charges', 'FinanceController::charges', $chargeView);
    $routes->post('charges/(:segment)/invoice', 'FinanceController::invoiceCharge/$1', ['filter' => 'backofficeAuth:charge.manage,booking.manage']);

    // OPS-01..05: Operasional
    $operationsView = ['filter' => 'backofficeAuth:operations.view,booking.manage'];
    $routes->get('assignments', 'OperationsController::assignments', $operationsView);
    $routes->post('assignments/(:segment)/reassign', 'OperationsController::reassign/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->post('assignments/(:segment)/status', 'OperationsController::assignmentStatus/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->get('handovers', 'OperationsController::handovers', $operationsView);
    $routes->get('handovers/detail/(:segment)', 'OperationsController::handoverDetail/$1', $operationsView);
    $routes->get('handovers/file/(:segment)/signature', 'OperationsController::handoverSignature/$1', $operationsView);
    $routes->get('handovers/file/(:segment)/photo/(:segment)', 'OperationsController::handoverPhoto/$1/$2', $operationsView);
    $routes->get('handovers/(:segment)', 'OperationsController::handover/$1', $operationsView);
    $routes->get('damages', 'OperationsController::damages', $operationsView);
    $routes->get('damages/file/(:segment)', 'OperationsController::damageFile/$1', $operationsView);
    $routes->post('damages/report', 'OperationsController::reportDamage', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->post('damages/(:segment)/review', 'OperationsController::reviewDamage/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->post('damages/(:segment)/charge', 'OperationsController::createDamageCharge/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->post('damages/(:segment)/close', 'OperationsController::closeDamage/$1', ['filter' => 'backofficeAuth:operations.manage,booking.manage']);
    $routes->get('maintenance', 'OperationsController::maintenance', ['filter' => 'backofficeAuth:resource.view,resource.manage,product.view,product.manage']);

        // BOOK-05: Kalender Booking & Resource
    $routes->group('calendar', static function ($routes) {
        $routes->get('/', 'CalendarController::index', ['filter' => 'backofficeAuth:booking.view']);
        $routes->get('events', 'CalendarController::events', ['filter' => 'backofficeAuth:booking.view']);
        $routes->post('blackout', 'CalendarController::addBlackout', ['filter' => 'backofficeAuth:booking.manage']);
    });

        // CUST-01 s/d CUST-03
    $routes->group('customers', static function ($routes) {
        $view    = ['filter' => 'backofficeAuth:customer.view,customer.manage,customer.verify,booking.view'];
        $manage  = ['filter' => 'backofficeAuth:customer.manage,booking.manage'];
        $resolve = ['filter' => 'backofficeAuth:customer.resolve,customer.manage'];

        // CUST-03 (literal dulu)
        $routes->get('account-resolution', 'CustomerResolutionController::index', $resolve);
        $routes->get('account-resolution/case', 'CustomerResolutionController::show', $resolve);
        $routes->post('account-resolution/resolve', 'CustomerResolutionController::resolve', $resolve);
        $routes->post('account-resolution/manual', 'CustomerResolutionController::manual', $resolve);

        // CUST-01 / CUST-02
        $routes->get('/', 'CustomerController::index', $view);
        $routes->get('(:segment)', 'CustomerController::show/$1', $view);
        $routes->post('(:segment)/update', 'CustomerController::update/$1', $manage);
        $routes->post('(:segment)/account-status', 'CustomerController::accountStatus/$1', $manage);
        $routes->post('(:segment)/note', 'CustomerController::addNote/$1', $manage);
        $routes->post('(:segment)/document', 'CustomerController::addDocument/$1', $manage);
    });

        // =====================================================
    // RES-01 / RES-02: Resource
    // =====================================================
    $routes->group('resources', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:resource.view,resource.manage,product.view,product.manage'];
        $manage = ['filter' => 'backofficeAuth:resource.manage,product.manage'];

        $routes->get('/', 'ResourceController::index', $view);
        $routes->get('baru', 'ResourceController::create', $manage);
        $routes->post('simpan', 'ResourceController::store', $manage);
        $routes->get('ubah/(:segment)', 'ResourceController::edit/$1', $manage);
        $routes->post('ubah/(:segment)', 'ResourceController::update/$1', $manage);
        $routes->post('status/(:segment)', 'ResourceController::status/$1', $manage);
        $routes->post('hapus/(:segment)', 'ResourceController::delete/$1', $manage);

        $routes->get('(:segment)', 'ResourceController::show/$1', $view);
        $routes->post('(:segment)/maintenance', 'ResourceController::addMaintenance/$1', $manage);
        $routes->post('(:segment)/maintenance/(:segment)/status', 'ResourceController::maintenanceStatus/$1/$2', $manage);
    });

    // =====================================================
    // PKG-01: Package Builder
    // =====================================================
    $routes->group('packages', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:product.view,product.manage'];
        $manage = ['filter' => 'backofficeAuth:product.manage'];

        $routes->get('/', 'PackageController::index', $view);
        $routes->get('(:segment)', 'PackageController::show/$1', $view);
        $routes->post('(:segment)/komponen', 'PackageController::addComponent/$1', $manage);
        $routes->post('(:segment)/simpan', 'PackageController::save/$1', $manage);
        $routes->post('(:segment)/komponen/(:segment)/hapus', 'PackageController::removeComponent/$1/$2', $manage);
    });

    // =====================================================
    // PRICE-01: Aturan Harga
    // =====================================================
    $routes->group('pricing-rules', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:pricing.manage,product.view,product.manage'];
        $manage = ['filter' => 'backofficeAuth:pricing.manage,product.manage'];

        $routes->get('/', 'PricingRuleController::index', $view);
        $routes->get('baru', 'PricingRuleController::create', $manage);
        $routes->post('simpan', 'PricingRuleController::store', $manage);
        $routes->get('ubah/(:segment)', 'PricingRuleController::edit/$1', $manage);
        $routes->post('ubah/(:segment)', 'PricingRuleController::update/$1', $manage);
        $routes->post('toggle/(:segment)', 'PricingRuleController::toggle/$1', $manage);
        $routes->post('hapus/(:segment)', 'PricingRuleController::delete/$1', $manage);
    });

    // =====================================================
    // AVL-01: Aturan Ketersediaan
    // =====================================================
    $routes->group('availability-rules', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:availability.manage,product.view,product.manage'];
        $manage = ['filter' => 'backofficeAuth:availability.manage,product.manage'];

        $routes->get('/', 'AvailabilityRuleController::index', $view);
        $routes->get('baru', 'AvailabilityRuleController::create', $manage);
        $routes->post('simpan', 'AvailabilityRuleController::store', $manage);
        $routes->post('salin', 'AvailabilityRuleController::copy', $manage);
        $routes->get('ubah/(:segment)', 'AvailabilityRuleController::edit/$1', $manage);
        $routes->post('ubah/(:segment)', 'AvailabilityRuleController::update/$1', $manage);
        $routes->post('hapus/(:segment)', 'AvailabilityRuleController::delete/$1', $manage);
    });

    // =====================================================
    // BLK-01: Blackout / Blokir Jadwal
    // =====================================================
    $routes->group('blackouts', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:blackout.manage,booking.view,booking.manage'];
        $manage = ['filter' => 'backofficeAuth:blackout.manage,booking.manage'];

        $routes->get('/', 'BlackoutController::index', $view);
        $routes->get('baru', 'BlackoutController::create', $manage);
        $routes->post('simpan', 'BlackoutController::store', $manage);
        $routes->post('batal/(:segment)', 'BlackoutController::cancel/$1', $manage);
        $routes->post('aktifkan/(:segment)', 'BlackoutController::reactivate/$1', $manage);
    });


        // =====================================================
    // DOC-01: Dokumen
    // =====================================================
    $routes->group('documents', static function ($routes) {
        $view   = ['filter' => 'backofficeAuth:document.view,document.manage,customer.verify,customer.manage,customer.view'];
        $manage = ['filter' => 'backofficeAuth:document.manage'];
        $verify = ['filter' => 'backofficeAuth:customer.verify'];

        $routes->get('/', 'DocumentController::index', $view);
        $routes->get('file/(:segment)/(:segment)', 'DocumentController::file/$1/$2', $view);
        $routes->post('upload', 'DocumentController::upload', $manage);
        $routes->post('booking/(:segment)/visibility', 'DocumentController::visibility/$1', $manage);
        $routes->post('customer/(:segment)/verify', 'DocumentController::verifyCustomerDoc/$1', $verify);
        $routes->post('customer/(:segment)/reject', 'DocumentController::rejectCustomerDoc/$1', $verify);
    });

    // =====================================================
    // COM-01: Notifikasi
    // =====================================================
    $routes->group('notifications', static function ($routes) {
        $routes->get('/', 'NotificationController::index', ['filter' => 'backofficeAuth:notification.view']);
        $routes->post('send', 'NotificationController::send', ['filter' => 'backofficeAuth:notification.retry']);
        $routes->post('retry/(:segment)', 'NotificationController::retry/$1', ['filter' => 'backofficeAuth:notification.retry']);
    });

    // =====================================================
    // RPT-01..05: Laporan  (route literal sebelum export/(:segment))
    // =====================================================
    $routes->group('reports', static function ($routes) {
        $view = ['filter' => 'backofficeAuth:report.view'];
        $fin  = ['filter' => 'backofficeAuth:report.finance'];
        $exp  = ['filter' => 'backofficeAuth:report.export'];

        $routes->get('/', 'ReportController::index', ['filter' => 'backofficeAuth:report.view,report.finance']);
        $routes->get('bookings', 'ReportController::bookings', $view);
        $routes->get('finance', 'ReportController::finance', $fin);
        $routes->get('utilization', 'ReportController::utilizationPage', $view);
        $routes->get('customers', 'ReportController::customers', $view);
        $routes->get('export/(:segment)', 'ReportController::export/$1', $exp);
    });

        // =====================================================
    // ORG-01: Cabang / Lokasi
    // =====================================================
    $routes->group('branches', static function ($routes) {
        $f = ['filter' => 'backofficeAuth:branch.manage'];
        $routes->get('/', 'BranchController::index', $f);
        $routes->get('baru', 'BranchController::create', $f);
        $routes->post('simpan', 'BranchController::store', $f);
        $routes->get('ubah/(:segment)', 'BranchController::edit/$1', $f);
        $routes->post('ubah/(:segment)', 'BranchController::update/$1', $f);
        $routes->post('status/(:segment)', 'BranchController::status/$1', $f);
    });

    // =====================================================
    // USR-01: User Internal
    // =====================================================
    $routes->group('users', static function ($routes) {
        $f = ['filter' => 'backofficeAuth:user.manage'];
        $routes->get('/', 'UserController::index', $f);
        $routes->get('baru', 'UserController::create', $f);
        $routes->post('simpan', 'UserController::store', $f);
        $routes->get('ubah/(:segment)', 'UserController::edit/$1', $f);
        $routes->post('ubah/(:segment)', 'UserController::update/$1', $f);
        $routes->post('status/(:segment)', 'UserController::status/$1', $f);
        $routes->post('reset-password/(:segment)', 'UserController::resetPassword/$1', $f);
    });

    // =====================================================
    // SEC-01: Role   |   SEC-02: Permission Matrix
    // =====================================================
    $routes->group('roles', static function ($routes) {
        $f = ['filter' => 'backofficeAuth:role.manage'];
        $routes->get('/', 'RoleController::index', $f);
        $routes->get('baru', 'RoleController::create', $f);
        $routes->post('simpan', 'RoleController::store', $f);
        $routes->get('ubah/(:segment)', 'RoleController::edit/$1', $f);
        $routes->post('ubah/(:segment)', 'RoleController::update/$1', $f);
        $routes->post('hapus/(:segment)', 'RoleController::delete/$1', $f);
    });
    $routes->group('permissions', static function ($routes) {
        $f = ['filter' => 'backofficeAuth:permission.manage'];
        $routes->get('/', 'PermissionController::index', $f);
        $routes->post('simpan', 'PermissionController::save', $f);
    });

    // =====================================================
    // SET-01 Profil Usaha  |  SET-02 Pengaturan Sistem
    // =====================================================
    $routes->group('settings', static function ($routes) {
        $biz = ['filter' => 'backofficeAuth:setting.business'];
        $sys = ['filter' => 'backofficeAuth:setting.system'];
        $routes->get('business', 'SettingController::business', $biz);
        $routes->post('business', 'SettingController::saveBusiness', $biz);
        $routes->get('system', 'SettingController::system', $sys);
        $routes->post('system/tambah', 'SettingController::addSystem', $sys);
        $routes->post('system/simpan/(:segment)', 'SettingController::saveSystem/$1', $sys);
        $routes->post('system/override/hapus/(:segment)', 'SettingController::deleteOverride/$1', $sys);
    });

    // =====================================================
    // AUD-01: Activity Log
    // =====================================================
    $routes->group('activity-logs', static function ($routes) {
        $routes->get('export', 'ActivityLogController::export', ['filter' => 'backofficeAuth:audit.export']);
        $routes->get('/', 'ActivityLogController::index', ['filter' => 'backofficeAuth:audit.view']);
    });

    // =====================================================
    // ACC-01: Profil Saya & Password (cukup login)
    // =====================================================
    $routes->group('account', ['filter' => 'backofficeAuth'], static function ($routes) {
        $routes->get('/', 'AccountController::index');
        $routes->post('profil', 'AccountController::updateProfile');
        $routes->post('password', 'AccountController::changePassword');
        $routes->post('sesi/cabut', 'AccountController::revokeSessions');
    });

});

// =====================================================
// 404 CUSTOM OVERRIDE
// =====================================================
$routes->set404Override(static function () {
    return view('errors/html/error_404');
});