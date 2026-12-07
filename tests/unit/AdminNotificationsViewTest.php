<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class AdminNotificationsViewTest extends CIUnitTestCase
{
    public function testInboxRendersFiltersNewMarkerAndPaginationLinks(): void
    {
        $items = [
            [
                'key'          => 'violation.ticket.2026-0000001',
                'category'     => 'violation',
                'type'         => 'recorded',
                'label'        => 'Violation',
                'title'        => 'New violation ticket 2026-0000001',
                'message'      => '2 infractions · ₱1,500.00 · Maria Santos',
                'icon'         => 'bi-file-earmark-text-fill',
                'severity'     => 'info',
                'occurrences'  => 1,
                'occurred_at'  => '2026-12-06 10:00:00',
                'url'          => base_url('penalties/view/1'),
                'is_muted'     => false,
                'is_seen'      => false,
            ],
            [
                'key'          => 'security.login-failure.abc',
                'category'     => 'security',
                'type'         => 'login-failure',
                'label'        => 'Security alert',
                'title'        => 'Blocked sign-in',
                'message'      => 'Three failed attempts',
                'icon'         => 'bi-shield-exclamation',
                'severity'     => 'warning',
                'occurrences'  => 1,
                'occurred_at'  => '2026-12-06 09:00:00',
                'url'          => base_url('notifications?category=security'),
                'is_muted'     => false,
                'is_seen'      => true,
            ],
        ];

        $feed = [
            'count'                 => 2,
            'unread_count'          => 1,
            'visible_count'         => 2,
            'muted_count'           => 0,
            'security_count'        => 1,
            'security_unread_count' => 1,
            'category_counts'       => ['security' => 1, 'violation' => 1, 'system' => 0],
            'items'                 => $items,
        ];

        $html = view('admin/notifications/index', [
            'title'    => 'Notifications - Admin',
            'feed'     => $feed,
            'summary'  => $feed,
            'category' => null,
            'page'     => 1,
            'perPage'  => 25,
            'total'    => 2,
            'pages'    => 1,
            'newKeys'  => ['violation.ticket.2026-0000001'],
        ]);
        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('Admin notifications', $decoded);
        $this->assertStringContainsString('href="' . base_url('notifications?category=violation') . '"', $decoded);
        $this->assertStringContainsString('class="nt-new"', $decoded);
        $this->assertStringContainsString('Showing 1–2 of 2 notifications', $decoded);
        $this->assertStringContainsString('New violation ticket 2026-0000001', $decoded);
    }

    public function testNotificationFeedShowsThePendingRecoveryQueue(): void
    {
        $html = view('theme/notification_feed', [
            'notifications'        => [],
            'visibleCount'         => 0,
            'countLabel'           => '0 new',
            'pendingRecoveryCount' => 2,
        ]);

        $this->assertStringContainsString('2 password reset requests', $html);
        $this->assertStringContainsString('awaiting review', $html);
        $this->assertStringContainsString('password-reset-requests', $html);
    }

    public function testBellRendersSocialTabsGroupsAndAvatars(): void
    {
        $html = view('theme/notification_feed', [
            'notifications' => [
                [
                    'key'         => 'payment.2026-0000001',
                    'category'    => 'payment',
                    'label'       => 'Payment received',
                    'title'       => 'Maria Santos · 2026-0000001',
                    'message'     => '₱1,500.00 via Cash',
                    'icon'        => 'bi-cash-coin',
                    'severity'    => 'info',
                    'occurrences' => 2,
                    'occurred_at' => '2026-12-07 10:00:00',
                    'url'         => base_url('penalties/view/1'),
                    'name'        => 'Maria Santos',
                    'is_muted'    => false,
                    'is_seen'     => false,
                ],
                [
                    'key'         => 'security.login-failure.abc',
                    'category'    => 'security',
                    'label'       => 'Security alert',
                    'title'       => 'Blocked sign-in',
                    'message'     => 'Three failed attempts',
                    'icon'        => 'bi-shield-exclamation',
                    'severity'    => 'warning',
                    'occurrences' => 1,
                    'occurred_at' => '2026-12-06 09:00:00',
                    'url'         => base_url('notifications?category=security'),
                    'name'        => 'System',
                    'is_muted'    => false,
                    'is_seen'     => true,
                ],
            ],
            'visibleCount'  => 2,
            'countLabel'    => '1 unread',
            'unreadCount'   => 1,
            'pendingRecoveryCount' => 0,
        ]);

        $this->assertStringContainsString('Notifications', $html);
        $this->assertStringContainsString('data-notification-filter="all"', $html);
        $this->assertStringContainsString('data-notification-filter="unread"', $html);
        $this->assertStringContainsString('data-notification-group="new"', $html);
        $this->assertStringContainsString('data-notification-group="earlier"', $html);
        $this->assertStringContainsString('notification-menu__avatar-initials', $html);
        $this->assertStringContainsString('notification-menu__reaction--payment', $html);
        $this->assertStringContainsString('notification-menu__unread-dot', $html);
        $this->assertStringContainsString('×2', $html);
        $this->assertStringContainsString('See all notifications', $html);
    }

    public function testCategoryFilterRendersScopedEmptyState(): void
    {
        $feed = [
            'count'                 => 0,
            'unread_count'          => 0,
            'visible_count'         => 0,
            'muted_count'           => 0,
            'security_count'        => 0,
            'security_unread_count' => 0,
            'category_counts'       => ['security' => 0, 'violation' => 0, 'system' => 0],
            'items'                 => [],
        ];

        $html = view('admin/notifications/index', [
            'title'    => 'Notifications - Admin',
            'feed'     => $feed,
            'summary'  => $feed,
            'category' => 'violation',
            'page'     => 1,
            'perPage'  => 25,
            'total'    => 0,
            'pages'    => 1,
            'newKeys'  => [],
        ]);

        $this->assertStringContainsString('No notifications in Violations', $html);
        $this->assertStringContainsString('Show all notifications', $html);
    }
}
