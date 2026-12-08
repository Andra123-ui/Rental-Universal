<?php

use App\Models\CustomerDocumentModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class CustomerDocumentVerificationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect('tests', false);
        $this->testDb->initialize();
        $this->testDb->query('CREATE TABLE db_customers (id INTEGER PRIMARY KEY, name TEXT, phone TEXT, profile_photo TEXT)');
        $this->testDb->query('CREATE TABLE db_customer_documents (
            id INTEGER PRIMARY KEY,
            customer_id INTEGER NOT NULL,
            document_type TEXT,
            document_number TEXT,
            file_path TEXT,
            expires_at TEXT,
            verification_status TEXT,
            reject_reason TEXT,
            created_at TEXT,
            updated_at TEXT,
            notes TEXT
        )');
        $this->testDb->query('CREATE TABLE db_bookings (id INTEGER PRIMARY KEY, customer_id INTEGER, branch_id INTEGER)');

        $this->testDb->table('customers')->insert([
            'id' => 7,
            'name' => 'Customer Test',
            'phone' => '08123456789',
            'profile_photo' => null,
        ]);
        $this->testDb->table('customer_documents')->insertBatch([
            [
                'id' => 101,
                'customer_id' => 7,
                'document_type' => 'KTP',
                'document_number' => '1111222233334444',
                'file_path' => 'customer_documents/7/ktp.jpg',
                'verification_status' => 'PENDING',
                'created_at' => '2026-01-01 10:00:00',
                'updated_at' => '2026-01-01 10:00:00',
            ],
            [
                'id' => 102,
                'customer_id' => 7,
                'document_type' => 'SIM',
                'document_number' => 'SIM-998877',
                'file_path' => 'customer_documents/7/sim.jpg',
                'verification_status' => 'PENDING',
                'created_at' => '2026-01-02 10:00:00',
                'updated_at' => '2026-01-02 10:00:00',
            ],
        ]);
        $this->testDb->table('bookings')->insert([
            'id' => 201,
            'customer_id' => 7,
            'branch_id' => 4,
        ]);
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testFindForVerificationReturnsTheSelectedDocumentForCustomersWithMultipleDocuments(): void
    {
        $document = (new CustomerDocumentModel($this->testDb))->findForVerification(101);

        $this->assertSame(101, (int) $document['doc_id']);
        $this->assertSame('KTP', $document['id_type']);
        $this->assertSame('1111222233334444', $document['id_number']);
        $this->assertSame(7, (int) $document['customer_id']);
    }

    public function testFindForVerificationPreservesBranchVisibility(): void
    {
        $model = new CustomerDocumentModel($this->testDb);

        $this->assertNotNull($model->findForVerification(101, 4));
        $this->assertNull($model->findForVerification(101, 5));
    }

    public function testVerificationQueueLinksToDocumentIdRatherThanCustomerId(): void
    {
        helper('idhash');
        $documentId = id_encode(101);
        $customerId = id_encode(7);

        $html = view('backoffice/customer_verification/index', [
            'title' => 'Verifikasi Identitas',
            'nav' => 'verifikasi',
            'rows' => [[
                'doc_id' => 101,
                'customer_id' => 7,
                'name' => 'Customer Test',
                'phone' => '08123456789',
                'id_type' => 'KTP',
                'id_number' => '1111222233334444',
                'id_expires_at' => null,
                'updated_at' => '2026-01-01 10:00:00',
            ]],
            'status' => 'PENDING',
            'counts' => ['PENDING' => 1],
        ]);

        $this->assertStringContainsString('backoffice/verifikasi-identitas/' . $documentId, $html);
        $this->assertStringContainsString('backoffice/customers/' . $customerId, $html);
        $this->assertStringNotContainsString('backoffice/verifikasi-identitas/' . $customerId, $html);
    }
}
