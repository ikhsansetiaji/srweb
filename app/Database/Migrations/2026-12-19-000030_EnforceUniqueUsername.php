<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menjamin username unik tanpa memperhatikan huruf besar/kecil.
 * - Menambah kolom username bila belum ada.
 * - Menormalkan username yang ada menjadi huruf kecil (bila tidak menimbulkan bentrok).
 * - PostgreSQL: membuat unique index pada LOWER(username).
 */
class EnforceUniqueUsername extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('username', 'users')) {
            $this->forge->addColumn('users', [
                'username' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            ]);
        }

        // Kosongkan username yang hanya berisi spasi
        $this->db->query("UPDATE users SET username = NULL WHERE username IS NOT NULL AND TRIM(username) = ''");

        $duplicates = $this->db->query(
            'SELECT LOWER(username) AS uname, COUNT(*) AS n FROM users
             WHERE username IS NOT NULL GROUP BY LOWER(username) HAVING COUNT(*) > 1'
        )->getResultArray();

        if ($duplicates) {
            $list = implode(', ', array_column($duplicates, 'uname'));
            log_message('error', 'EnforceUniqueUsername: username ganda ditemukan, perbaiki manual: ' . $list);
            throw new \RuntimeException('Terdapat username ganda (tidak peka huruf besar/kecil): ' . $list . '. Perbaiki data terlebih dahulu.');
        }

        $this->db->query('UPDATE users SET username = LOWER(TRIM(username)) WHERE username IS NOT NULL');

        if ($this->db->DBDriver === 'Postgre') {
            $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS users_username_lower_unique ON users (LOWER(username))');
        } else {
            $indexes = $this->db->getIndexData('users');
            $hasUnique = false;
            foreach ($indexes as $index) {
                if (in_array('username', (array) $index->fields, true) && in_array($index->type, ['UNIQUE', 'PRIMARY'], true)) {
                    $hasUnique = true;
                    break;
                }
            }
            if (!$hasUnique) {
                $this->db->query('CREATE UNIQUE INDEX users_username_unique ON users (username)');
            }
        }
    }

    public function down(): void
    {
        if ($this->db->DBDriver === 'Postgre') {
            $this->db->query('DROP INDEX IF EXISTS users_username_lower_unique');
        }
    }
}
