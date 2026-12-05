<?php

namespace Tests\Unit;

use App\Libraries\RecoveryCodeService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The database workflow is covered by the feature itself; these tests pin the
 * pure security helpers that must not regress.
 *
 * @internal
 */
final class RecoveryCodeServiceTest extends CIUnitTestCase
{
    public function testMaskEmailKeepsDomainAndHidesMostOfTheLocalPart(): void
    {
        $this->assertSame('ma***@gmail.com', RecoveryCodeService::maskEmail('maria@gmail.com'));
        $this->assertSame('a***@gmail.com', RecoveryCodeService::maskEmail('a@gmail.com'));
        $this->assertSame('jo****@gmail.com', RecoveryCodeService::maskEmail('johnny@gmail.com'));
    }

    public function testNormalizeCodeAcceptsDashesAndLowercase(): void
    {
        $this->assertSame('ABCD1234EF56', RecoveryCodeService::normalizeCode('abcd-1234-ef56'));
        $this->assertSame('ABCD1234EF56', RecoveryCodeService::normalizeCode('ABCD 1234 EF56'));
    }

    public function testGenerateCodeUsesThreeReadableGroups(): void
    {
        $code = RecoveryCodeService::generateCode();

        $this->assertMatchesRegularExpression('/^[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}$/', $code);
        $this->assertNotSame($code, RecoveryCodeService::generateCode());
    }

    public function testEffectiveCodeExpiryPrefersExplicitValue(): void
    {
        $user = [
            'recovery_code_set_at'     => '2026-01-01 00:00:00',
            'recovery_code_expires_at' => '2026-01-01 01:00:00',
        ];

        $this->assertSame('2026-01-01 01:00:00', RecoveryCodeService::effectiveCodeExpiry($user));
    }

    public function testEffectiveCodeExpiryBoundsLegacyCodes(): void
    {
        $user = [
            'recovery_code_set_at'     => '2026-01-01 00:00:00',
            'recovery_code_expires_at' => null,
        ];

        $this->assertSame(
            date('Y-m-d H:i:s', strtotime('2026-01-01 00:00:00') + RecoveryCodeService::LEGACY_CODE_TTL_HOURS * 3600),
            RecoveryCodeService::effectiveCodeExpiry($user)
        );
    }

    public function testEffectiveCodeExpiryReturnsNullWhenNoTimesExist(): void
    {
        $this->assertNull(RecoveryCodeService::effectiveCodeExpiry([]));
    }
}
