<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PasswordResetViewRenderTest extends CIUnitTestCase
{
    public function testForgotPasswordShowsRequestAction(): void
    {
        $html = view('auth/forgot_password');

        $this->assertStringContainsString('forgot-password/request', $html);
        $this->assertStringContainsString('Request a code', $html);
    }

    public function testRecoveryEmailContainsOnlyTheIssuedCode(): void
    {
        $html = view('emails/recovery_code', [
            'displayName' => 'Maria <script>',
            'code'        => 'ABCD-1234-EF56',
            'expiresText' => 'Dec 5, 2026 1:00 PM UTC',
            'adminName'   => 'Admin',
            'minutes'     => 60,
        ]);

        $this->assertStringContainsString('ABCD-1234-EF56', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Maria &lt;script&gt;', $html);
    }

    public function testAdminRequestPageRendersApprovalGuard(): void
    {
        $html = view('admin/password_requests/index', [
            'title'        => 'Password Requests - Admin',
            'requests'     => [[
                'id'              => 7,
                'user_id'         => 3,
                'email'           => 'maria@gmail.com',
                'source'          => 'self_service',
                'status'          => 'pending',
                'requested_at'    => '2026-12-05 10:00:00',
                'expires_at'      => '2026-12-06 10:00:00',
                'delivery_status' => null,
                'username'        => 'maria',
                'firstname'       => 'Maria',
                'lastname'        => 'Santos',
                'role'            => 'user',
                'user_status'     => 'active',
                'admin_username'  => null,
                'admin_firstname' => null,
                'admin_lastname'  => null,
            ]],
            'pendingCount' => 1,
            'mailStatus'   => ['configured' => false, 'message' => 'Email delivery is not configured.'],
            'fallbackCode' => null,
        ]);

        $this->assertStringContainsString('name="verified_identity"', $html);
        $this->assertStringContainsString('password-reset-requests/approve/7', $html);
        $this->assertStringContainsString('password-reset-requests/decline/7', $html);
        $this->assertStringContainsString('email-delivery', $html);
    }
}
