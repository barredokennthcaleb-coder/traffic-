<?php

use App\Filters\ForceHttps;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ForceHttpsTest extends CIUnitTestCase
{
    public function testPublicHttpIsForced(): void
    {
        $this->assertTrue(ForceHttps::shouldForce('traffic.kabankalan.gov.ph', false, ''));
        $this->assertTrue(ForceHttps::shouldForce('traffic.example.com', false, 'http'));
    }

    public function testSecureRequestsAreNotForced(): void
    {
        $this->assertFalse(ForceHttps::shouldForce('traffic.example.com', true, ''));
    }

    public function testForwardedHttpsIsNotForced(): void
    {
        $this->assertFalse(ForceHttps::shouldForce('traffic.example.com', false, 'https'));
        $this->assertFalse(ForceHttps::shouldForce('traffic.example.com', false, 'https, http'));
    }

    public function testLoopbackAndLocalNamesAreExempt(): void
    {
        foreach (['localhost', '127.0.0.1', '::1', 'traffic.local', 'app.localhost', 'traffic.test'] as $host) {
            $this->assertTrue(ForceHttps::isLocalHost($host), $host . ' should be local');
            $this->assertFalse(ForceHttps::shouldForce($host, false, ''), $host . ' should not redirect');
        }
    }

    public function testPrivateAndLinkLocalRangesAreExempt(): void
    {
        foreach (['10.0.0.5', '192.168.1.7', '172.16.0.9', '172.31.255.1', '169.254.10.2'] as $host) {
            $this->assertTrue(ForceHttps::isLocalHost($host), $host . ' should be local');
        }

        $this->assertFalse(ForceHttps::isLocalHost('172.32.0.1'));
        $this->assertFalse(ForceHttps::isLocalHost('8.8.8.8'));
    }

    public function testEmptyHostIsNotRedirected(): void
    {
        $this->assertTrue(ForceHttps::isLocalHost(''));
        $this->assertFalse(ForceHttps::shouldForce('', false, ''));
    }
}
