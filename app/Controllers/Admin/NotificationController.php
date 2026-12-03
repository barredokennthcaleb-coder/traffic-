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
        // Opening the inbox is the admin's acknowledgement: resolve the unread
        // badge before the shell and the page are rendered.
        $seen = app_notification_mark_seen();
        if (! $seen['ok']) {
            log_message('error', 'Could not mark the notification inbox as seen: {message}', [
                'message' => $seen['message'],
            ]);
        }

        $feed    = app_admin_notifications(100);
        $summary = app_admin_notification_summary($feed);

        return view('admin/notifications/index', [
            'title'   => 'Notifications - Admin',
            'feed'    => $feed,
            'summary' => $summary,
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
     * payment or a field cancellation made in another tab would stay invisible
     * until a hard reload.
     */
    public function feed()
    {
        $feed    = app_admin_notifications(50);
        $summary = app_admin_notification_summary($feed);

        $html = view('theme/notification_feed', [
            'notifications' => $feed['items'],
            'visibleCount'  => $summary['visible_count'],
            'countLabel'    => $summary['count_label'],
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
     * Apply a menu action to one notification.
     *
     * "Delete" only dismisses the notification; it never touches the citation
     * or the payment record. "Toggle" switches that notification off or back
     * on. "Unread" and "read" control the per-row acknowledgement state. All
     * states are scoped to the signed-in admin and keyed by the stored ticket
     * id, which is also the unique id of a cancelled-ticket history row.
     */
    public function action()
    {
        $action = strtolower(trim((string) $this->request->getPost('notification_action')));
        $key    = trim((string) ($this->request->getPost('notification_key') ?? ''));

        // Older markup posted ticket_id; keep it working during a deployment
        // where a browser still has the previous dropdown cached.
        if ($key === '') {
            $key = trim((string) $this->request->getPost('ticket_id'));
        }

        if (! in_array($action, ['delete', 'toggle', 'unread', 'read'], true) || $key === '' || preg_match('/^[A-Za-z0-9._-]{1,80}$/', $key) !== 1) {
            return $this->failure('Invalid notification action.', 422);
        }

        $db = db_connect();

        $isPending = $db->table('violations')
            ->where('status', 'Pending')
            ->where('ticket_id', $key)
            ->countAllResults() > 0;

        // Cancelled tickets keep their history under a "-V<row>" id. That id is
        // the notification key, so accepting it here is what lets an admin turn
        // a field cancellation off or delete it just like a payment reminder.
        $isCancellation = false;
        if (! $isPending) {
            $isCancellation = $db->table('violations')
                ->where('status', 'Cancelled')
                ->where('ticket_id', $key)
                ->countAllResults() > 0;
        }

        // Generic events (security alerts, account notifications, future
        // modules) use the same dismiss/mute state but live in their own table.
        $isEvent = false;
        if (! $isPending && ! $isCancellation && app_notification_event_table_exists()) {
            $isEvent = $db->table('notification_events')
                ->where('event_key', $key)
                ->countAllResults() > 0;
        }

        if (! $isPending && ! $isCancellation && ! $isEvent) {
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
