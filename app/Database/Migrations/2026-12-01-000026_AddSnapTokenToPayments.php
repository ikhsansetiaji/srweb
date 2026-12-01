<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSnapTokenToPayments extends Migration
{
    public function up()
    {
        $this->forge->addColumn('payments', [
            'snap_token' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('payments', 'snap_token');
    }
}
