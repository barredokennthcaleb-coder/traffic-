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

    /**
     * Apply a row action to one enforcer notification: mark read/unread,
     * delete (dismiss) it, or turn its delivery off/on.
     *
     * The key must belong to this enforcer's live feed, so a forged key cannot
     * create preference entries for someone else's payments or warnings.
     */
    public function action()
    {
        $actionParam = $this->request->getPost('notification_action');
        $keyParam    = $this->request->getPost('notification_key');
        $action      = is_string($actionParam) ? strtolower(trim($actionParam)) : '';
        $key         = is_string($keyParam) ? trim($keyParam) : '';

        if (! in_array($action, ['delete', 'toggle', 'unread', 'read'], true)
            || $key === ''
            || preg_match('/^[A-Za-z0-9._-]{1,80}$/', $key) !== 1) {
            return $this->failure('Invalid notification action.', 422);
        }

        $officerId = $this->officerId();
        $feed      = app_officer_notifications($officerId, 100, true);
        $keys      = array_column($feed['items'] ?? [], 'key');

        if (! in_array($key, $keys, true)) {
            return $this->failure('This notification is no longer available.', 404);
        }

        $result = app_notification_apply_action($key, $action);

        if (! $result['ok']) {
            return $this->failure($result['message'], 500);
        }

        if ($this->request->isAJAX()) {
            $feed    = app_officer_notifications($officerId, 50, true);
            $summary = app_officer_notification_summary($feed);

            return $this->response->setJSON($result + [
                'notification_key' => $key,
                'ticket_id'        => $key,
                'action'           => $action,
                'count'            => (int) ($summary['count'] ?? 0),
                'unread_count'     => (int) ($summary['unread_count'] ?? 0),
                'muted_count'      => (int) ($summary['muted_count'] ?? 0),
                'badge'            => (string) ($summary['badge'] ?? '0'),
                'count_label'      => (string) ($summary['count_label'] ?? 'Nothing new'),
                'aria_label'       => (string) ($summary['aria_label'] ?? 'Officer notifications'),
            ]);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    private function failure(string $message, int $status)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'ok'      => false,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('error', $message);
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
