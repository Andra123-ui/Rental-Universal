<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFulfillmentToBookingItems extends Migration
{
    public function up()
    {
        $columns = [];
        if (!$this->db->fieldExists('fulfillment_method', 'booking_items')) {
            $columns['fulfillment_method'] = [
                'type' => 'VARCHAR',
                'constraint' => 32,
                'default' => 'SELF_PICKUP',
                'null' => false,
            ];
        }
        if (!$this->db->fieldExists('pickup_address', 'booking_items')) {
            $columns['pickup_address'] = [
                'type' => 'VARCHAR',
                'constraint' => 500,
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('return_address', 'booking_items')) {
            $columns['return_address'] = [
                'type' => 'VARCHAR',
                'constraint' => 500,
                'null' => true,
            ];
        }
        if ($columns) {
            $this->forge->addColumn('booking_items', $columns);
        }

        $this->db->query("
            UPDATE booking_items bi
            INNER JOIN bookings b ON b.id = bi.booking_id
               SET bi.fulfillment_method = COALESCE(NULLIF(b.fulfillment_method, ''), 'SELF_PICKUP'),
                   bi.pickup_address = b.pickup_address,
                   bi.return_address = b.return_address
        ");
    }

    public function down()
    {
        foreach (['return_address', 'pickup_address', 'fulfillment_method'] as $column) {
            if ($this->db->fieldExists($column, 'booking_items')) {
                $this->forge->dropColumn('booking_items', $column);
            }
        }
    }
}
