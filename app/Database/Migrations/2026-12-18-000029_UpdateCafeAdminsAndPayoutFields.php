<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class UpdateCafeAdminsAndPayoutFields extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('cafe_admins')) {
            $this->forge->addField([
                'cafe_id' => [
                    'type' => 'INT',
                    'null' => false,
                ],
                'user_id' => [
                    'type' => 'INT',
                    'null' => false,
                ],
                'created_at' => [
                    'type' => 'TIMESTAMP',
                    'default' => new RawSql('CURRENT_TIMESTAMP'),
                    'null' => false,
                ],
            ]);
            $this->forge->addPrimaryKey(['cafe_id', 'user_id']);
            $this->forge->addUniqueKey('user_id');
            $this->forge->addForeignKey('cafe_id', 'cafes', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('cafe_admins');
        }

        foreach ([
            'bank_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'account_number' => ['type' => 'VARCHAR', 'constraint' => 50],
            'ewallet_number' => ['type' => 'VARCHAR', 'constraint' => 20],
        ] as $field => $definition) {
            if (!$this->db->fieldExists($field, 'cafes')) {
                $this->forge->addColumn('cafes', [
                    $field => $definition + ['null' => true],
                ]);
            }
        }

        $this->db->query(
            'INSERT INTO cafe_admins (cafe_id, user_id)
             SELECT c.id, c.admin_id
             FROM cafes c
             WHERE NOT EXISTS (
                 SELECT 1 FROM cafe_admins ca
                 WHERE ca.cafe_id = c.id AND ca.user_id = c.admin_id
             )'
        );
        $this->db->query(
            "UPDATE users
             SET role = 'admin', is_active = TRUE, is_verified = TRUE
             WHERE id IN (SELECT admin_id FROM cafes)"
        );

        foreach (['payment_qris', 'payment_gate_token'] as $field) {
            if ($this->db->fieldExists($field, 'cafes')) {
                $this->forge->dropColumn('cafes', $field);
            }
        }
    }

    public function down(): void
    {
        foreach (['payment_qris', 'payment_gate_token'] as $field) {
            if (!$this->db->fieldExists($field, 'cafes')) {
                $this->forge->addColumn('cafes', [
                    $field => ['type' => 'TEXT', 'null' => true],
                ]);
            }
        }

        foreach (['bank_name', 'account_number', 'ewallet_number'] as $field) {
            if ($this->db->fieldExists($field, 'cafes')) {
                $this->forge->dropColumn('cafes', $field);
            }
        }

        if ($this->db->tableExists('cafe_admins')) {
            $this->forge->dropTable('cafe_admins');
        }
    }
}
