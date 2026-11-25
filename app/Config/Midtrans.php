<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use RuntimeException;

class Midtrans extends BaseConfig
{
    /**
     * Midtrans Server Key dari .env
     */
    public string $serverKey = '';

    /**
     * Midtrans Client Key dari .env
     */
    public string $clientKey = '';

    /**
     * Environment Production / Sandbox
     */
    public bool $isProduction = false;

    /**
     * Parameter sanitasi transaksi
     */
    public bool $isSanitized = true;

    /**
     * 3D Secure untuk transaksi kartu kredit
     */
    public bool $is3ds = true;

    /**
     * Durasi kedaluwarsa transaksi Snap
     */
    public int $expiryDuration = 30;

    /**
     * Satuan kedaluwarsa
     */
    public string $expiryUnit = 'minute';

    public function __construct()
    {
        parent::__construct();

        // Mengambil kredensial dari file .env secara aman tanpa hardcoded fallback
        $this->serverKey = (string) env('MIDTRANS_SERVER_KEY', '');
        $this->clientKey = (string) env('MIDTRANS_CLIENT_KEY', '');

        // Mengambil konfigurasi environment
        $this->isProduction = filter_var(
            env('MIDTRANS_IS_PRODUCTION', false),
            FILTER_VALIDATE_BOOLEAN
        );

        $this->isSanitized = filter_var(
            env('MIDTRANS_IS_SANITIZED', true),
            FILTER_VALIDATE_BOOLEAN
        );

        $this->is3ds = filter_var(
            env('MIDTRANS_IS_3DS', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * Inisialisasi Midtrans SDK
     */
    public function initSdk(): void
    {
        if (empty($this->serverKey) || empty($this->clientKey)) {
            throw new RuntimeException(
                'Konfigurasi Midtrans Server Key atau Client Key belum tersedia di .env.'
            );
        }

        if (!class_exists(\Midtrans\Config::class)) {
            throw new RuntimeException(
                'Midtrans PHP SDK belum tersedia.'
            );
        }

        \Midtrans\Config::$serverKey = $this->serverKey;
        \Midtrans\Config::$clientKey = $this->clientKey;
        \Midtrans\Config::$isProduction = $this->isProduction;
        \Midtrans\Config::$isSanitized = $this->isSanitized;
        \Midtrans\Config::$is3ds = $this->is3ds;
    }

    /**
     * URL Midtrans Snap JS sesuai environment
     */
    public function getSnapJsUrl(): string
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }
}
