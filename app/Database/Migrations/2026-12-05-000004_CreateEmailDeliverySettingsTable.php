<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One encrypted row for the system's outbound email sender.
 *
 * Recovery codes are sent only to the Gmail address stored on the user
 * account. This table stores the *sender* credentials (a dedicated Gmail
 * address and its 16-character App Password) so an administrator can set
 * them up without editing .env or exposing the password in a view.
 *
 * The password is stored as ciphertext. It is never rendered back to the
 * browser; the settings form only shows whether a password is already saved.
 */
class CreateEmailDeliverySettingsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('email_delivery_settings')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'provider' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
                'default'    => 'smtp',
            ],
            'from_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'from_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
                'default'    => 'Traffic System',
            ],
            'smtp_host' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
                'default'    => 'smtp.gmail.com',
            ],
            'smtp_port' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => false,
                'default'    => 587,
            ],
            'smtp_crypto' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => false,
                'default'    => 'tls',
            ],
            'smtp_user' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'smtp_pass_encrypted' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'last_tested_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_test_ok' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => true,
            ],
            'last_test_error' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->createTable('email_delivery_settings', true);
    }

    public function down()
    {
        $this->forge->dropTable('email_delivery_settings', true);
    }
}
