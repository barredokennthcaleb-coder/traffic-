<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class NotificationController extends BaseController
{
    /**
     * Full notification inbox reached from "See all notifications".
     */
    public function index()
    {
        $categoryParam     = $this->request->getGet('category');
        $requestedCategory = is_string($categoryParam) ? strtolower(trim($categoryParam)) : '';
        $category = preg_match('/^[a-z0-9_-]{1,32}$/', $requestedCategory) === 1
            ? $requestedCategory
            : null;
        $pageParam = $this->request->getGet('page');
        $page      = is_numeric($pageParam) ? (int) $pageParam : 1;
        $page      = min(1000, max(1, $page));
        $perPage   = 25;
        $offset    = ($page - 1) * $perPage;

        $feed  = app_admin_notifications($perPage, $category, $offset);
        $total = $category === null
            ? (int) ($feed['visible_count'] ?? 0)
            : (int) ($feed['category_counts'][$category] ?? 0);
        $pages = max(1, (int) ceil($total / $perPage));

        // A bookmarked ?page=99 should land on the last real page, not an
        // empty list that looks like the feed was wiped.
        if ($page > $pages) {
            $page   = $pages;
            $offset = ($page - 1) * $perPage;
            $feed   = app_admin_notifications($perPage, $category, $offset);
        }

        // Capture which visible rows were unread before this visit marks the
        // feed seen, so the inbox can still show a "New" marker for them.
        $newKeys = [];
        foreach ($feed['items'] as $item) {
            $key = trim((string) ($item['key'] ?? ''));
            if ($key !== '' && empty($item['is_seen']) && empty($item['is_muted'])) {
                $newKeys[] = $key;
            }
        }

        // Opening the inbox is the admin's acknowledgement: resolve the unread
        // badge before the shell is rendered.
        $seen = app_notification_mark_seen();
        if (! $seen['ok']) {
            log_message('error', 'Could not mark the notification inbox as seen: {message}', [
                'message' => $seen['message'],
            ]);
        }

        $summary = app_admin_notification_summary($feed);
        if ($seen['ok']) {
            // The page has just acknowledged every event, including the
            // security rows counted before the write.
            $summary['security_unread_count'] = 0;
        }

        return view('admin/notifications/index', [
            'title'    => 'Notifications - Admin',
            'feed'     => $feed,
            'summary'  => $summary,
            'category' => $category,
            'page'     => $page,
            'perPage'  => $perPage,
            'total'    => $total,
            'pages'    => $pages,
            'newKeys'  => $newKeys,
        ]);
    }

    /**
     * Called when the header bell is opened. The full inbox uses index() and
     * marks the feed seen during the page render.
     */
    public function seen()
    {
        $result = app_notification_mark_seen();
        if (! $result['ok']) {
            return $this->failure($result['message'], 500);
        }

        // Rebuild the counts after the write. A notification that arrived
        // while this request was running stays unread instead of being
        // silently cleared by the just-opened panel.
        $feed    = app_admin_notifications(50);
        $summary = app_admin_notification_summary($feed);

        return $this->response->setJSON([
            'ok'            => true,
            'marked'        => $result['marked'],
            'message'       => $result['message'],
            'count'         => $summary['count'],
            'unread_count'  => $summary['unread_count'],
            'muted_count'   => $summary['muted_count'],
            'badge'         => $summary['badge'],
            'count_label'   => $summary['count_label'],
            'aria_label'    => $summary['aria_label'],
        ]);
    }

    /**
     * Fresh dropdown content for the persistent shell.
     *
     * The admin header survives app-nav swaps, so without this endpoint a
     * security alert, enforcement event or payment raised in another tab
     * would stay invisible until a hard reload.
     */
    public function feed()
    {
        $feed    = app_admin_notifications(50);
        $summary = app_admin_notification_summary($feed);

        $html = view('theme/notification_feed', [
            'notifications'        => $feed['items'],
            'visibleCount'         => $summary['visible_count'],
            'countLabel'           => $summary['count_label'],
            'unreadCount'          => $summary['unread_count'],
            'pendingRecoveryCount' => app_recovery_pending_count(),
        ]);

        return $this->response->setJSON([
            'ok'            => true,
            'count'         => $summary['count'],
            'unread_count'  => $summary['unread_count'],
            'visible_count' => $summary['visible_count'],
            'muted_count'   => $summary['muted_count'],
            'badge'         => $summary['badge'],
            'count_label'   => $summary['count_label'],
            'aria_label'    => $summary['aria_label'],
            'html'          => $html,
        ]);
    }

    /**
     * Apply a menu action to one admin notification.
     *
     * "Delete" only dismisses the notification; it never touches the audit
     * record. "Toggle" switches that notification off or back on. "Unread" and
     * "read" control the per-row acknowledgement state. All states are scoped
     * to the signed-in admin and keyed by the notification_events event key.
     */
    public function action()
    {
        $actionParam = $this->request->getPost('notification_action');
        $keyParam    = $this->request->getPost('notification_key');
        $action      = is_string($actionParam) ? strtolower(trim($actionParam)) : '';
        $key         = is_string($keyParam) ? trim($keyParam) : '';

        if (! in_array($action, ['delete', 'toggle', 'unread', 'read'], true) || $key === '' || preg_match('/^[A-Za-z0-9._-]{1,80}$/', $key) !== 1) {
            return $this->failure('Invalid notification action.', 422);
        }

        // Reject keys that are not in the live feed before touching per-admin
        // state, so an old or forged key cannot create unbounded preference
        // entries.
        $isEvent = false;
        if (app_notification_event_table_exists()) {
            $isEvent = db_connect()->table('notification_events')
                ->where('event_key', $key)
                ->countAllResults() > 0;
        }

        if (! $isEvent) {
            return $this->failure('This notification is no longer available.', 404);
        }

        $result = app_notification_apply_action($key, $action);

        if (! $result['ok']) {
            return $this->failure($result['message'], 500);
        }

        if ($this->request->isAJAX()) {
            $feed    = app_admin_notifications(50);
            $summary = app_admin_notification_summary($feed);

            return $this->response->setJSON($result + [
                'notification_key' => $key,
                'ticket_id'        => $key,
                'action'           => $action,
                'count'            => $summary['count'],
                'unread_count'     => $summary['unread_count'],
                'muted_count'      => $summary['muted_count'],
                'badge'            => $summary['badge'],
                'count_label'      => $summary['count_label'],
                'aria_label'       => $summary['aria_label'],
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
}
