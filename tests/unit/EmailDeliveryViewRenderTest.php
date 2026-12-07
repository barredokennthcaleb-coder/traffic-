<?php

namespace Tests\Unit;

use App\Libraries\EmailDeliveryService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class EmailDeliveryViewRenderTest extends CIUnitTestCase
{
    public function testEmailDeliveryPageRendersGuidedSetupAndTestAction(): void
    {
        $html = view('admin/email_delivery/index', [
            'title' => 'Password Recovery Email - Admin',
            'status' => [
                'configured'       => false,
                'message'          => 'Password recovery email is not configured. Add the Gmail address and 16-character App Password below.',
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

        $this->assertStringContainsString('Password Recovery Email', $html);
        $this->assertStringContainsString('Recovery codes go only to the Gmail address', $html);
        $this->assertStringContainsString('0 of 3 complete', $html);
        $this->assertStringContainsString('Finish setting up recovery email', $html);
        $this->assertStringContainsString('Not set up', $html);
        $this->assertStringContainsString('id="edStepSender"', $html);
        $this->assertStringContainsString('id="edStepPassword"', $html);
        $this->assertStringContainsString('id="edStepSave"', $html);
        $this->assertStringContainsString('id="edStepTest"', $html);
        $this->assertStringContainsString('name="from_email"', $html);
        $this->assertStringContainsString('name="smtp_user"', $html);
        $this->assertStringContainsString('name="smtp_pass"', $html);
        $this->assertStringContainsString('email-delivery/save', $html);
        $this->assertStringContainsString('email-delivery/test', $html);
        $this->assertStringContainsString('Create App Password', $html);
        $this->assertStringContainsString('Google App Passwords', $html);
        $this->assertStringContainsString('never displayed again', $html);
        $this->assertStringContainsString('not your normal Gmail password', $html);
        $this->assertStringContainsString('id="smtpPassHelp"', $html);
        $this->assertStringContainsString('id="smtpPassError"', $html);
        $this->assertStringContainsString('aria-describedby="smtpPassHelp smtpPassError"', $html);
        $this->assertStringContainsString('Gmail App Passwords are exactly 16 characters', $html);
        $this->assertStringContainsString('Advanced SMTP settings', $html);
        $this->assertStringContainsString('Support Contact', $html);
        $this->assertStringContainsString('emailDeliveryForm', $html);
        $this->assertStringContainsString('emailDeliveryTestForm', $html);
        $this->assertStringContainsString('emailDeliveryTestResult', $html);
        $this->assertStringContainsString('edDirtyBadge', $html);
        $this->assertStringContainsString('edLastTestValue', $html);
        $this->assertStringContainsString('edLastTestError', $html);
        $this->assertStringContainsString('Preview the recovery email', $html);
        $this->assertStringContainsString('Send a test email after saving', $html);
        $this->assertStringContainsString('A test goes to', $html);
        $this->assertStringContainsString('name="send_test"', $html);
        $this->assertStringContainsString('No recipient field; delivery is fixed by the system.', $html);
        $this->assertStringContainsString('admin@example.com', $html);
        $this->assertStringContainsString('Complete these first', $html);
        $this->assertStringContainsString('Save a valid Gmail sender address.', $html);
        $this->assertStringContainsString('Save the 16-character Gmail App Password.', $html);
        $this->assertStringContainsString('data-ed-has-draft="0"', $html);
        $this->assertStringContainsString('data-ed-disabled="1"', $html);
        $this->assertStringContainsString('What this sender sends', $html);
        $this->assertStringContainsString('No free-form compose or arbitrary recipient.', $html);
        $this->assertStringContainsString('If delivery fails, no code is issued', $html);
        $this->assertStringNotContainsString('name="test_email"', $html);
        $this->assertStringNotContainsString('id="test_email"', $html);
        $this->assertStringNotContainsString('value="admin@example.com"', $html);
        $this->assertStringContainsString(' disabled', $this->testButtonTag($html));
    }

    public function testConfiguredPageShowsReadyStateAndActiveTestAction(): void
    {
        $lastTestAt = '2026-12-07 09:00:00';

        $html = view('admin/email_delivery/index', [
            'title' => 'Password Recovery Email - Admin',
            'status' => [
                'configured'       => true,
                'message'          => 'Recovery codes are emailed through smtp.example.com from sender@example.com.',
                'source'           => 'database',
                'encryption_ready' => true,
                'last_tested_at'   => $lastTestAt,
                'last_test_ok'     => true,
                'last_test_error'  => null,
            ],
            'settings' => [
                'source'           => 'database',
                'has_saved'        => true,
                'has_password'     => true,
                'from_email'       => 'sender@example.com',
                'from_name'        => 'Traffic System',
                'smtp_host'        => 'smtp.example.com',
                'smtp_port'        => 587,
                'smtp_crypto'      => 'tls',
                'smtp_user'        => 'sender@example.com',
                'last_tested_at'   => $lastTestAt,
                'last_test_ok'     => true,
                'last_test_error'  => null,
                'resolution_error' => '',
            ],
            'old'                => [],
            'testResult'         => null,
            'suggestedTestEmail' => 'admin@example.com',
        ]);

        $displayTime = EmailDeliveryService::displayTime($lastTestAt);

        $this->assertStringContainsString('3 of 3 complete', $html);
        $this->assertStringContainsString('Password recovery email is ready', $html);
        $this->assertStringContainsString('Gmail accepted the saved App Password.', $html);
        $this->assertStringContainsString('Saved — leave blank to keep it', $html);
        $this->assertStringContainsString('Saved in app', $html);
        $this->assertStringContainsString('Rate-limited to 3 test emails every 5 minutes.', $html);
        $this->assertStringContainsString('No recipient field; delivery is fixed by the system.', $html);
        $this->assertStringContainsString('admin@example.com', $html);
        $this->assertStringContainsString($displayTime, $html);
        $this->assertStringContainsString('passed', $html);
        $this->assertStringContainsString('From sender@example.com', $html);
        $this->assertStringContainsString('<details class="ed-advanced" open>', $html);
        $this->assertStringContainsString('data-ed-disabled="0"', $html);
        $this->assertStringNotContainsString('name="test_email"', $html);
        $this->assertStringNotContainsString(' disabled', $this->testButtonTag($html));
    }

    public function testConfiguredButUntestedPageAsksForATestBeforeItIsReady(): void
    {
        $html = view('admin/email_delivery/index', [
            'title' => 'Password Recovery Email - Admin',
            'status' => [
                'configured'       => true,
                'message'          => 'Recovery codes are emailed through smtp.gmail.com from sender@gmail.com.',
                'source'           => 'database',
                'encryption_ready' => true,
                'last_tested_at'   => null,
                'last_test_ok'     => null,
                'last_test_error'  => null,
            ],
            'settings' => [
                'source'           => 'database',
                'has_saved'        => true,
                'has_password'     => true,
                'from_email'       => 'sender@gmail.com',
                'from_name'        => 'Traffic System',
                'smtp_host'        => 'smtp.gmail.com',
                'smtp_port'        => 587,
                'smtp_crypto'      => 'tls',
                'smtp_user'        => 'sender@gmail.com',
                'last_tested_at'   => null,
                'last_test_ok'     => null,
                'last_test_error'  => null,
                'resolution_error' => '',
            ],
            'old'                => [],
            'testResult'         => null,
            'suggestedTestEmail' => 'admin@example.com',
        ]);

        $this->assertStringContainsString('2 of 3 complete', $html);
        $this->assertStringContainsString('Sender saved — test it to finish', $html);
        $this->assertStringContainsString('Send a test email to confirm Gmail accepts the saved App Password.', $html);
        $this->assertStringContainsString('Not tested yet', $html);
        $this->assertStringContainsString('Not tested', $html);
        $this->assertStringContainsString('data-ed-disabled="0"', $html);
        $this->assertStringNotContainsString(' disabled', $this->testButtonTag($html));
    }

    public function testFailedTestPageShowsTheFailureAndKeepsTestingAvailable(): void
    {
        $lastTestAt = '2026-12-07 09:30:00';

        $html = view('admin/email_delivery/index', [
            'title' => 'Password Recovery Email - Admin',
            'status' => [
                'configured'       => true,
                'message'          => 'Recovery codes are emailed through smtp.gmail.com from sender@gmail.com.',
                'source'           => 'database',
                'encryption_ready' => true,
                'last_tested_at'   => $lastTestAt,
                'last_test_ok'     => false,
                'last_test_error'  => 'SMTP Error: Could not authenticate.',
            ],
            'settings' => [
                'source'           => 'database',
                'has_saved'        => true,
                'has_password'     => true,
                'from_email'       => 'sender@gmail.com',
                'from_name'        => 'Traffic System',
                'smtp_host'        => 'smtp.gmail.com',
                'smtp_port'        => 587,
                'smtp_crypto'      => 'tls',
                'smtp_user'        => 'sender@gmail.com',
                'last_tested_at'   => $lastTestAt,
                'last_test_ok'     => false,
                'last_test_error'  => 'SMTP Error: Could not authenticate.',
                'resolution_error' => '',
            ],
            'old'                => [],
            'testResult'         => null,
            'suggestedTestEmail' => 'admin@example.com',
        ]);

        $this->assertStringContainsString('2 of 3 complete', $html);
        $this->assertStringContainsString('The last test failed', $html);
        $this->assertStringContainsString('Check test', $html);
        $this->assertStringContainsString('SMTP Error: Could not authenticate.', $html);
        $this->assertStringContainsString('data-ed-disabled="0"', $html);
        $this->assertStringNotContainsString(' disabled', $this->testButtonTag($html));
    }

    private function testButtonTag(string $html): string
    {
        preg_match('/<button\b[^>]*id="emailDeliveryTestButton"[^>]*>/s', $html, $matches);

        return $matches[0] ?? '';
    }
}
