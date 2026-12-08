<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the enforcer notification summary and the feed markup contract used
 * by the shell's generic notification refresher.
 *
 * @internal
 */
final class OfficerNotificationHelperTest extends CIUnitTestCase
{
    public function testThresholdMatchesTheLedgerThreeStrikeRule(): void
    {
        $this->assertSame(3, app_officer_notification_threshold());
        $this->assertSame(30, app_officer_notification_window_days());
    }

    public function testSummaryReportsUnreadMutedAndCategoryCounts(): void
    {
        $summary = app_officer_notification_summary([
            'count'           => 3,
            'unread_count'    => 2,
            'visible_count'   => 4,
            'muted_count'     => 1,
            'category_counts' => ['payment' => 2, 'offense' => 2],
        ]);

        $this->assertSame(3, $summary['count']);
        $this->assertSame(2, $summary['unread_count']);
        $this->assertSame(4, $summary['visible_count']);
        $this->assertSame(1, $summary['muted_count']);
        $this->assertSame('2', $summary['badge']);
        $this->assertSame('2 unread', $summary['count_label']);
        $this->assertStringContainsString('2 unread', $summary['aria_label']);
        $this->assertSame(['payment' => 2, 'offense' => 2], $summary['category_counts']);
    }

    public function testSummaryUsesQuietCopyWhenEverythingIsRead(): void
    {
        $summary = app_officer_notification_summary([
            'count'         => 0,
            'unread_count'  => 0,
            'visible_count' => 0,
            'muted_count'   => 0,
        ]);

        $this->assertSame('0', $summary['badge']);
        $this->assertSame('Nothing new', $summary['count_label']);
        $this->assertSame('Officer notifications: nothing new', $summary['aria_label']);
    }

    public function testSummaryCapsTheBadgeAtNinetyNine(): void
    {
        $summary = app_officer_notification_summary([
            'count'         => 140,
            'unread_count'  => 120,
            'visible_count' => 140,
            'muted_count'   => 0,
        ]);

        $this->assertSame('99+', $summary['badge']);
        $this->assertSame(120, $summary['unread_count']);
    }

    public function testSignatureChangesWhenTheFeedContentChanges(): void
    {
        $payment = [
            'key'         => 'officer.payment.2026-0001234.abc123',
            'label'       => 'Payment received',
            'title'       => 'Ken T. Bar · 2026-0001234',
            'message'     => '₱500.00 via Cash',
            'severity'    => 'info',
            'occurred_at' => '2026-12-07 10:00:00',
            'url'         => 'http://localhost/officer/violator-profile/9',
        ];

        $signature = app_officer_notification_signature([$payment]);

        $this->assertSame($signature, app_officer_notification_signature([$payment]));

        $edited = $payment;
        $edited['message'] = '₱600.00 via Cash';
        $this->assertNotSame($signature, app_officer_notification_signature([$edited]));

        $this->assertNotSame($signature, app_officer_notification_signature([]));
    }

    public function testFeedRendersLiveHooksAndEscapesUntrustedValues(): void
    {
        $summary = app_officer_notification_summary([
            'count'           => 2,
            'unread_count'    => 2,
            'visible_count'   => 2,
            'muted_count'     => 0,
            'category_counts' => ['payment' => 1, 'offense' => 1],
        ]);

        $html = view('officer/partials/notifications_feed', [
            'summary' => $summary,
            'notifications' => [
                [
                    'key'          => 'officer.payment.2026-0001234.abc123',
                    'category'     => 'payment',
                    'label'        => 'Payment received',
                    'title'        => 'Ken T. Bar · 2026-0001234',
                    'message'      => '₱500.00 via Cash · OR 000123',
                    'icon'         => 'bi-cash-coin',
                    'severity'     => 'info',
                    'occurred_at'  => '2026-12-07 10:00:00',
                    'url'          => base_url('officer/violator-profile/9'),
                    'is_seen'      => false,
                    'is_muted'     => false,
                    'is_manual_unread' => false,
                ],
                [
                    'key'          => 'officer.offense.violator-9-sanction-3.abcdef',
                    'category'     => 'offense',
                    'label'        => 'License revocation warning',
                    'title'        => '<script>alert(1)</script> · 3rd Sanction',
                    'message'      => '<img src=x onerror=alert(1)>',
                    'icon'         => 'bi-exclamation-triangle-fill',
                    'severity'     => 'critical',
                    'occurred_at'  => '2026-12-06 09:00:00',
                    'url'          => 'javascript:alert(1)',
                    'is_seen'      => false,
                    'is_muted'     => false,
                    'is_manual_unread' => false,
                ],
            ],
        ]);

        // The shell updater needs the list hook and the live summary chrome.
        $this->assertStringContainsString('data-notification-list', $html);
        $this->assertStringContainsString('data-notification-count', $html);
        $this->assertStringContainsString('officer-notif__live', $html);
        $this->assertStringContainsString('2 unread', $html);
        $this->assertStringContainsString('Payment received', $html);
        $this->assertStringContainsString('License revocation warning', $html);
        $this->assertStringContainsString('See all citations', $html);

        // The social panel contract: filter pills, New/Earlier sections,
        // initials avatars, unread dots and a filtered empty state.
        $this->assertStringContainsString('data-notification-filter="all"', $html);
        $this->assertStringContainsString('data-notification-filter="unread"', $html);
        $this->assertStringContainsString('data-notification-group="new"', $html);
        $this->assertStringContainsString('notification-menu__avatar-initials', $html);
        $this->assertStringContainsString('notification-menu__unread-dot', $html);
        $this->assertStringContainsString('data-notification-filter-empty', $html);

        // Row actions use the same menu as the admin bell but post to the
        // officer endpoint so muting stays scoped to this enforcer's feed.
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $this->assertStringContainsString(base_url('officer/notifications/action'), $decoded);
        $this->assertStringContainsString('data-notification-action="read"', $html);
        $this->assertStringContainsString('data-notification-action="delete"', $html);
        $this->assertStringContainsString('data-notification-action="toggle"', $html);
        $this->assertStringContainsString('Turn off notifications', $html);

        // The payment/warning summary pills were removed from the panel.
        $this->assertStringNotContainsString('officer-notif__stat', $html);

        // User-controlled labels are escaped, and an unsafe target falls back
        // to the officer ledger instead of becoming a script URL.
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('javascript:alert(1)', $html);
    }
}
