<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateFcmPushTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'auto_increment' => true,
            ],
            'installation_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => false,
            ],
            'user_id' => [
                'type' => 'INT',
                'null' => true,
            ],
            'token' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => false,
            ],
            'is_active' => [
                'type'    => 'BOOLEAN',
                'default' => true,
                'null'    => false,
            ],
            'last_updated_at' => [
                'type'    => 'TIMESTAMP',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
                'null'    => false,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addUniqueKey('installation_id');
        $this->forge->addUniqueKey('token');
        $this->forge->createTable('fcm_device_tokens');

        $this->forge->addField([
            'song_request_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'device_token_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'created_at' => [
                'type'    => 'TIMESTAMP',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
                'null'    => false,
            ],
        ]);
        $this->forge->addPrimaryKey(['song_request_id', 'device_token_id']);
        $this->forge->addKey('device_token_id');
        $this->forge->addForeignKey('song_request_id', 'song_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('device_token_id', 'fcm_device_tokens', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('song_request_fcm_tokens');

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'idempotency_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
                'null'       => false,
            ],
            'song_request_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'device_token_id' => [
                'type' => 'INT',
                'null' => false,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
            'body' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => false,
            ],
            'data_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
                'null'       => false,
            ],
            'attempt_count' => [
                'type'    => 'SMALLINT',
                'default' => 0,
                'null'    => false,
            ],
            'next_attempt_at' => [
                'type'    => 'TIMESTAMP',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
                'null'    => false,
            ],
            'locked_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'created_at' => [
                'type'    => 'TIMESTAMP',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
                'null'    => false,
            ],
            'sent_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'error_summary' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('idempotency_key');
        $this->forge->addForeignKey('song_request_id', 'song_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('device_token_id', 'fcm_device_tokens', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('fcm_notification_outbox');
        $this->db->query('CREATE INDEX idx_fcm_outbox_pending ON fcm_notification_outbox(status, next_attempt_at)');
    }

    public function down(): void
    {
        $this->forge->dropTable('fcm_notification_outbox', true);
        $this->forge->dropTable('song_request_fcm_tokens', true);
        $this->forge->dropTable('fcm_device_tokens', true);
    }
}
