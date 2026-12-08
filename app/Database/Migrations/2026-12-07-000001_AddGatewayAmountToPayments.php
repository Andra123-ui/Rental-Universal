<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGatewayAmountToPayments extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('payments')) {
            return;
        }

        if (!in_array('gateway_amount', $this->db->getFieldNames('payments'), true)) {
            $this->forge->addColumn('payments', [
                'gateway_amount' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down(): void
    {
        // Keep gateway reconciliation data when rolling back application code.
    }
}
