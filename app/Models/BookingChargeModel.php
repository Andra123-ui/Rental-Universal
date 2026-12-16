<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingChargeModel extends Model
{
    protected $table            = 'booking_charges';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'booking_id',
        'booking_item_id',
        'charge_type',
        'description',
        'quantity',
        'unit_price',
        'amount',
        'status',
        'created_by_user_id',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getByBookingId(int $bookingId): array
    {
        return $this->db->table($this->table . ' c')
            ->select('c.*, i.item_name_snapshot AS booking_item_name')
            ->join('booking_items i', 'i.id = c.booking_item_id', 'left')
            ->where('c.booking_id', $bookingId)
            ->orderBy('c.created_at', 'ASC')
            ->get()->getResultArray();
    }
}

