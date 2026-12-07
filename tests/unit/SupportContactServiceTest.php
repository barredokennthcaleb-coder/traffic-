<?php

namespace Tests\Unit;

use App\Libraries\SupportContactService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class SupportContactServiceTest extends CIUnitTestCase
{
    public function testOnlyAbsoluteHttpAndHttpsUrlsAreAccepted(): void
    {
        $this->assertTrue(SupportContactService::isHttpUrl('https://example.com/contact'));
        $this->assertTrue(SupportContactService::isHttpUrl('http://example.com/contact?from=login'));
        $this->assertFalse(SupportContactService::isHttpUrl('javascript:alert(1)'));
        $this->assertFalse(SupportContactService::isHttpUrl('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse(SupportContactService::isHttpUrl('//example.com/contact'));
        $this->assertFalse(SupportContactService::isHttpUrl('mailto:helpdesk@example.com'));
        $this->assertFalse(SupportContactService::isHttpUrl('https://exa mple.com/contact'));
        $this->assertSame('', SupportContactService::cleanHttpUrl('ftp://example.com/contact'));
    }
}
