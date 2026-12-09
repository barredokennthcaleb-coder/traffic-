<?php

use App\Database\ViolationTypeCatalog;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ViolationTypeCatalogTest extends CIUnitTestCase
{
    public function testCatalogIsUniqueAndCoversEverySection(): void
    {
        $rows       = ViolationTypeCatalog::all();
        $names      = array_column($rows, 'violation_name');
        $categories = array_values(ViolationTypeCatalog::categories());

        $this->assertCount(44, $rows);
        $this->assertSame($names, array_values(array_unique($names)));
        $this->assertSame($categories, array_values(array_unique(array_column($rows, 'category'))));

        foreach ($rows as $row) {
            $this->assertLessThanOrEqual(255, strlen($row['violation_name']));
            $this->assertGreaterThan(0, $row['fine_amount']);
            $this->assertGreaterThan(0, $row['sort_order']);
        }
    }
}
