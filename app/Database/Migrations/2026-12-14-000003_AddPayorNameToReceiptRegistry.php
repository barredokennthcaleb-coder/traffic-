<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The payor on an OR is not always the recorded violator (a relative or
 * employer may pay). Keep the printed payor with the receipt header instead
 * of overwriting the citation's driver name.
 */
class AddPayorNameToReceiptRegistry extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('receipt_registry')) {
            return;
        }

        if (! $this->db->fieldExists('payor_name', 'receipt_registry')) {
            $this->forge->addColumn('receipt_registry', [
                'payor_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        // Receipt header data is audit evidence; keep the column on rollback.
    }
}
