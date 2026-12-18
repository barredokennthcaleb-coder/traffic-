<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Lets a receipt stay in the registry for reprints and Payment History while
 * being hidden from the OR history page.
 */
class AddHistoryVisibilityToReceiptRegistry extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('receipt_registry')) {
            return;
        }

        if (! $this->db->fieldExists('hidden_from_history', 'receipt_registry')) {
            $this->forge->addColumn('receipt_registry', [
                'hidden_from_history' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'unsigned'   => true,
                    'null'       => false,
                    'default'    => 0,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('hidden_from_history', 'receipt_registry')) {
            $this->forge->dropColumn('receipt_registry', 'hidden_from_history');
        }
    }
}
