<?php

namespace App\Database\Seeds;

use App\Database\ViolationTypeCatalog;
use CodeIgniter\Database\Seeder;

class ViolationTypesSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        foreach (ViolationTypeCatalog::all() as $row) {
            $exists = $this->db->table('violation_types')
                ->where('violation_name', $row['violation_name'])
                ->countAllResults();

            if ($exists !== 0) {
                continue;
            }

            $row['created_at'] = $now;
            $row['updated_at'] = $now;

            $this->db->table('violation_types')->insert($row);
        }
    }
}
