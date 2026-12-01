<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds an optional contact number to user accounts. The column is nullable
 * and additive only, so existing staff records are untouched.
 */
class AddContactNumberToUsers extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->fieldExists('contact_number', 'users')) {
            $this->forge->addColumn('users', [
                'contact_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->fieldExists('contact_number', 'users')) {
            $this->forge->dropColumn('users', 'contact_number');
        }
    }
}
