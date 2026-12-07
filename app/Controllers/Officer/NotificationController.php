<?php

namespace App\Controllers\Officer;

use App\Controllers\BaseController;

/**
 * JSON endpoints behind the enforcer notification bell.
 *
 * The feed is derived live from the violations table (see
 * officer_notification_helper.php), so an already-open shell can refresh its
 * paid/repeat-offense alerts without reloading the ledger.
 */
class NotificationController extends BaseController
{
    public function feed()
    {
        $feed    = app_officer_notifications($this->officerId(), 50);
        $summary = app_officer_notification_summary($feed);

        return $this->response->setJSON($this->payload($feed, $summary));
    }

    public function seen()
    {
        $officerId = $this->officerId();
        $result    = app_officer_notification_mark_seen($officerId);

        if (! $result['ok']) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'ok'      => false,
                    'message' => $result['message'],
                ]);
        }

        // Rebuild after the write so the response carries the new counts, not
        // the feed that was cached earlier in this request.
        $feed    = app_officer_notifications($officerId, 50, true);
        $summary = app_officer_notification_summary($feed);

        $payload            = $this->payload($feed, $summary);
        $payload['marked']  = (int) $result['marked'];
        $payload['message'] = $result['message'];

        return $this->response->setJSON($payload);
    }

    private function officerId(): int
    {
        return max(0, (int) (session()->get('id') ?? 0));
    }

    /**
     * @param array<string, mixed> $feed
     * @param array<string, mixed> $summary
     *
     * @return array<string, mixed>
     */
    private function payload(array $feed, array $summary): array
    {
        $html = view('officer/partials/notifications_feed', [
            'notifications' => $feed['items'] ?? [],
            'summary'       => $summary,
        ]);

        return [
            'ok'           => true,
            'signature'    => app_officer_notification_signature($feed['items'] ?? []),
            'count'        => (int) ($summary['count'] ?? 0),
            'unread_count' => (int) ($summary['unread_count'] ?? 0),
            'muted_count'  => (int) ($summary['muted_count'] ?? 0),
            'badge'        => (string) ($summary['badge'] ?? '0'),
            'count_label'  => (string) ($summary['count_label'] ?? 'Nothing new'),
            'aria_label'   => (string) ($summary['aria_label'] ?? 'Officer notifications'),
            'generated_at' => date('c'),
            'html'         => $html,
        ];
    }
}
