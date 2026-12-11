<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class AddAggregateClearSameSongToCafes extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cafes', [
            'aggregate_clear_same_song' => [
                'type' => 'BOOLEAN',
                'default' => false,
                'null' => false,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('cafes', 'aggregate_clear_same_song');
    }
}
