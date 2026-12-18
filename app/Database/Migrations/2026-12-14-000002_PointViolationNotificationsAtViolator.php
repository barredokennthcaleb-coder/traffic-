<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * A violation notification used to open one infraction row for the admin.
 * It now opens the cited violator's dossier, so the enforcer's citation lands
 * on the person and their ticket history instead of a single penalty record.
 * Rewrite the notices that are still inside the feed's 90-day window.
 */
class PointViolationNotificationsAtViolator extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('notification_events')) {
            return;
        }

        $rows = $this->db->table('notification_events')
            ->select('id, url')
            ->where('category', 'violation')
            ->where('type', 'recorded')
            ->like('url', '/penalties/view/')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $url = (string) ($row['url'] ?? '');
            if (preg_match('~penalties/view/(\d+)/?$~', $url, $matches) !== 1) {
                continue;
            }

            $violation = $this->db->table('violations')
                ->select('violator_id')
                ->where('id', (int) $matches[1])
                ->get(1)
                ->getRowArray();
            $violatorId = (int) ($violation['violator_id'] ?? 0);

            if ($violatorId <= 0) {
                continue;
            }

            $this->db->table('notification_events')
                ->where('id', (int) $row['id'])
                ->update([
                    // Keep the host and port that stored the original link:
                    // running migrations from the CLI has no request host.
                    'url' => (string) preg_replace(
                        '~penalties/view/\d+/?$~',
                        'penalties/violator/' . $violatorId . '?from=violators',
                        $url
                    ),
                ]);
        }
    }

    public function down()
    {
        // The ticket link is what this migration replaced; not restored.
    }
}
