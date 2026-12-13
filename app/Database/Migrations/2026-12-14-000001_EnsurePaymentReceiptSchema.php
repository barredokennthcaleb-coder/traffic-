<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Re-runs the idempotent checks from AddPaymentReceiptDetails.
 *
 * A database restored from an older backup can keep the migration row while
 * missing the columns that migration added, so the runner will never retry it.
 * This repair migration closes that gap on the next boot.
 */
class EnsurePaymentReceiptSchema extends Migration
{
    public function up()
    {
        // Migration filenames are not PSR-4, so load the original class by path.
        require_once APPPATH . 'Database/Migrations/2026-12-13-000002_AddPaymentReceiptDetails.php';

        (new AddPaymentReceiptDetails())->up();
    }

    public function down()
    {
        // No-op: collected signatures and receipt headers are audit evidence.
    }
}
