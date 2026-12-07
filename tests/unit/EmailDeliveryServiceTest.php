<?php

namespace Tests\Unit;

use App\Libraries\CredentialCipher;
use App\Libraries\EmailDeliveryService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Pure validation and formatting rules for the password recovery email setup.
 *
 * @internal
 */
final class EmailDeliveryServiceTest extends CIUnitTestCase
{
    public function testNormalizeAppPasswordRemovesSpaces(): void
    {
        $this->assertSame(
            'abcdefghijklmnop',
            EmailDeliveryService::normalizeAppPassword('abcd efgh ijkl mnop')
        );
    }

    public function testNormalizeAppPasswordRemovesInvisibleWhitespace(): void
    {
        $this->assertSame(
            'abcdefghijklmnop',
            EmailDeliveryService::normalizeAppPassword("abcd\u{00A0}efgh\u{200B}ijkl mnop")
        );
    }

    public function testValidateSettingsAcceptsGmailSender(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'Traffic.System@gmail.com',
            'from_name'   => 'Traffic System',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => '587',
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'traffic.system@gmail.com',
            'smtp_pass'   => 'abcd efgh ijkl mnop',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('traffic.system@gmail.com', $result['values']['from_email']);
        $this->assertSame('traffic.system@gmail.com', $result['values']['smtp_user']);
        $this->assertSame('abcdefghijklmnop', $result['values']['smtp_pass']);
        $this->assertFalse($result['values']['keep_password']);
    }

    public function testValidateSettingsAcceptsGmailAppPasswordWithInvisibleWhitespace(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'sender@gmail.com',
            'smtp_pass'   => "abcd\u{00A0}efgh\u{200B}ijkl mnop",
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('abcdefghijklmnop', $result['values']['smtp_pass']);
    }

    public function testValidateSettingsRejectsGmailAddressMismatch(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'other@gmail.com',
            'smtp_pass'   => 'abcdefghijklmnop',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('same Gmail address', $result['message']);
    }

    public function testValidateSettingsRejectsShortGmailAppPassword(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'sender@gmail.com',
            'smtp_pass'   => 'short',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('16 characters', $result['message']);
        $this->assertStringContainsString('You entered 5', $result['message']);
        $this->assertStringContainsString('not your normal Gmail password', $result['message']);
        $this->assertStringNotContainsString('Remove the spaces', $result['message']);
    }

    public function testValidateSettingsKeepsSavedPasswordWhenFieldIsBlank(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'sender@gmail.com',
            'smtp_pass'   => '',
        ], true);

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['values']['keep_password']);
    }

    public function testValidateSettingsRequiresPasswordWhenNoneIsSaved(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp.gmail.com',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'sender@gmail.com',
            'smtp_pass'   => '',
        ], false);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('App Password', $result['message']);
    }

    public function testValidateSettingsRejectsInvalidPort(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'alerts@example.com',
            'smtp_host'   => 'mail.example.com',
            'smtp_port'   => 70000,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'smtp-user',
            'smtp_pass'   => 'secret',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('between 1 and 65535', $result['message']);
    }

    public function testValidateSettingsRejectsInvalidCrypto(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'alerts@example.com',
            'smtp_host'   => 'mail.example.com',
            'smtp_port'   => 25,
            'smtp_crypto' => 'md5',
            'smtp_user'   => 'smtp-user',
            'smtp_pass'   => 'secret',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('TLS, SSL, or none', $result['message']);
    }

    public function testValidateSettingsNormalizesUrlStyleHost(): void
    {
        $result = EmailDeliveryService::validateSettings([
            'from_email'  => 'sender@gmail.com',
            'smtp_host'   => 'smtp://smtp.gmail.com/',
            'smtp_port'   => 587,
            'smtp_crypto' => 'tls',
            'smtp_user'   => 'sender@gmail.com',
            'smtp_pass'   => 'abcdefghijklmnop',
        ]);

        $this->assertTrue($result['ok']);
        $this->assertSame('smtp.gmail.com', $result['values']['smtp_host']);
    }

    public function testMaskEmailHidesTheLocalPart(): void
    {
        $this->assertSame('tr*****@gmail.com', EmailDeliveryService::maskEmail('traffic@gmail.com'));
        $this->assertSame('a***@gmail.com', EmailDeliveryService::maskEmail('a@gmail.com'));
    }

    public function testCredentialCipherRoundTripsWhenAKeyIsConfigured(): void
    {
        $cipher = new CredentialCipher();

        if (! $cipher->isReady()) {
            $this->markTestSkipped('No encryption key is configured in this environment.');
        }

        $encrypted = $cipher->encrypt('abcdefghijklmnop');

        $this->assertNotNull($encrypted);
        $this->assertNotSame('abcdefghijklmnop', $encrypted);
        $this->assertSame('abcdefghijklmnop', $cipher->decrypt($encrypted));
    }
}
