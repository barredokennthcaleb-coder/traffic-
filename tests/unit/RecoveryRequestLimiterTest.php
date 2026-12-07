<?php

namespace Tests\Unit;

use App\Libraries\RecoveryRequestLimiter;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\Mock\MockCache;
use Config\Recovery;

/**
 * Pins the fairness rules of the recovery limiter: duplicate or rejected
 * attempts must not burn an honest user's budget, and every block must carry
 * a retry time the page can display.
 *
 * @internal
 */
final class RecoveryRequestLimiterTest extends CIUnitTestCase
{
    private function config(array $overrides = []): Recovery
    {
        $config = new Recovery();

        // Keep tests deterministic regardless of local .env tuning.
        $config->ipLimit             = 10;
        $config->emailLimit          = 10;
        $config->emailDailyLimit     = 10;
        $config->pairLimit           = 10;
        $config->probeLimit          = 10;
        $config->cooldownSeconds     = 0;
        $config->developmentMultiplier = 1;

        foreach ($overrides as $property => $value) {
            $config->{$property} = $value;
        }

        return $config;
    }

    public function testBlocksAfterTheTightestBucketAndReturnsARetryTime(): void
    {
        $config  = $this->config(['pairLimit' => 2]);
        $limiter = new RecoveryRequestLimiter($config, new MockCache());

        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.10')['allowed']);
        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.10')['allowed']);

        $decision = $limiter->evaluate('maria@gmail.com', '203.0.113.10');

        $this->assertFalse($decision['allowed']);
        $this->assertSame(RecoveryRequestLimiter::SCOPE_PAIR, $decision['reason']);
        $this->assertGreaterThan(0, $decision['retry_after']);
    }

    public function testRejectedAttemptDoesNotChargeTheOtherBuckets(): void
    {
        $config  = $this->config(['pairLimit' => 1]);
        $cache   = new MockCache();
        $limiter = new RecoveryRequestLimiter($config, $cache);

        $limiter->evaluate('maria@gmail.com', '203.0.113.11');
        $limiter->evaluate('maria@gmail.com', '203.0.113.11');

        $emailBucket = $cache->get($limiter->cacheKey(RecoveryRequestLimiter::SCOPE_EMAIL, 'maria@gmail.com'));

        $this->assertIsArray($emailBucket);
        $this->assertSame(1, $emailBucket['count']);
    }

    public function testCooldownExplainsTheWaitInsteadOfSilentlyDroppingTheRequest(): void
    {
        $config  = $this->config(['cooldownSeconds' => 60]);
        $limiter = new RecoveryRequestLimiter($config, new MockCache());

        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.12')['allowed']);

        $decision = $limiter->evaluate('maria@gmail.com', '203.0.113.12');

        $this->assertFalse($decision['allowed']);
        $this->assertSame(RecoveryRequestLimiter::SCOPE_COOLDOWN, $decision['reason']);
        $this->assertGreaterThanOrEqual(1, $decision['retry_after']);
        $this->assertLessThanOrEqual(60, $decision['retry_after']);
    }

    public function testDailyEmailCeilingIsEnforced(): void
    {
        $config  = $this->config(['emailDailyLimit' => 1]);
        $limiter = new RecoveryRequestLimiter($config, new MockCache());

        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.13')['allowed']);

        $decision = $limiter->evaluate('maria@gmail.com', '203.0.113.14');

        $this->assertFalse($decision['allowed']);
        $this->assertSame(RecoveryRequestLimiter::SCOPE_EMAIL_DAY, $decision['reason']);
    }

    public function testProbeBucketCoversUnknownAddresses(): void
    {
        $config  = $this->config(['probeLimit' => 2]);
        $limiter = new RecoveryRequestLimiter($config, new MockCache());

        $this->assertTrue($limiter->probe('203.0.113.15')['allowed']);
        $this->assertTrue($limiter->probe('203.0.113.15')['allowed']);

        $decision = $limiter->probe('203.0.113.15');

        $this->assertFalse($decision['allowed']);
        $this->assertSame(RecoveryRequestLimiter::SCOPE_PROBE, $decision['reason']);
        $this->assertGreaterThan(0, $decision['retry_after']);
    }

    public function testClearReleasesTheAccountAndNetworkCounters(): void
    {
        $config  = $this->config(['pairLimit' => 1]);
        $limiter = new RecoveryRequestLimiter($config, new MockCache());

        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.16')['allowed']);
        $this->assertFalse($limiter->evaluate('maria@gmail.com', '203.0.113.16')['allowed']);

        $limiter->clear('maria@gmail.com', '203.0.113.16');

        $this->assertTrue($limiter->evaluate('maria@gmail.com', '203.0.113.16')['allowed']);
    }

    public function testWaitLabelIsReadable(): void
    {
        $this->assertSame('45 seconds', app_recovery_wait_label(45));
        $this->assertSame('1 minute', app_recovery_wait_label(60));
        $this->assertSame('2 minutes', app_recovery_wait_label(61));
        $this->assertSame('1 hour', app_recovery_wait_label(3600));
        $this->assertSame('1 hour 5 minutes', app_recovery_wait_label(3900));
    }
}
