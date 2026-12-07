<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class NotificationEventsHelperTest extends CIUnitTestCase
{
    public function testAllowsSameOriginAbsoluteUrls(): void
    {
        $this->assertTrue(app_notification_url_is_safe(base_url('penalties/view/1')));
    }

    public function testAllowsRootRelativeUrls(): void
    {
        $this->assertTrue(app_notification_url_is_safe('/notifications?category=security'));
    }

    public function testRejectsExternalSchemeAndRelativeBypassUrls(): void
    {
        $this->assertFalse(app_notification_url_is_safe('javascript:alert(1)'));
        $this->assertFalse(app_notification_url_is_safe('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(app_notification_url_is_safe('https://evil.example/phish'));
        $this->assertFalse(app_notification_url_is_safe('//evil.example/phish'));
        $this->assertFalse(app_notification_url_is_safe('/\\evil.example/phish'));
        $this->assertFalse(app_notification_url_is_safe("https://example.test/\r\nLocation: https://evil.example"));
    }

    public function testBuildsBoundedSafeTicketKeys(): void
    {
        $this->assertSame(
            'violation.ticket.2026-0001234',
            app_notification_ticket_key('violation.ticket', '2026-0001234', 1)
        );
        $this->assertSame(
            'cancellation.ticket.record-9',
            app_notification_ticket_key('cancellation.ticket', '', 9)
        );
        $this->assertLessThanOrEqual(
            80,
            strlen(app_notification_ticket_key('payment.ticket', str_repeat('A', 200)))
        );
    }

    public function testViolationCategoryHasPresentationMetadata(): void
    {
        $meta = app_notification_category_meta('violation');

        $this->assertSame('Violations', $meta['label']);
        $this->assertSame('Violation', $meta['singular']);
        $this->assertSame('bi-file-earmark-text-fill', $meta['icon']);
    }
}
