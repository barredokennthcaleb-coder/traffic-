<?php

namespace App\Database\Migrations;

use App\Database\ViolationTypeCatalog;
use CodeIgniter\Database\Migration;

/**
 * Organize violation types by the sections of Kabankalan City Ordinance
 * No. 2023-006, Section 26, and add the ordinance rows that were missing.
 *
 * Existing rows keep their names, descriptions, points and status; only the
 * category/order and the fine (to match the ordinance) are refreshed.
 */
class AddCategoryToViolationTypes extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (!$this->db->fieldExists('category', 'violation_types')) {
            $this->forge->addColumn('violation_types', [
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                    'after'      => 'violation_name',
                ],
            ]);
        }

        if (!$this->db->fieldExists('sort_order', 'violation_types')) {
            $this->forge->addColumn('violation_types', [
                'sort_order' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                    'after'      => 'category',
                ],
            ]);
        }

        // Ordinance rows are full sentences and do not fit the old VARCHAR(100).
        $this->forge->modifyColumn('violation_types', [
            'violation_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
        ]);

        $now = date('Y-m-d H:i:s');

        foreach (ViolationTypeCatalog::all() as $row) {
            $existing = $this->db->table('violation_types')
                ->where('violation_name', $row['violation_name'])
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                $this->db->table('violation_types')
                    ->where('id', $existing['id'])
                    ->update([
                        'category'    => $row['category'],
                        'sort_order'  => $row['sort_order'],
                        'fine_amount' => $row['fine_amount'],
                        'points'      => $row['points'],
                        'updated_at'  => $now,
                    ]);

                continue;
            }

            $row['created_at'] = $now;
            $row['updated_at'] = $now;

            $this->db->table('violation_types')->insert($row);
        }

        // The original create-table migration seeded generic placeholders.
        // Drop the ones this catalog replaced, but only while no citation
        // still references them.
        $legacyNames = [
            'Speeding',
            'Running Red Light',
            'Illegal Parking',
            'Driving Without License',
            'Using Mobile While Driving',
            'Not Wearing Seatbelt',
            'Running Stop Sign',
        ];

        if ($this->db->fieldExists('violation_type_id', 'violations')) {
            foreach ($legacyNames as $legacyName) {
                $legacy = $this->db->table('violation_types')
                    ->where('violation_name', $legacyName)
                    ->get()
                    ->getRowArray();

                if ($legacy === null) {
                    continue;
                }

                $used = $this->db->table('violations')
                    ->where('violation_type_id', $legacy['id'])
                    ->countAllResults();

                if ($used === 0) {
                    $this->db->table('violation_types')->where('id', $legacy['id'])->delete();
                }
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        // Keep the rows and the widened name column: dropping them would lose
        // the ordinance list and could truncate existing names.
        if ($this->db->fieldExists('sort_order', 'violation_types')) {
            $this->forge->dropColumn('violation_types', 'sort_order');
        }

        if ($this->db->fieldExists('category', 'violation_types')) {
            $this->forge->dropColumn('violation_types', 'category');
        }
    }
}
