<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class SeedBackofficeRolesAndPermissions extends Migration
{
    private const PERMISSIONS = [
        ['product', 'view', 'Melihat daftar produk'],
        ['product', 'manage', 'Mengelola produk'],
        ['category', 'manage', 'Mengelola kategori produk'],
        ['jenis', 'manage', 'Mengelola jenis produk'],
        ['booking', 'view', 'Melihat booking'],
        ['booking', 'create', 'Membuat booking'],
        ['booking', 'update', 'Mengubah booking'],
        ['booking', 'cancel', 'Membatalkan booking'],
        ['booking', 'approve', 'Menyetujui booking'],
        ['booking', 'manage', 'Mengelola booking'],
        ['booking', 'override_price', 'Mengubah harga booking secara manual'],
        ['payment', 'view', 'Melihat pembayaran'],
        ['payment', 'manage', 'Mencatat pembayaran masuk'],
        ['payment', 'verify', 'Memverifikasi pembayaran'],
        ['payment', 'refund', 'Membuat refund'],
        ['deposit', 'view', 'Melihat deposit'],
        ['deposit', 'manage', 'Mengelola pengembalian dan potongan deposit'],
        ['charge', 'view', 'Melihat biaya tambahan'],
        ['charge', 'manage', 'Mengelola biaya tambahan'],
        ['operations', 'view', 'Melihat data operasional'],
        ['operations', 'manage', 'Mengelola assignment, serah terima, dan kerusakan'],
        ['delivery', 'view', 'Melihat tugas antar/jemput yang ditugaskan'],
        ['delivery', 'update', 'Memperbarui status tugas antar/jemput'],
        ['resource', 'view', 'Melihat resource'],
        ['resource', 'manage', 'Mengelola resource'],
        ['availability', 'manage', 'Mengelola aturan ketersediaan'],
        ['blackout', 'manage', 'Mengelola jadwal blackout'],
        ['pricing', 'manage', 'Mengelola aturan harga'],
        ['customer', 'view', 'Melihat data customer'],
        ['customer', 'view_phone', 'Melihat nomor telepon customer'],
        ['customer', 'manage', 'Mengelola data customer'],
        ['customer', 'verify', 'Memverifikasi dokumen identitas customer'],
        ['customer', 'resolve', 'Menyelesaikan duplikasi akun customer'],
        ['document', 'view', 'Melihat dokumen transaksi'],
        ['document', 'manage', 'Mengelola dokumen transaksi'],
        ['notification', 'view', 'Melihat log notifikasi'],
        ['notification', 'retry', 'Mengirim ulang notifikasi yang gagal'],
        ['report', 'view', 'Melihat laporan operasional'],
        ['report', 'finance', 'Melihat laporan keuangan'],
        ['report', 'export', 'Mengekspor laporan'],
        ['dashboard', 'finance', 'Melihat KPI keuangan'],
        ['organization', 'manage', 'Mengelola cabang', 'branch.manage'],
        ['user', 'manage', 'Mengelola akun internal'],
        ['staff', 'manage', 'Mengelola akun staff'],
        ['security', 'role', 'Mengelola role', 'role.manage'],
        ['security', 'matrix', 'Mengelola matriks permission', 'permission.manage'],
        ['settings', 'business', 'Mengelola profil usaha', 'setting.business'],
        ['settings', 'system', 'Mengelola pengaturan sistem', 'setting.system'],
        ['audit', 'view', 'Melihat activity log'],
        ['audit', 'export', 'Mengekspor activity log'],
    ];

    private const ROLE_DEFINITIONS = [
        'owner' => ['Owner', 'Pemilik dengan akses penuh ke seluruh backoffice.'],
        'admin' => ['Administrator', 'Administrator dengan akses operasional dan keuangan; pengaturan kritis dibatasi.'],
        'staff-booking' => ['Staff Booking / CS', 'Menangani booking, customer, dan melihat pembayaran.'],
        'staff-operations' => ['Staff Operasional', 'Menangani resource, assignment, serah terima, dan kerusakan.'],
        'staff-finance' => ['Staff Finance', 'Menangani pembayaran, deposit, biaya, dan laporan keuangan.'],
    ];

    private const DEFAULT_GRANTS = [
        'staff-booking' => [
            'booking.view', 'booking.create', 'booking.update',
            'customer.view', 'customer.view_phone', 'payment.view', 'document.view',
        ],
        'staff-operations' => [
            'booking.view', 'operations.view', 'operations.manage',
            'resource.view', 'resource.manage',
        ],
        'staff-finance' => [
            'payment.view', 'payment.manage', 'payment.verify', 'payment.refund',
            'deposit.view', 'deposit.manage', 'charge.view', 'charge.manage',
            'report.finance',
        ],
    ];

    public function up(): void
    {
        foreach (['roles', 'permissions', 'role_permissions'] as $table) {
            if (!$this->db->tableExists($table)) {
                throw new RuntimeException("Tabel {$table} harus tersedia sebelum role dan permission diinisialisasi.");
            }
        }

        $permissionIds = [];
        foreach (self::PERMISSIONS as $permission) {
            [$module, $action, $description] = $permission;
            $code = $permission[3] ?? ($module . '.' . $action);
            $row = $this->db->table('permissions')->where('code', $code)->get()->getRowArray();

            if ($row) {
                $permissionId = (int) $row['id'];
                $this->db->table('permissions')->where('id', $permissionId)->update([
                    'module' => $module,
                    'action' => $action,
                    'description' => $description,
                ]);
            } else {
                $this->db->table('permissions')->insert([
                    'module' => $module,
                    'action' => $action,
                    'code' => $code,
                    'description' => $description,
                ]);
                $permissionId = (int) $this->db->insertID();
            }

            $permissionIds[$code] = $permissionId;
        }

        $roleIds = [];
        foreach (self::ROLE_DEFINITIONS as $slug => [$name, $description]) {
            $role = $this->db->table('roles')->where('slug', $slug)->get()->getRowArray();

            if ($role) {
                $roleId = (int) $role['id'];
                $this->db->table('roles')->where('id', $roleId)->update([
                    'name' => $name,
                    'description' => $description,
                    'is_system' => 1,
                ]);
            } else {
                $this->db->table('roles')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'is_system' => 1,
                ]);
                $roleId = (int) $this->db->insertID();
            }

            $roleIds[$slug] = $roleId;
        }

        $allCodes = array_keys($permissionIds);
        $criticalAdminDenials = ['role.manage', 'permission.manage', 'setting.system', 'audit.export'];
        $this->replaceGrants($roleIds['owner'], $allCodes, $permissionIds);
        $this->addMissingGrants(
            $roleIds['admin'],
            array_values(array_diff($allCodes, $criticalAdminDenials)),
            $permissionIds
        );

        foreach (self::DEFAULT_GRANTS as $slug => $codes) {
            $this->replaceGrants($roleIds[$slug], $codes, $permissionIds);
        }
    }

    public function down(): void
    {
        // Keep role assignments and permission history when rolling back application code.
    }

    private function replaceGrants(int $roleId, array $codes, array $permissionIds): void
    {
        $this->db->table('role_permissions')->where('role_id', $roleId)->delete();
        $this->addMissingGrants($roleId, $codes, $permissionIds);
    }

    private function addMissingGrants(int $roleId, array $codes, array $permissionIds): void
    {
        foreach ($codes as $code) {
            $permissionId = $permissionIds[$code] ?? null;
            if ($permissionId === null) {
                continue;
            }

            $mapping = $this->db->table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->get()->getRowArray();

            if ($mapping) {
                if ((int) $mapping['allowed'] !== 1) {
                    $this->db->table('role_permissions')
                        ->where('role_id', $roleId)
                        ->where('permission_id', $permissionId)
                        ->update(['allowed' => 1]);
                }
                continue;
            }

            $this->db->table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'allowed' => 1,
            ]);
        }
    }
}
