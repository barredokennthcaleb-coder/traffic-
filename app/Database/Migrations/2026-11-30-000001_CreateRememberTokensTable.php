<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Persistent sign-ins survive a lost PHP session file. Only the stored hash
 * ever touches the database, and logout deletes the row for that user.
 */
class CreateRememberTokensTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('remember_tokens')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'     => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null'     => false,
            ],
            'token_hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('token_hash', false, true);
        $this->forge->addKey('user_id');
        $this->forge->createTable('remember_tokens', true);
    }

    public function down()
    {
        if ($this->db->tableExists('remember_tokens')) {
            $this->forge->dropTable('remember_tokens', true);
        }
    }
}
