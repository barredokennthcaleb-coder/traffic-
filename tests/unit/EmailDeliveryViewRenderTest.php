<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EmailDeliveryViewRenderTest extends CIUnitTestCase
{
    public function testEmailDeliveryPageRendersSenderFormAndTestAction(): void
    {
        $html = view('admin/email_delivery/index', [
            'title' => 'Email Delivery - Admin',
            'status' => [
                'configured'       => false,
                'message'          => 'Email delivery is not configured. Open Settings > Email Delivery.',
                'source'           => 'none',
                'encryption_ready' => true,
                'last_tested_at'   => null,
                'last_test_ok'     => null,
                'last_test_error'  => null,
            ],
            'settings' => [
                'source'           => 'none',
                'has_saved'        => false,
                'has_password'     => false,
                'from_email'       => '',
                'from_name'        => 'Traffic System',
                'smtp_host'        => 'smtp.gmail.com',
                'smtp_port'        => 587,
                'smtp_crypto'      => 'tls',
                'smtp_user'        => '',
                'last_tested_at'   => null,
                'last_test_ok'     => null,
                'last_test_error'  => null,
                'resolution_error' => '',
            ],
            'old'                => [],
            'testResult'         => null,
            'suggestedTestEmail' => 'admin@example.com',
        ]);

        $this->assertStringContainsString('name="from_email"', $html);
        $this->assertStringContainsString('name="smtp_user"', $html);
        $this->assertStringContainsString('name="smtp_pass"', $html);
        $this->assertStringContainsString('email-delivery/save', $html);
        $this->assertStringContainsString('email-delivery/test', $html);
        $this->assertStringContainsString('Google App Passwords', $html);
        $this->assertStringContainsString('never shown again', $html);
    }
}
