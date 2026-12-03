<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Optional Google identity columns retained for compatibility.
 *
 * Direct Google sign-in matches the verified Google email against the
 * users.email saved in User Management, so the application does not read or
 * write these columns during the normal login flow. The migration is kept so
 * an install that already ran it can still roll it back cleanly.
 */
class AddGoogleAuthToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('users')) {
            return;
        }

        $fields = [];

        if (! $this->db->fieldExists('google_sub', 'users')) {
            $fields['google_sub'] = [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
                'after'      => 'recovery_code_set_at',
            ];
        }

        if (! $this->db->fieldExists('google_email', 'users')) {
            $fields['google_email'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'google_sub',
            ];
        }

        if (! $this->db->fieldExists('google_linked_at', 'users')) {
            $fields['google_linked_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'google_email',
            ];
        }

        if (! $this->db->fieldExists('google_link_token_hash', 'users')) {
            $fields['google_link_token_hash'] = [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => true,
                'after'      => 'google_linked_at',
            ];
        }

        if (! $this->db->fieldExists('google_link_expires_at', 'users')) {
            $fields['google_link_expires_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'google_link_token_hash',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('users', $fields);
        }

        $hasUniqueIndex = false;

        foreach ($this->db->getIndexData('users') as $index) {
            if (($index->name ?? '') === 'users_google_sub' || ($index->fields ?? []) === ['google_sub']) {
                $hasUniqueIndex = true;
                break;
            }
        }

        if (! $hasUniqueIndex) {
            $this->forge->addKey('google_sub', false, true, 'users_google_sub');
            $this->forge->processIndexes('users');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('users')) {
            return;
        }

        foreach ($this->db->getIndexData('users') as $index) {
            if (($index->name ?? '') === 'users_google_sub') {
                $this->forge->dropKey('users', 'users_google_sub');
                break;
            }
        }

        foreach (['google_link_expires_at', 'google_link_token_hash', 'google_linked_at', 'google_email', 'google_sub'] as $field) {
            if ($this->db->fieldExists($field, 'users')) {
                $this->forge->dropColumn('users', $field);
            }
        }
    }
}
