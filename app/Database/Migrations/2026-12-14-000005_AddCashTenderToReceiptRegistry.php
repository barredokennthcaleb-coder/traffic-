<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The printed OR states how much cash the payor handed over and the change
 * returned. Both belong to the receipt header so a reprint shows the same
 * figures even after the counter has moved on.
 */
class AddCashTenderToReceiptRegistry extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('receipt_registry')) {
            return;
        }

        $columns = [
            'cash_received' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'null'       => true,
            ],
            'change_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'null'       => true,
            ],
        ];

        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'receipt_registry')) {
                $this->forge->addColumn('receipt_registry', [$name => $definition]);
            }
        }
    }

    public function down()
    {
        // Cash tendered is receipt audit evidence; keep it on rollback.
    }
}
