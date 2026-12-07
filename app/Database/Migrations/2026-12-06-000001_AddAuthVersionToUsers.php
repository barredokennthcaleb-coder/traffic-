<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Session invalidation version for staff accounts.
 *
 * A password reset increments this value. The per-request account guard
 * compares it with the version copied into the PHP session, so every other
 * device is signed out immediately even though its session file still exists.
 *
 * Additive and backwards compatible: existing rows start at 1, and sessions
 * created before this column existed are upgraded on their next request.
 */
class AddAuthVersionToUsers extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->fieldExists('auth_version', 'users')) {
            $this->forge->addColumn('users', [
                'auth_version' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 1,
                    'after'      => 'status',
                ],
            ]);
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->fieldExists('auth_version', 'users')) {
            $this->forge->dropColumn('users', 'auth_version');
        }
    }
}
