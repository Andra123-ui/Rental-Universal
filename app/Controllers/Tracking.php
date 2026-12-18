<?php

namespace App\Controllers;

use App\Models\AvailabilityModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Tracking extends BaseController
{
    public function index(string $invoiceNo)
    {
        // Expire booking yang sudah melewati batas pembayaran
        (new AvailabilityModel())->expireStaleBookings();

        // Harus login sebagai customer
        $customerId = (int) session()->get('customer_id');
        if ($customerId <= 0) {
            return redirect()->to('/account/bookings')
                ->with('error', 'Silakan login untuk melihat detail booking.');
        }

        $bookingModel = new BookingModel();

        // Hanya booking milik customer yang sedang login.
        // Booking orang lain dijawab 404 (sama seperti invoice yang tidak ada),
        // sehingga nomor invoice tidak bisa ditebak/dienumerasi.
        $booking = $bookingModel
            ->where('invoice_no', $invoiceNo)
            ->where('customer_id', $customerId)
            ->first();

        if (!$booking) {
            throw PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        $items = (new BookingItemModel())
            ->where('booking_id', $booking['id'])
            ->findAll();

        return view('pub/track', [
            'booking'     => $booking,
            'items'       => $items,
            'pageTitle'   => 'Detail Booking',
            'activeNav'   => 'bookings',
            'breadcrumbs' => [
                'Riwayat Booking'      => 'account/bookings',
                $booking['invoice_no'] => null,
            ],
        ]);
    }
}