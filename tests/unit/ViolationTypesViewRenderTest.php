<?php

use App\Database\ViolationTypeCatalog;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ViolationTypesViewRenderTest extends CIUnitTestCase
{
    public function testAdminTableGroupsRowsByCategory(): void
    {
        session()->set(['role' => 'admin', 'username' => 'admin']);

        $html = service('renderer')->setData([
            'title'          => 'Violation Types',
            'categories'     => array_values(ViolationTypeCatalog::categories()),
            'violationTypes' => [
                [
                    'id'             => 1,
                    'violation_name' => 'Unlicensed Driver',
                    'description'    => 'No valid license',
                    'category'       => ViolationTypeCatalog::categories()['B'],
                    'sort_order'     => 1,
                    'fine_amount'    => 1000.00,
                    'points'         => 0,
                    'status'         => 'active',
                ],
                [
                    'id'             => 2,
                    'violation_name' => 'Parking within an intersection',
                    'description'    => 'Parking at an intersection',
                    'category'       => ViolationTypeCatalog::categories()['G'],
                    'sort_order'     => 1,
                    'fine_amount'    => 500.00,
                    'points'         => 0,
                    'status'         => 'active',
                ],
            ],
        ])->render('admin/violation_types/index');

        $this->assertMatchesRegularExpression('/violation-group-letter[^>]*>B</', $html);
        $this->assertMatchesRegularExpression('/violation-group-letter[^>]*>G</', $html);
        $this->assertStringContainsString('Violation related to Licenses', $html);
        $this->assertStringContainsString('Parking Violation', $html);
        $this->assertStringContainsString('data-group="' . esc(ViolationTypeCatalog::categories()['B'], 'attr') . '"', $html);
        $this->assertStringContainsString('name="category"', $html);
    }
}
