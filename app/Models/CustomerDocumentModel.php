<?php

namespace App\Models;

use CodeIgniter\Model;

class CustomerDocumentModel extends Model
{
    protected $table            = 'customer_documents';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'customer_id',
        'document_type',
        'document_number',
        'file_path',
        'expires_at',
        'is_verified',
        'verification_status',
        'verified_at',
        'verified_by',
        'reject_reason',
        'notes',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Ambil semua dokumen milik customer.
     */
    public function getByCustomer(int $customerId): array
    {
        return $this
            ->where('customer_id', $customerId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    /**
     * Ambil dokumen terbaru milik customer.
     */
    public function getLatestByCustomer(int $customerId): ?array
    {
        return $this
            ->where('customer_id', $customerId)
            ->orderBy('created_at', 'DESC')
            ->first();
    }

    /**
     * Ambil dokumen berdasarkan ID dan customer.
     */
    public function findCustomerDocument(
        int $documentId,
        int $customerId
    ): ?array {
        return $this
            ->where('id', $documentId)
            ->where('customer_id', $customerId)
            ->first();
    }

    /**
     * Ambil satu dokumen untuk tinjauan backoffice berdasarkan ID dokumen.
     */
    public function findForVerification(int $documentId, ?int $branchId = null): ?array
    {
        $query = $this->db->table('customer_documents d')
            ->select('d.id AS doc_id, d.document_type AS id_type, d.document_number AS id_number, d.file_path AS id_file_path, d.expires_at AS id_expires_at, d.verification_status AS id_verification_status, d.reject_reason AS id_reject_reason, d.created_at AS doc_created_at, d.updated_at AS doc_updated_at, d.notes AS doc_notes, c.id AS customer_id, c.name, c.phone, c.profile_photo')
            ->join('customers c', 'c.id = d.customer_id')
            ->where('d.id', $documentId);

        if ($branchId !== null) {
            $bookingsTable = $this->db->prefixTable('bookings');
            $query->where(
                "EXISTS (SELECT 1 FROM {$bookingsTable} bx WHERE bx.customer_id = d.customer_id AND bx.branch_id = {$branchId})",
                null,
                false
            );
        }

        return $query->get(1)->getRowArray();
    }
}
