<?php

use App\Database\Migrations\AddGatewayAmountToPayments;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

require_once APPPATH . 'Database/Migrations/2026-12-07-000001_AddGatewayAmountToPayments.php';

/**
 * @internal
 */
final class GatewayAmountMigrationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect('tests', false);
        $this->testDb->initialize();
        $this->testDb->query('CREATE TABLE db_payments (id INTEGER PRIMARY KEY, amount DECIMAL(15,2))');
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testMigrationAddsGatewayGrossAmountColumn(): void
    {
        $migration = new AddGatewayAmountToPayments(Database::forge($this->testDb));
        $migration->up();

        $this->testDb->resetDataCache();
        $this->assertContains('gateway_amount', $this->testDb->getFieldNames('payments'));
    }
}
