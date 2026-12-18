<?php

namespace App\Controllers;

use App\Libraries\BookingDateRange;
use App\Libraries\BookingFulfillmentAssignment;
use App\Models\CatalogItemModel;
use App\Models\CustomerModel;
use App\Models\BookingModel;
use App\Models\BookingItemModel;
use App\Models\BookingResourceAllocationModel;
use App\Models\ResourceModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class Checkout extends BaseController
{
    protected const CART_KEY = 'rental_cart';
    protected const CHECKOUT_KEY = 'checkout_data';
    protected const PAYMENT_WINDOW_MINUTES = 15;
    protected const COOLDOWN_SECONDS = 120;
    protected const BUY_NOW_KEY = 'buy_now_cart';
    protected $helpers = ['business'];

    private function getCart(): array
    {
        $buyNow = session()->get(self::BUY_NOW_KEY);
        if (!empty($buyNow)) {
            return $buyNow;
        }
        return session()->get(self::CART_KEY) ?? [];
    }

    private function normalizeDates(array $product, string $startAt, string $endAt): array
    {
        return BookingDateRange::normalize($product, $startAt, $endAt);
    }

    public function langsung()
{
    if (!$this->request->is('post')) {
        return redirect()->to('/catalog');
    }

    $itemId   = (int) $this->request->getPost('catalog_item_id');
    $branchId = (int) $this->request->getPost('branch_id') ?: null;
    $qty      = max(1, (int) $this->request->getPost('qty'));
    $startAt  = (string) $this->request->getPost('start_at');
    $endAt    = (string) $this->request->getPost('end_at');

    $product = (new CatalogItemModel())->find($itemId);
    if (!$product) {
        return redirect()->to('/catalog')->with('error', 'Item tidak ditemukan.');
    }

    // NORMALISASI WAKTU DI SINI
    [$startAt, $endAt] = $this->normalizeDates($product, $startAt, $endAt);

    if (!$itemId || strtotime($startAt) === false || strtotime($endAt) === false || strtotime($endAt) <= strtotime($startAt)) {
        return redirect()->back()->with('error', 'Pilih cabang dan tanggal sewa terlebih dahulu.');
    }

    $avail = (new \App\Models\AvailabilityModel())
        ->checkAvailability($itemId, $branchId, $startAt, $endAt, $qty);

    if (($avail['status'] ?? '') === 'unavailable') {
        return redirect()->back()->with('error', $avail['message'] ?? 'Item tidak tersedia pada jadwal yang dipilih.');
    }
    if (($avail['status'] ?? '') === 'limited' && $qty > $avail['available_units']) {
        $sisa = (int) floor($avail['available_units']);
        return redirect()->back()->with('error', "Stok tidak mencukupi. Tersisa {$sisa} unit untuk jadwal ini.");
    }

    $branch = $branchId
        ? \Config\Database::connect()->table('branches')->where('id', $branchId)->get()->getRowArray()
        : null;

    $key = $itemId . '_' . md5($branchId . $startAt . $endAt);

    session()->set(self::BUY_NOW_KEY, [
        $key => [
            'catalog_item_id' => $itemId,
            'qty'             => $qty,
            'branch_id'       => $branchId,
            'start_at'        => $startAt,
            'end_at'          => $endAt,
            'branch_name'     => $branch['name'] ?? null,
            'branch_address'  => $branch['address'] ?? null,
            'branch_phone'    => $branch['phone'] ?? null,
        ],
    ]);

    $co = session()->get(self::CHECKOUT_KEY) ?? [];
    unset($co['fulfillment_items']);
    session()->set(self::CHECKOUT_KEY, $co);

    // Belum login: arahkan ke login, setelah OTP kembali ke /checkout
    if (!session()->get('customer_logged_in')) {
        session()->set('customer_login_return_url', '/checkout');
        return redirect()->to(site_url('account/login'));
    }

    return redirect()->to('/checkout');
}

/**
 * Safety net: kalau ada yang membuka GET /checkout/langsung
 * (refresh / bookmark), lanjutkan ke checkout bila cart ada.
 */
public function langsungLanjut()
{
    if (empty(session()->get(self::BUY_NOW_KEY))) {
        return redirect()->to('/catalog')
            ->with('error', 'Pilihan checkout tidak ditemukan. Silakan pilih ulang.');
    }

    return redirect()->to('/checkout');
}

    public function index()
    {
        $cart = $this->getCart();
        if (empty($cart)) {
            return redirect()->to('/cart')->with('error', 'Keranjang Anda masih kosong.');
        }

        $loggedCustomer = null;
        if (session()->get('customer_logged_in')) {
            $customerModel = new CustomerModel();
            $loggedCustomer = $customerModel->find(session()->get('customer_id'));
        }

        return view('pub/checkout_customer', [
            'loggedCustomer' => $loggedCustomer,
        ]);
    }

    public function simpanCustomer()
    {
        $rules = [
            'name' => 'required|min_length[3]',
            'phone' => 'required|min_length[9]',
            'agree_terms' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', [
                'Nama, nomor HP, dan persetujuan syarat & ketentuan wajib diisi/dicentang.',
            ]);
        }

        if ((new \App\Libraries\OtpService())->normalizePhone((string) $this->request->getPost('phone')) === null) {
            return redirect()->back()->withInput()->with('errors', ['Format nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.']);
        }

        $wait = $this->cooldownRemaining((string) $this->request->getPost('phone'));
        if ($wait > 0) {
            return redirect()->back()->withInput()->with('error', "Pembayaran sebelumnya gagal. Anda bisa booking lagi dalam {$wait} detik.");
        }

        $authMode = $this->request->getPost('auth_mode');

        $data = [
            'name' => $this->request->getPost('name'),
            'phone' => $this->normalizePhone((string) $this->request->getPost('phone')),
            'email' => $this->request->getPost('email'),
            'notes' => $this->request->getPost('notes'),
            'is_guest' => $authMode !== 'account',
            'terms_agreed_version' => $this->request->getPost('terms_version'),
            'terms_agreed_at' => date('Y-m-d H:i:s'),
            'terms_agreed_ip' => $this->request->getIPAddress(),
        ];

        session()->set(self::CHECKOUT_KEY, array_merge(
            session()->get(self::CHECKOUT_KEY) ?? [],
            ['customer' => $data]
        ));

        return redirect()->to('/checkout/fulfillment');
    }

    public function fulfillment()
    { 
        $checkoutData = session()->get(self::CHECKOUT_KEY) ?? [];
        if (empty($checkoutData['customer'])) {
            return redirect()->to('/checkout')->with('error', 'Lengkapi data penyewa terlebih dahulu.');
        }

        $cart = $this->getCart();
        if (empty($cart)) {
            return redirect()->to('/cart')->with('error', 'Keranjang Anda kosong.');
        }

        $catalogModel = new CatalogItemModel();
        $availabilityModel = new \App\Models\AvailabilityModel();

        $cartItems = [];
        $subtotal = 0;

        foreach ($cart as $key => $line) {
            $product = $catalogModel->find($line['catalog_item_id']);
            if ($product) {
                $price = $availabilityModel->estimatePrice(
                    $product,
                    $line['branch_id'] ?? null,
                    $line['start_at'],
                    $line['end_at'],
                    (int) $line['qty']
                );

                $lineTotal = $price['subtotal'];
                $subtotal += $lineTotal;

                $cartItems[] = [
                    'key' => $key,
                    'catalog_item_id' => $product['id'],
                    'name' => $product['name'],
                    'item_type' => $product['item_type'],
                    'qty' => $line['qty'],
                    'start_at' => $line['start_at'],
                    'end_at' => $line['end_at'],
                    'line_total' => $lineTotal,
                    'branch_name' => $line['branch_name'] ?? null,
                    'branch_address' => $line['branch_address'] ?? null,
                    'branch_phone' => $line['branch_phone'] ?? null,
                ];
            }
        }

        return view('pub/checkout_fulfillment', [
            'cartItems' => $cartItems,
            'subtotal' => $subtotal,
            'grandTotal' => $subtotal
        ]);
    }

    public function simpanFulfillment()
    {
        $items = $this->request->getPost('items');
        $cart = $this->getCart();
        if (!is_array($items) || !$items || !$cart) {
            return redirect()->back()->withInput()->with('error', 'Pilih metode pemenuhan untuk setiap item booking.');
        }

        $catalogModel = new CatalogItemModel();
        $rules = [];
        $fulfillmentData = [];
        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                return redirect()->back()->withInput()->with('error', 'Data metode pemenuhan tidak valid.');
            }
            $cartKey = (string) ($item['cart_key'] ?? '');
            if ($cartKey === '' || !array_key_exists($cartKey, $cart) || isset($fulfillmentData[$cartKey])) {
                return redirect()->back()->withInput()->with('error', 'Item booking tidak cocok dengan keranjang.');
            }
            $product = $catalogModel->find((int) ($cart[$cartKey]['catalog_item_id'] ?? 0));
            if (!$product) {
                return redirect()->back()->withInput()->with('error', 'Item pada keranjang sudah tidak tersedia.');
            }

            $method = strtoupper(trim((string) ($item['fulfillment_method'] ?? '')));
            $isService = strtoupper((string) ($product['item_type'] ?? '')) === 'SERVICE';
            $allowedMethods = $isService ? 'ONSITE' : 'SELF_PICKUP,DELIVERY,ONSITE,SERVICE';
            $rules["items.{$index}.fulfillment_method"] = 'required|in_list[' . $allowedMethods . ']';
            if (in_array($method, ['DELIVERY', 'ONSITE', 'SERVICE'], true)) {
                $rules["items.{$index}.pickup_address"] = 'required|min_length[5]|max_length[500]';
            }

            $fulfillmentData[$cartKey] = [
                'cart_key' => $cartKey,
                'catalog_item_id' => (int) $product['id'],
                'fulfillment_method' => $method,
                'pickup_address' => trim((string) ($item['pickup_address'] ?? '')),
                'return_address' => trim((string) ($item['return_address'] ?? '')),
            ];
        }

        if (count($fulfillmentData) !== count($cart)) {
            return redirect()->back()->withInput()->with('error', 'Pilih metode pemenuhan untuk setiap item booking.');
        }

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        session()->set(self::CHECKOUT_KEY, array_merge(
            session()->get(self::CHECKOUT_KEY) ?? [],
            ['fulfillment_items' => $fulfillmentData]
        ));

        return redirect()->to('/checkout/review');
    }

    public function review()
    {
        $checkoutData = session()->get(self::CHECKOUT_KEY) ?? [];

        if (empty($checkoutData['fulfillment_items'])) {
            return redirect()->to('/checkout/fulfillment')->with('error', 'Lengkapi metode pemenuhan terlebih dahulu.');
        }

        helper('business');

        $cart = $this->getCart();
        $catalogModel = new CatalogItemModel();
        $availabilityModel = new \App\Models\AvailabilityModel();
        $items = [];
        $subtotal = 0;
        $depositTotal = 0;

        foreach ($cart as $key => $line) {
            $product = $catalogModel->find($line['catalog_item_id']);
            if (!$product) {
                continue;
            }

            // NORMALISASI LAGI (Berjaga-jaga jika produk diubah di tengah jalan)
            [$startAt, $endAt] = $this->normalizeDates($product, $line['start_at'], $line['end_at']);

            $branchId = !empty($line['branch_id']) ? (int) $line['branch_id'] : null;

            $price = $availabilityModel->estimatePrice(
                $product,
                $branchId,
                $startAt,
                $endAt,
                (int) $line['qty']
            );
            $lineTotal = $price['subtotal'];

            $subtotal += $lineTotal;
            $depositTotal += ($product['deposit_required'] ? $product['deposit_amount'] * $line['qty'] : 0);

            $itemFulfillment = $checkoutData['fulfillment_items'][$key] ?? [
                'fulfillment_method' => 'SELF_PICKUP',
                'pickup_address' => null,
                'return_address' => null,
            ];

            $items[] = [
                'key' => $key,
                'product' => $product,
                'qty' => $line['qty'],
                'start_at' => $startAt,
                'end_at' => $endAt,
                'line_total' => $lineTotal,
                'business_name' => business_name($product['business_id'] ?? null),
                'branch_name' => $line['branch_name'] ?? branch_name($branchId),
                'branch_address' => $line['branch_address'] ?? null,
                'fulfillment' => $itemFulfillment,
            ];
        }

        $grandTotal = $subtotal + $depositTotal;

        return view('pub/checkout_review', [
            'items' => $items,
            'subtotal' => $subtotal,
            'depositTotal' => $depositTotal,
            'grandTotal' => $grandTotal,
            'customer' => $checkoutData['customer'],
        ]);
    }

    public function proses()
    {
        $checkoutData = session()->get(self::CHECKOUT_KEY) ?? [];
        $cart = $this->getCart();

        if (empty($checkoutData['customer']) || empty($checkoutData['fulfillment_items']) || empty($cart)) {
            return redirect()->to('/cart')->with('error', 'Data booking tidak lengkap. Silakan ulangi.');
        }

        if (!$this->request->is('post')) {
            return redirect()->to('/checkout/review');
        }

        $wait = $this->cooldownRemaining((string) $checkoutData['customer']['phone']);
        if ($wait > 0) {
            return redirect()->to('/checkout/review')
                ->with('error', "Pembayaran sebelumnya gagal. Anda bisa booking lagi dalam {$wait} detik.");
        }

        $db = \Config\Database::connect();
        $availabilityModel = new \App\Models\AvailabilityModel();
        $db->transStart();

        try {
            $availabilityModel->lockItems(array_column($cart, 'catalog_item_id'));

            $customerModel = new CustomerModel();
            $catalogModel = new CatalogItemModel();
            $bookingModel = new BookingModel();
            $bookingItemModel = new BookingItemModel();
            $allocModel = new BookingResourceAllocationModel();

            $custData = $checkoutData['customer'];

            if (session()->get('customer_logged_in') && session()->get('customer_id')) {
                $customerId = (int) session()->get('customer_id');
            } else {
                $phone = $this->normalizePhone($custData['phone']);
                $existingCustomer = $customerModel->where('phone', $phone)->first();
                if ($existingCustomer) {
                    $customerId = (int) $existingCustomer['id'];
                } else {
                    $customerId = $customerModel->insert([
                        'name' => $custData['name'],
                        'phone' => $phone,
                        'email' => $custData['email'] ?? null,
                        'notes' => $custData['notes'] ?? null,
                    ]);
                }
            }

            $earliestStart = null;
            $latestEnd = null;
            $subtotal = 0;
            $depositTotal = 0;
            $cartLines = [];

            foreach ($cart as $key => $line) {
                $product = $catalogModel->find($line['catalog_item_id']);
                if (!$product) {
                    continue;
                }

                // NORMALISASI WAKTU (Final saat proses simpan)
                [$startAt, $endAt] = $this->normalizeDates($product, $line['start_at'], $line['end_at']);

                $availCheck = $availabilityModel->checkAvailability(
                    (int) $product['id'],
                    $line['branch_id'] ?? null,
                    $startAt,
                    $endAt,
                    (int) $line['qty']
                );

                if ($availCheck['status'] === 'unavailable'
                || ($availCheck['status'] === 'limited' && (int) $line['qty'] > $availCheck['available_units'])) {
                    throw new DatabaseException("Item '{$product['name']}': " . ($availCheck['message'] ?? 'sudah tidak tersedia pada jadwal yang dipilih.'));
                }

                $price = $availabilityModel->estimatePrice(
                    $product,
                    $line['branch_id'] ?? null,
                    $startAt,
                    $endAt,
                    (int) $line['qty']
                );

                $lineTotal = $price['subtotal'];
                $lineDeposit = $product['deposit_required'] ? $product['deposit_amount'] * $line['qty'] : 0;
                $subtotal += $lineTotal;
                $depositTotal += $lineDeposit;

                if ($earliestStart === null || $startAt < $earliestStart) {
                    $earliestStart = $startAt;
                }
                if ($latestEnd === null || $endAt > $latestEnd) {
                    $latestEnd = $endAt;
                }

                $cartLines[] = [
                    'product' => $product,
                    'line' => $line,
                    'line_total' => $lineTotal,
                    'price' => $price,
                    'key' => $key,
                    'start_at' => $startAt,
                    'end_at' => $endAt,
                ];
            }

            if (empty($cartLines)) {
                throw new DatabaseException('Tidak ada item valid pada keranjang.');
            }

            $grandTotal = $subtotal + $depositTotal;
            $invoiceNo = $this->generateInvoiceNo();

            $firstFulfillment = $checkoutData['fulfillment_items'][array_key_first($checkoutData['fulfillment_items'])] ?? null;

            $bookingId = $bookingModel->insert([
                'invoice_no' => $invoiceNo,
                'business_id' => (int) ($cartLines[0]['product']['business_id'] ?? 1),
                'customer_id' => $customerId,
                'booking_source' => 'WEB',
                'start_at' => $earliestStart,
                'end_at' => $latestEnd,
                'customer_name_snapshot' => $custData['name'],
                'customer_phone_snapshot' => $custData['phone'],
                'customer_email_snapshot' => $custData['email'] ?? null,
                'fulfillment_method' => $firstFulfillment['fulfillment_method'] ?? 'SELF_PICKUP',
                'pickup_address' => $firstFulfillment['pickup_address'] ?? null,
                'return_address' => $firstFulfillment['return_address'] ?? null,
                'status' => 'PENDING',
                'payment_status' => 'UNPAID',
                'subtotal' => $subtotal,
                'deposit_total' => $depositTotal,
                'grand_total' => $grandTotal,
                'paid_total' => 0,
                'balance_due' => $grandTotal,
                'customer_notes' => $custData['notes'] ?? null,
                'internal_notes' => 'Menyetujui Terms v' . ($custData['terms_agreed_version'] ?? '-')
                    . ' pada ' . ($custData['terms_agreed_at'] ?? '-')
                    . ' dari IP ' . ($custData['terms_agreed_ip'] ?? '-'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+' . self::PAYMENT_WINDOW_MINUTES . ' minutes')),
            ]);

            foreach ($cartLines as $cl) {
                $product = $cl['product'];
                $line = $cl['line'];
                $cartKey = $cl['key'];

                $itemFulfillment = $checkoutData['fulfillment_items'][$cartKey] ?? [
                    'fulfillment_method' => 'SELF_PICKUP',
                    'pickup_address' => null,
                    'return_address' => null,
                ];

                $bookingItemId = $bookingItemModel->insert([
                    'booking_id' => $bookingId,
                    'catalog_item_id' => $product['id'],
                    'item_name_snapshot' => $product['name'],
                    'item_type_snapshot' => $product['item_type'],
                    'start_at' => $cl['start_at'],
                    'end_at' => $cl['end_at'],
                    'quantity' => $line['qty'],
                    'duration_value' => $cl['price']['units'],
                    'duration_unit' => $product['pricing_unit'],
                    'unit_price' => $product['base_price'],
                    'subtotal' => $cl['line_total'],
                    'status' => 'RESERVED',
                    'fulfillment_method' => $itemFulfillment['fulfillment_method'],
                    'pickup_address' => $itemFulfillment['pickup_address'],
                    'return_address' => $itemFulfillment['return_address'],
                ]);

                $assignment = BookingFulfillmentAssignment::forItem(
                    (int) $bookingId,
                    (int) $bookingItemId,
                    [
                        'fulfillment_method' => $itemFulfillment['fulfillment_method'],
                        'start_at' => $cl['start_at'],
                        'end_at' => $cl['end_at'],
                        'pickup_address' => $itemFulfillment['pickup_address'],
                    ]
                );
                if ($assignment) {
                    $existingTask = $db->table('assignments')
                        ->where('booking_item_id', (int) $bookingItemId)
                        ->where('assignment_type', $assignment['assignment_type'])
                        ->countAllResults();
                    if ($existingTask === 0) {
                        $db->table('assignments')->insert($assignment);
                    }
                }

                $plan = $availabilityModel->allocateResources(
                    (int) $product['id'],
                    $line['branch_id'] ?? null,
                    $cl['start_at'],
                    $cl['end_at'],
                    (int) $line['qty']
                );

                if (empty($plan)) {
                    throw new DatabaseException("Stok '{$product['name']}' baru saja habis untuk jadwal yang dipilih. Silakan pilih tanggal lain.");
                }

                foreach ($plan as $p) {
                    $allocModel->insert([
                        'booking_item_id' => $bookingItemId,
                        'resource_id' => $p['resource_id'],
                        'allocated_qty' => $p['qty'],
                        'start_at' => $cl['start_at'],
                        'end_at' => $cl['end_at'],
                        'allocation_status' => 'RESERVED',
                    ]);
                }
            }

            $branchRows = $db->query(
                'SELECT DISTINCT r.branch_id
                   FROM booking_items bi
                   JOIN booking_resource_allocations a ON a.booking_item_id = bi.id
                   JOIN resources r ON r.id = a.resource_id
                  WHERE bi.booking_id = ? AND r.branch_id IS NOT NULL',
                [$bookingId]
            )->getResultArray();

            if (count($branchRows) === 1) {
                $db->table('bookings')->where('id', $bookingId)->update([
                    'branch_id' => (int) $branchRows[0]['branch_id'],
                ]);
            }

            $db->transComplete();

            if ($db->transStatus() === false) {
                throw new DatabaseException('Gagal menyimpan booking. Silakan coba lagi.');
            }

            if (!empty(session()->get(self::BUY_NOW_KEY))) {
                session()->remove(self::BUY_NOW_KEY);
            } else {
                session()->remove(self::CART_KEY);
            }
            session()->remove(self::CHECKOUT_KEY);

            session()->set('last_invoice', $invoiceNo);

            if (!empty($custData['phone'])) {
                try {
                    (new \App\Libraries\WhatsappNotifier())->sendAndLog(
                        (int) $bookingId,
                        (int) $customerId,
                        'BOOKING_CREATED',
                        (string) $custData['phone'],
                        "Halo {$custData['name']}, booking #{$invoiceNo} sebesar Rp " . number_format((float) $grandTotal, 0, ',', '.') . " berhasil dibuat. Silakan selesaikan pembayaran sebelum kedaluwarsa."
                    );
                } catch (\Throwable $notifyErr) {
                    log_message('warning', 'Gagal kirim WA BOOKING_CREATED: ' . $notifyErr->getMessage());
                }
            }

            return redirect()->to('/checkout/berhasil/' . $invoiceNo);

        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to('/checkout/review')->with('error', $e->getMessage());
        }
    }

    public function berhasil(string $invoiceNo)
    {
        (new \App\Models\AvailabilityModel())->expireStaleBookings();

        $bookingModel = new BookingModel();
        $customerId = (int) session()->get('customer_id');
if ($customerId <= 0) {
    return redirect()->to('/account/bookings')
        ->with('error', 'Silakan login untuk melihat halaman ini.');
}

$booking = $bookingModel
    ->where('invoice_no', $invoiceNo)
    ->where('customer_id', $customerId)
    ->first();

if (!$booking) {
    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
}

        if (!$booking) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $secondsLeft = null;
        $freezeLeft = 0;
        if ($booking['status'] === 'PENDING' && $booking['payment_status'] === 'UNPAID' && !empty($booking['expires_at'])) {
            $secondsLeft = max(0, strtotime($booking['expires_at']) - time());
        } elseif ($booking['status'] === 'EXPIRED' && !empty($booking['expires_at'])) {
            $freezeLeft = max(0, strtotime($booking['expires_at']) + self::COOLDOWN_SECONDS - time());
        }

        return view('pub/checkout_berhasil', [
            'booking' => $booking,
            'secondsLeft' => $secondsLeft,
            'freezeLeft' => $freezeLeft,
        ]);
    }

    private function generateInvoiceNo(): string
    {
        return 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function normalizePhone(string $phone): string
    {
        return (new \App\Libraries\OtpService())->normalizePhone($phone) ?? trim($phone);
    }

    private function cooldownRemaining(string $phone): int
    {
        (new \App\Models\AvailabilityModel())->expireStaleBookings();

        if (session()->get('customer_logged_in') && session()->get('customer_id')) {
            $customerId = (int) session()->get('customer_id');
        } else {
            $customer = (new CustomerModel())
                ->where('phone', $this->normalizePhone($phone))
                ->first();

            if (!$customer) {
                return 0;
            }
            $customerId = (int) $customer['id'];
        }

        $last = \Config\Database::connect()->table('bookings')
            ->select('expires_at')
            ->where('customer_id', $customerId)
            ->where('status', 'EXPIRED')
            ->where('expires_at IS NOT NULL')
            ->orderBy('expires_at', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$last) {
            return 0;
        }

        return max(0, strtotime($last['expires_at']) + self::COOLDOWN_SECONDS - time());
    }
}