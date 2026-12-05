<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Password-reset requests and their lifecycle.
 *
 * A user can ask the administrator for help from the public Forgot Password
 * page. The request stays "pending" until an administrator verifies the
 * requester and either approves or declines it. Only approval issues a code.
 *
 * active_key is a nullable unique value ("user-<id>") while a request is
 * pending, so a user can never have two pending requests at the same time,
 * even on two simultaneous submissions. It is cleared as soon as the request
 * leaves the pending state, which lets MySQL keep its multiple-NULL uniqueness
 * without blocking a user's later request.
 */
class CreatePasswordResetRequestsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('password_reset_requests')) {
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
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'email' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'source' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
                'default'    => 'self_service',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
                'default'    => 'pending',
            ],
            'active_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'requested_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'verified_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'verified_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'approved_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'completed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'code_expires_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'code_sent_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'delivery_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'requested_ip' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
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
        $this->forge->addUniqueKey('active_key');
        $this->forge->addKey(['user_id', 'status']);
        $this->forge->addKey('expires_at');
        $this->forge->createTable('password_reset_requests', true);
    }

    public function down()
    {
        $this->forge->dropTable('password_reset_requests', true);
    }
}
