<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PasswordResetViewRenderTest extends CIUnitTestCase
{
    public function testForgotPasswordShowsBothRecoveryStepsAndSupportContact(): void
    {
        $html = view('auth/forgot_password', [
            'supportContact' => [
                'name'  => 'Helpdesk Admin',
                'email' => 'helpdesk@gmail.com',
                'phone' => '+63 917 000 0000',
            ],
        ]);

        $this->assertStringContainsString('forgot-password/request', $html);
        $this->assertStringContainsString('forgot-password/reset', $html);
        $this->assertStringContainsString('Request a code', $html);
        $this->assertStringContainsString('One-time recovery code', $html);
        $this->assertStringContainsString('At least 10 characters', $html);
        $this->assertStringContainsString('helpdesk@gmail.com', $html);
        $this->assertStringContainsString('Helpdesk Admin', $html);

        // The page must explain that the code goes only to the registered
        // address, never to a delivery address typed by the visitor.
        $this->assertStringContainsString('never to a different address', $html);
    }

    public function testLoginShowsCompactAdministratorContactHelp(): void
    {
        $html = view('auth/login', [
            'supportContact' => [
                'name'  => 'Helpdesk Admin',
                'email' => 'helpdesk@gmail.com',
            ],
            'googleEnabled' => false,
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('Have trouble logging in?', $html);
        $this->assertStringContainsString('Contact admin', $html);
        $this->assertStringContainsString(
            'https://mail.google.com/mail/?view=cm&fs=1&to=helpdesk%40gmail.com&su=Traffic%20System%20sign-in%20help',
            $decoded
        );
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);

        // A single available channel goes straight to the contact target.
        $this->assertStringNotContainsString('adminContactModal', $html);
        $this->assertStringNotContainsString('Helpdesk Admin', $html);
        $this->assertStringNotContainsString('Accounts are created by an administrator.', $html);
        $this->assertStringNotContainsString('Request a password reset', $html);
    }

    public function testLoginOffersConfiguredSocialContactChannels(): void
    {
        $html = view('auth/login', [
            'supportContact' => [
                'name'        => 'Helpdesk Admin',
                'email'       => 'helpdesk@gmail.com',
                'phone'       => '+63 917 000 0000',
                'facebook'    => 'https://www.facebook.com/traffichelp',
                'messenger'   => 'https://m.me/traffichelp',
                'contactPage' => 'https://example.com/contact',
            ],
            'googleEnabled' => false,
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('data-bs-toggle="modal"', $html);
        $this->assertStringContainsString('data-bs-target="#adminContactModal"', $html);
        $this->assertStringContainsString('id="adminContactModal"', $html);
        $this->assertStringContainsString('Contact administrator', $html);
        $this->assertStringContainsString('Contact page', $html);
        $this->assertStringContainsString('Facebook', $html);
        $this->assertStringContainsString('Messenger', $html);
        $this->assertStringContainsString('Email via Gmail', $html);
        $this->assertStringContainsString('Call or text', $html);
        $this->assertStringContainsString('https://www.facebook.com/traffichelp', $decoded);
        $this->assertStringContainsString('https://m.me/traffichelp', $decoded);
        $this->assertStringContainsString('https://example.com/contact', $decoded);
        $this->assertStringContainsString('tel:+639170000000', $decoded);
        $this->assertStringContainsString('opens in a new tab', $html);
    }

    public function testLoginUsesPreferredChannelDirectlyEvenWhenOthersExist(): void
    {
        $html = view('auth/login', [
            'supportContact' => [
                'name'        => 'Helpdesk Admin',
                'email'       => 'helpdesk@gmail.com',
                'phone'       => '+63 917 000 0000',
                'facebook'    => 'https://www.facebook.com/traffichelp',
                'messenger'   => 'https://m.me/traffichelp',
                'contactPage' => 'https://example.com/contact',
                'preferred'   => 'facebook',
            ],
            'googleEnabled' => false,
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);

        // A preferred channel wins over the usual "multiple channels means a
        // chooser" rule and opens directly.
        $this->assertStringContainsString('https://www.facebook.com/traffichelp', $decoded);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringNotContainsString('adminContactModal', $html);
        $this->assertStringNotContainsString('data-bs-target="#adminContactModal"', $html);
        $this->assertStringNotContainsString('bi-facebook', $html);
    }

    public function testForgotPasswordShowsPendingReviewAndRetryCountdown(): void
    {
        $html = view('auth/forgot_password', [
            'supportContact'  => [],
            'recoveryPending' => [
                'email'        => 'maria@gmail.com',
                'request_id'   => 9,
                'requested_at' => date('Y-m-d H:i:s', time() - 300),
                'expires_at'   => date('Y-m-d H:i:s', time() + 3600),
            ],
            'recoveryLastSubmission' => ['email' => 'maria@gmail.com', 'at' => time()],
            'recoveryRetryAt'        => time() + 90,
            'recoveryStatusTtl'      => 3600,
            'showRecoveryStatus'     => true,
        ]);

        $this->assertStringContainsString('Awaiting administrator review', $html);
        $this->assertStringContainsString('ma***@gmail.com', $html);
        $this->assertStringContainsString('You do not need to submit again', $html);
        $this->assertStringContainsString('id="recoveryRetryNote"', $html);
        $this->assertStringContainsString('data-retry-at=', $html);
    }

    public function testForgotPasswordShowsEveryFinalRequestState(): void
    {
        $base = [
            'supportContact'         => [],
            'recoveryLastSubmission' => null,
            'recoveryRetryAt'        => 0,
            'recoveryStatusTtl'      => 3600,
            'showRecoveryStatus'     => true,
        ];

        $approved = view('auth/forgot_password', $base + [
            'recoveryPending' => [
                'email'             => 'maria@gmail.com',
                'request_id'        => 10,
                'status'            => 'approved',
                'requested_at'      => date('Y-m-d H:i:s', time() - 300),
                'expires_at'        => date('Y-m-d H:i:s', time() + 3600),
                'code_expires_at'   => date('Y-m-d H:i:s', time() + 1800),
                'delivery_status'   => 'emailed',
            ],
        ]);
        $this->assertStringContainsString('Request approved', $approved);
        $this->assertStringContainsString('A one-time code was sent to', $approved);
        $this->assertStringContainsString('Use Step 2', $approved);

        $declined = view('auth/forgot_password', $base + [
            'recoveryPending' => [
                'email'        => 'maria@gmail.com',
                'request_id'   => 12,
                'status'       => 'declined',
                'requested_at' => date('Y-m-d H:i:s', time() - 300),
                'expires_at'   => date('Y-m-d H:i:s', time() + 3600),
            ],
        ]);
        $this->assertStringContainsString('Request declined', $declined);
        $this->assertStringContainsString('Contact the administrator', $declined);

        $expired = view('auth/forgot_password', $base + [
            'recoveryPending' => [
                'email'        => 'maria@gmail.com',
                'request_id'   => 13,
                'status'       => 'expired',
                'requested_at' => date('Y-m-d H:i:s', time() - 86400),
                'expires_at'   => date('Y-m-d H:i:s', time() - 3600),
            ],
        ]);
        $this->assertStringContainsString('Request expired', $expired);
        $this->assertStringContainsString('Submit a new request', $expired);

        $completed = view('auth/forgot_password', $base + [
            'recoveryPending' => [
                'email'        => 'maria@gmail.com',
                'request_id'   => 14,
                'status'       => 'completed',
                'requested_at' => date('Y-m-d H:i:s', time() - 300),
                'expires_at'   => date('Y-m-d H:i:s', time() + 3600),
            ],
        ]);
        $this->assertStringContainsString('Password already reset', $completed);
        $this->assertStringContainsString('Sign in', $completed);
    }

    public function testForgotPasswordHidesDetailedStatusByDefault(): void
    {
        $html = view('auth/forgot_password', [
            'supportContact'  => [],
            'recoveryPending' => [
                'email'        => 'maria@gmail.com',
                'request_id'   => 20,
                'status'       => 'pending',
                'requested_at' => date('Y-m-d H:i:s', time() - 300),
                'expires_at'   => date('Y-m-d H:i:s', time() + 3600),
            ],
            'recoveryLastSubmission' => ['email' => 'maria@gmail.com', 'at' => time()],
            'recoveryRetryAt'        => 0,
            'recoveryStatusTtl'      => 3600,
            // Mirrors Config\Recovery::$showRequestStatus = false. Passing it
            // explicitly also keeps this test independent of the renderer's
            // saveData cache from earlier view calls.
            'showRecoveryStatus'     => false,
        ]);

        $this->assertStringNotContainsString('Awaiting administrator review', $html);
        $this->assertStringNotContainsString('ma***@gmail.com', $html);
        $this->assertStringContainsString('Last request from this browser', $html);
        $this->assertStringContainsString('If the address is registered', $html);
    }

    public function testForgotPasswordShowsLastSubmissionWithoutLeakingRegistration(): void
    {
        $html = view('auth/forgot_password', [
            'supportContact'         => [],
            'recoveryPending'        => null,
            'recoveryLastSubmission' => ['email' => 'maria@gmail.com', 'at' => time() - 60],
            'recoveryRetryAt'        => 0,
            'recoveryStatusTtl'      => 3600,
        ]);

        $this->assertStringContainsString('Last request from this browser', $html);
        $this->assertStringContainsString('If the address is registered', $html);
        $this->assertStringNotContainsString('Awaiting administrator review', $html);
    }

    public function testForgotPasswordRendersTheRetryWarningAlert(): void
    {
        session()->setFlashdata('warning', 'Too many recovery requests were sent recently. Please try again in 2 minutes.');

        $html = view('auth/forgot_password', [
            'supportContact' => [],
        ]);

        $this->assertStringContainsString('alert-warning', $html);
        $this->assertStringContainsString('Please try again in 2 minutes', $html);
    }

    public function testForgotPasswordUsesGmailComposeInsteadOfMailto(): void
    {
        $html = view('auth/forgot_password', [
            'supportContact' => [
                'name'  => 'Helpdesk Admin',
                'email' => 'helpdesk@gmail.com',
                'phone' => '+63 917 000 0000',
            ],
        ]);

        $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5);

        $this->assertStringContainsString('https://mail.google.com/mail/?view=cm&fs=1&to=helpdesk%40gmail.com', $decoded);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
        $this->assertStringNotContainsString('mailto:', $html);
    }

    public function testLoginIgnoresUnsafeAdministratorContactUrls(): void
    {
        $html = view('auth/login', [
            'supportContact' => [
                'email'       => 'helpdesk@gmail.com',
                'facebook'    => 'javascript:alert(1)',
                'messenger'   => 'data:text/html,<script>alert(1)</script>',
                'contactPage' => '//example.com/contact',
            ],
            'googleEnabled' => false,
        ]);

        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringNotContainsString('data:text/html', $html);
        $this->assertStringNotContainsString('//example.com/contact', $html);
        $this->assertStringContainsString('https://mail.google.com', $html);
        $this->assertStringNotContainsString('adminContactModal', $html);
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
            'mailStatus'   => ['configured' => false, 'message' => 'Password recovery email is not configured.'],
        ]);

        $this->assertStringContainsString('name="verified_identity"', $html);
        $this->assertStringContainsString('password-reset-requests/approve/7', $html);
        $this->assertStringContainsString('password-reset-requests/decline/7', $html);
        $this->assertStringContainsString('email-delivery', $html);
        $this->assertStringContainsString('Open Password Recovery Email', $html);
        $this->assertStringContainsString('Recovery email is not configured.', $html);
        $this->assertStringContainsString('No code can be issued', $html);
        $this->assertStringNotContainsString('Manual handover mode.', $html);

        // Pending cards are resolved first; history-only actions must not
        // appear on them.
        $this->assertStringNotContainsString('password-reset-requests/archive/7', $html);
    }

    public function testAdminRequestQueueRendersSearchAndHistoryPagination(): void
    {
        $pending = [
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
        ];

        $history = [
            'id'              => 6,
            'user_id'         => 3,
            'email'           => 'maria@gmail.com',
            'source'          => 'self_service',
            'status'          => 'approved',
            'requested_at'    => '2026-12-04 10:00:00',
            'expires_at'      => '2026-12-05 10:00:00',
            'delivery_status' => 'emailed',
            'username'        => 'maria',
            'firstname'       => 'Maria',
            'lastname'        => 'Santos',
            'role'            => 'user',
            'user_status'     => 'active',
            'admin_username'  => 'admin',
            'admin_firstname' => 'Helpdesk',
            'admin_lastname'  => 'Admin',
        ];

        $html = view('admin/password_requests/index', [
            'title'             => 'Password Requests - Admin',
            'requests'          => [$pending, $history],
            'pendingCount'      => 2,
            'pendingMatches'    => 1,
            'search'            => 'maria',
            'historyTotal'      => 21,
            'historyPage'       => 2,
            'historyPerPage'    => 20,
            'historyTotalPages' => 2,
            'mailStatus'        => ['configured' => true, 'message' => 'Ready.'],
        ]);

        $this->assertStringContainsString('method="GET"', $html);
        $this->assertStringContainsString('name="q"', $html);
        $this->assertStringContainsString('value="maria"', $html);
        $this->assertStringContainsString('(1 matching)', $html);
        $this->assertStringContainsString('Showing 21&ndash;21', $html);
        $this->assertStringContainsString('of 21', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringContainsString('Emailed', $html);
        $this->assertStringContainsString('Request history', $html);

        // History rows can expand their details and be archived (soft
        // deleted). The archive endpoint is POSTed with a CSRF token.
        $this->assertStringContainsString('password-reset-requests/archive/6', $html);
        $this->assertStringContainsString('pr-detail-toggle', $html);
        $this->assertStringContainsString('id="request-6-details"', $html);
        $this->assertStringContainsString('pr-archive-form', $html);
        $this->assertStringContainsString('name="csrf_test_name"', $html);
    }

    public function testPendingRequestsHaveTheirOwnPagination(): void
    {
        $pending = [
            'id'              => 70,
            'user_id'         => 9,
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
        ];

        $html = view('admin/password_requests/index', [
            'title'             => 'Password Requests - Admin',
            'requests'          => [$pending],
            'pendingCount'      => 11,
            'pendingMatches'    => 11,
            'pendingPage'       => 1,
            'pendingPerPage'    => 10,
            'pendingTotalPages' => 2,
            'search'            => '',
            'historyTotal'      => 0,
            'mailStatus'        => ['configured' => true, 'message' => 'Ready.'],
        ]);

        $this->assertStringContainsString('aria-label="Pending password request pages"', $html);
        $this->assertStringContainsString('Showing 1&ndash;10', $html);
        $this->assertStringContainsString('of 11 pending', $html);
        $this->assertStringContainsString('pending_page=2', $html);
        $this->assertStringContainsString('rel="next"', $html);
    }

    public function testPasswordChangedEmailIsAnEscapedConfirmationWithoutCredentials(): void
    {
        $html = view('emails/password_changed', [
            'displayName' => 'Maria <script>alert(1)</script>',
            'changedText' => 'Dec 6, 2026 9:30 AM UTC',
            'ipAddress'   => '203.177.0.10',
        ]);

        $this->assertStringContainsString('Your password was changed', $html);
        $this->assertStringContainsString('Dec 6, 2026 9:30 AM UTC', $html);
        $this->assertStringContainsString('Every other device was signed out', $html);
        $this->assertStringContainsString('203.177.0.10', $html);
        $this->assertStringContainsString('Maria &lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('recovery code:', strtolower($html));
    }

    public function testAdminResetAlertPointsAtReviewQueueWithoutSendingACode(): void
    {
        $html = view('emails/password_request_admin', [
            'adminName'            => 'Admin <b>One</b>',
            'requesterName'        => 'Maria Santos',
            'requesterEmailMasked' => 'ma*******@gmail.com',
            'requestedText'        => 'Dec 6, 2026 9:30 AM UTC',
            'requestId'            => 42,
            'reviewUrl'            => 'https://example.test/password-reset-requests#request-42',
        ]);

        $this->assertStringContainsString('Password reset request', $html);
        $this->assertStringContainsString('ma*******@gmail.com', $html);
        $this->assertStringContainsString('#42', $html);
        $this->assertStringContainsString('password-reset-requests#request-42', $html);
        $this->assertStringContainsString('Admin &lt;b&gt;One&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>One</b>', $html);
        $this->assertStringContainsString('Verify the requester', $html);
    }
}
