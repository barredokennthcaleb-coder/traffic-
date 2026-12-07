<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Optional name suffix (Jr., Sr., II, III, ...) on staff accounts.
 *
 * Kept separate from the last name so the name can be displayed with the
 * suffix in the right order, and so the suffix never has to be parsed back
 * out of a stored surname. Nullable and additive: existing accounts keep
 * working untouched.
 */
class AddNameSuffixToUsers extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->fieldExists('name_suffix', 'users')) {
            $this->forge->addColumn('users', [
                'name_suffix' => [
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

        if ($this->db->fieldExists('name_suffix', 'users')) {
            $this->forge->dropColumn('users', 'name_suffix');
        }
    }
}
