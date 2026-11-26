<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnsureUserRememberTokens extends Migration
{
    private const TABLE = 'user_remember_tokens';

    public function up(): void
    {
        if (!$this->db->tableExists(self::TABLE)) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'expires_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('user_id');
            $this->forge->addKey('token_hash', false, true);
            $this->forge->addKey('expires_at');
            $this->forge->createTable(self::TABLE);

            return;
        }

        $fields = $this->db->getFieldNames(self::TABLE);
        $missingFields = [];

        if (!in_array('token_hash', $fields, true)) {
            $missingFields['token_hash'] = ['type' => 'CHAR', 'constraint' => 64, 'null' => true];
        }
        if (!in_array('expires_at', $fields, true)) {
            $missingFields['expires_at'] = ['type' => 'DATETIME', 'null' => true];
        }
        if ($missingFields !== []) {
            $this->forge->addColumn(self::TABLE, $missingFields);
        }

        $hasTokenHashIndex = false;
        foreach ($this->db->getIndexData(self::TABLE) as $index) {
            if (in_array('token_hash', $index->fields, true)) {
                $hasTokenHashIndex = true;
                break;
            }
        }

        if (!$hasTokenHashIndex) {
            $this->forge->addKey('token_hash', false, false, 'idx_user_remember_tokens_hash');
            $this->forge->processIndexes(self::TABLE);
        }
    }

    public function down(): void
    {
        // This table may predate this migration and contain active sessions.
    }
}
