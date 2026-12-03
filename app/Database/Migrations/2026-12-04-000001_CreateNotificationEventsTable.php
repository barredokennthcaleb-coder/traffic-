<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * A generic, persistent notification source.
 *
 * The notification centre started with two derived sources (pending payments
 * and field cancellations). Security alerts and other modules need to notify
 * administrators too, without adding a new hard-coded branch to the feed for
 * every feature. One row per event gives the bell, the inbox and per-admin
 * dismiss/mute/seen state a stable key to work with.
 */
class CreateNotificationEventsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('notification_events')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'event_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => false,
                'default'    => 'system',
            ],
            'type' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'severity' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'null'       => false,
                'default'    => 'info',
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'icon' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'actor' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'occurrences' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
                'default'    => 1,
            ],
            'details' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'first_seen_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
            'last_seen_at' => [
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
        $this->forge->addUniqueKey('event_key');
        $this->forge->addKey(['category', 'last_seen_at']);
        $this->forge->createTable('notification_events', true);
    }

    public function down()
    {
        $this->forge->dropTable('notification_events', true);
    }
}
