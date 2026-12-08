<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * A cancelled citation is void and must not appear in any count, list or
 * report. Older builds kept such rows with status = Cancelled; remove them
 * (and the violator record if that was their only citation) so the whole
 * system reads the same live data.
 */
class PurgeCancelledViolations extends Migration
{
    public function up()
    {
        $cancelled = $this->db->table('violations')
            ->select('violator_id')
            ->where('status', 'Cancelled')
            ->get()
            ->getResultArray();

        if ($cancelled === []) {
            return;
        }

        $violatorIds = array_values(array_unique(array_filter(array_map(
            static fn ($row) => (int) ($row['violator_id'] ?? 0),
            $cancelled
        ))));

        $this->db->table('violations')->where('status', 'Cancelled')->delete();

        foreach ($violatorIds as $violatorId) {
            $remaining = $this->db->table('violations')
                ->where('violator_id', $violatorId)
                ->countAllResults();

            if ($remaining === 0) {
                $this->db->table('violators')->where('id', $violatorId)->delete();
            }
        }

        // Cancellation notices point at rows that no longer exist.
        if ($this->db->tableExists('notification_events')) {
            $this->db->table('notification_events')
                ->groupStart()
                    ->where('category', 'cancellation')
                    ->orWhere('type', 'cancelled')
                ->groupEnd()
                ->delete();
        }
    }

    public function down()
    {
        // The removed citations cannot be reconstructed.
    }
}
