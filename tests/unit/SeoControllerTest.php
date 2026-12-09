<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SeoControllerTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testSitemapUsesConfiguredBaseUrl(): void
    {
        $result = $this->get('sitemap.xml');

        $result->assertStatus(200);

        $body = $result->getBody();
        $this->assertStringContainsString(base_url('lookup'), $body);
        $this->assertStringContainsString(base_url('privacy'), $body);
        $this->assertStringContainsString(base_url('terms'), $body);
        $this->assertStringNotContainsString('YOUR-DOMAIN', $body);
    }

    public function testRobotsPointsAtSitemap(): void
    {
        $result = $this->get('robots.txt');

        $result->assertStatus(200);

        $body = $result->getBody();
        $this->assertStringContainsString('User-agent: *', $body);
        $this->assertStringContainsString('Sitemap: ' . base_url('sitemap.xml'), $body);
        $this->assertStringContainsString('Disallow: /dashboard', $body);
    }
}
