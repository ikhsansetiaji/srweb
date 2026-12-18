<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreateUserRoleEnum extends Migration
{
    public function up()
    {
        $this->db->query(
            "DO \$\$ BEGIN
                CREATE TYPE user_role AS ENUM ('user', 'admin', 'superadmin');
            EXCEPTION
                WHEN duplicate_object THEN NULL;
            END \$\$"
        );
    }
    public function down()
    {
        $this->db->query("DROP TYPE IF EXISTS user_role");
    }
}
