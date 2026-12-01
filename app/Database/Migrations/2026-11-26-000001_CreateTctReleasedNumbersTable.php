<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Cancelled tickets return their printed TCT number to this pool. The next
 * new violation record claims the most recently released number.
 */
class CreateTctReleasedNumbersTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('tct_released_numbers')) {
            $this->forge->addField([
                'year' => [
                    'type'     => 'SMALLINT',
                    'unsigned' => true,
                    'null'     => false,
                ],
                'sequence' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'null'     => false,
                ],
                'ticket_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => false,
                ],
                'released_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                ],
            ]);
            $this->forge->addKey(['year', 'sequence'], true);
            $this->forge->addKey('released_at');
            $this->forge->createTable('tct_released_numbers', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('tct_released_numbers')) {
            $this->forge->dropTable('tct_released_numbers', true);
        }
    }
}
