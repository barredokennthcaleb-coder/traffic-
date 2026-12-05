<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Recovery codes are short-lived. Before this column existed a code worked
 * forever; the Forgot Password check now falls back to a 24-hour lifetime for
 * rows that have no expiry, and all new codes write an explicit expiry here.
 */
class AddRecoveryCodeExpiryToUsers extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->fieldExists('recovery_code_expires_at', 'users')) {
            $this->forge->addColumn('users', [
                'recovery_code_expires_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'recovery_code_set_at',
                ],
            ]);
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->fieldExists('recovery_code_expires_at', 'users')) {
            $this->forge->dropColumn('users', 'recovery_code_expires_at');
        }
    }
}
