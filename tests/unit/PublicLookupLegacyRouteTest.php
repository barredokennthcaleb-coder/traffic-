<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class PublicLookupLegacyRouteTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testLegacyOfficerPublicSearchRedirectsToLookup(): void
    {
        $result = $this->get('officer/violations/public');

        $result->assertStatus(302);
        $result->assertRedirectTo(base_url('lookup'));
    }
}
