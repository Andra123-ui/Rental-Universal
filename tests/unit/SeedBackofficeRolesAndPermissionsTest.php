<?php

use App\Database\Migrations\SeedBackofficeRolesAndPermissions;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

require_once APPPATH . 'Database/Migrations/2026-12-07-000002_SeedBackofficeRolesAndPermissions.php';

/**
 * @internal
 */
final class SeedBackofficeRolesAndPermissionsTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect('tests', false);
        $this->testDb->initialize();
        $this->testDb->query('DROP TABLE IF EXISTS db_role_permissions');
        $this->testDb->query('DROP TABLE IF EXISTS db_permissions');
        $this->testDb->query('DROP TABLE IF EXISTS db_roles');
        $this->testDb->query('CREATE TABLE db_roles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            description TEXT,
            is_system INTEGER NOT NULL DEFAULT 0,
            created_at TEXT,
            updated_at TEXT
        )');
        $this->testDb->query('CREATE TABLE db_permissions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module TEXT NOT NULL,
            action TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            description TEXT
        )');
        $this->testDb->query('CREATE TABLE db_role_permissions (
            role_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL,
            allowed INTEGER NOT NULL DEFAULT 1,
            PRIMARY KEY (role_id, permission_id)
        )');

        $this->testDb->table('roles')->insertBatch([
            ['name' => 'Owner', 'slug' => 'owner', 'is_system' => 1],
            ['name' => 'Administrator', 'slug' => 'admin', 'is_system' => 1],
            ['name' => 'Staff Internal', 'slug' => 'staff-internal', 'is_system' => 1],
            ['name' => 'Staff External', 'slug' => 'staff-external', 'is_system' => 1],
        ]);
        $this->testDb->table('permissions')->insert([
            'module' => 'product',
            'action' => 'manage',
            'code' => 'product.manage',
            'description' => 'Existing permission',
        ]);
        $staffRoleId = (int) $this->testDb->table('roles')->where('slug', 'staff-internal')->get()->getRow('id');
        $productPermissionId = (int) $this->testDb->table('permissions')->where('code', 'product.manage')->get()->getRow('id');
        $this->testDb->table('role_permissions')->insert([
            'role_id' => $staffRoleId,
            'permission_id' => $productPermissionId,
            'allowed' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        $this->testDb->query('DROP TABLE IF EXISTS db_role_permissions');
        $this->testDb->query('DROP TABLE IF EXISTS db_permissions');
        $this->testDb->query('DROP TABLE IF EXISTS db_roles');
        $this->testDb->close();
        parent::tearDown();
    }

    public function testMigrationSeedsPdfRolesAndLeastPrivilegeGrants(): void
    {
        $legacyStaffRoleId = $this->roleId('staff-internal');
        $migration = new SeedBackofficeRolesAndPermissions(Database::forge($this->testDb));
        $migration->up();

        foreach ($this->requiredPermissionCodes() as $code) {
            $this->assertGreaterThan(
                0,
                $this->testDb->table('permissions')->where('code', $code)->countAllResults(),
                'Missing permission definition: ' . $code
            );
        }

        $this->assertSame(
            'Staff Booking / CS',
            $this->testDb->table('roles')->where('slug', 'staff-booking')->get()->getRow('name')
        );
        $this->assertSame($legacyStaffRoleId, $this->roleId('staff-internal'));
        $this->assertNotSame($legacyStaffRoleId, $this->roleId('staff-booking'));
        $this->assertSame(
            'Staff Internal',
            $this->testDb->table('roles')->where('slug', 'staff-internal')->get()->getRow('name')
        );
        $this->assertTrue($this->hasGrant('staff-internal', 'product.manage'));
        $this->assertFalse($this->hasGrant('staff-internal', 'booking.create'));
        $this->assertSame(
            1,
            $this->testDb->table('roles')->where('slug', 'staff-external')->countAllResults()
        );

        $this->assertTrue($this->hasGrant('staff-booking', 'booking.view'));
        $this->assertTrue($this->hasGrant('staff-booking', 'payment.view'));
        $this->assertFalse($this->hasGrant('staff-booking', 'product.manage'));
        $this->assertFalse($this->hasGrant('staff-booking', 'payment.refund'));

        $this->assertTrue($this->hasGrant('staff-operations', 'operations.manage'));
        $this->assertTrue($this->hasGrant('staff-operations', 'resource.manage'));
        $this->assertFalse($this->hasGrant('staff-operations', 'payment.view'));
        $this->assertFalse($this->hasGrant('staff-operations', 'report.finance'));

        $this->assertTrue($this->hasGrant('staff-finance', 'payment.verify'));
        $this->assertTrue($this->hasGrant('staff-finance', 'deposit.manage'));
        $this->assertTrue($this->hasGrant('staff-finance', 'report.finance'));
        $this->assertFalse($this->hasGrant('staff-finance', 'booking.view'));
        $this->assertFalse($this->hasGrant('staff-finance', 'report.export'));
        $this->assertFalse($this->hasGrant('staff-finance', 'product.manage'));

        $this->assertFalse($this->hasGrant('admin', 'setting.system'));
        $this->assertFalse($this->hasGrant('admin', 'permission.manage'));
        $this->assertTrue($this->hasGrant('admin', 'setting.business'));
        $this->assertSame(
            $this->testDb->table('permissions')->countAllResults(),
            $this->testDb->table('role_permissions')->where('role_id', $this->roleId('owner'))->countAllResults()
        );

        $permissionCount = $this->testDb->table('permissions')->countAllResults();
        $migration->up();
        $this->assertSame($permissionCount, $this->testDb->table('permissions')->countAllResults());
    }

    private function hasGrant(string $roleSlug, string $code): bool
    {
        return $this->testDb->table('role_permissions rp')
            ->join('roles r', 'r.id = rp.role_id')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->where('r.slug', $roleSlug)
            ->where('p.code', $code)
            ->where('rp.allowed', 1)
            ->countAllResults() > 0;
    }

    private function roleId(string $slug): int
    {
        return (int) $this->testDb->table('roles')->where('slug', $slug)->get()->getRow('id');
    }

    private function requiredPermissionCodes(): array
    {
        $codes = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH));

        foreach ($files as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents === false) {
                continue;
            }

            preg_match_all('/admin_can\\([\\\'"]([^\\\'"]+)[\\\'"]\\)/', $contents, $matches);
            $codes = array_merge($codes, $matches[1]);
        }

        $routes = file_get_contents(APPPATH . 'Config/Routes.php');
        if ($routes !== false) {
            preg_match_all('/backofficeAuth:([^\\\'"]+)/', $routes, $filters);
            foreach ($filters[1] as $filter) {
                $codes = array_merge($codes, array_map('trim', explode(',', $filter)));
            }
        }

        return array_values(array_unique(array_filter($codes)));
    }
}
