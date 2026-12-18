<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Make the series table the trustworthy source of the printed OR: at most one
 * Active booklet at the database level, an actor trail, and DB-assigned ids.
 */
class HardenOrSeries extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('orcr_sequences')) {
            return;
        }

        $missing = [];
        foreach ([
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
        ] as $name => $definition) {
            if (! $this->db->fieldExists($name, 'orcr_sequences')) {
                $missing[$name] = $definition;
            }
        }
        if ($missing !== []) {
            $this->forge->addColumn('orcr_sequences', $missing);
        }

        // Duplicate Active rows would block the unique key. The Cashier has
        // always issued from the oldest Active row, so keep that one.
        $duplicates = $this->db->query(
            'SELECT id FROM orcr_sequences WHERE status = ? AND id > (SELECT MIN(id) FROM orcr_sequences WHERE status = ?)',
            ['Active', 'Active']
        )->getResultArray();
        if ($duplicates !== []) {
            $this->db->table('orcr_sequences')
                ->whereIn('id', array_column($duplicates, 'id'))
                ->update(['status' => 'Closed', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // A stored flag plus a unique key allows at most one Active row without
        // a trigger; NULLs are exempt, so closed/exhausted rows do not collide.
        if (! $this->db->fieldExists('active_flag', 'orcr_sequences')) {
            $this->db->query("ALTER TABLE orcr_sequences ADD COLUMN active_flag TINYINT AS (IF(status = 'Active', 1, NULL)) STORED");
            $this->db->query('ALTER TABLE orcr_sequences ADD UNIQUE KEY orcr_sequences_one_active (active_flag)');
        }

        // Let the database assign ids instead of the app's MAX(id)+1, which
        // could collide when two admins add a booklet at the same moment.
        $this->db->query('ALTER TABLE orcr_sequences MODIFY id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down()
    {
        if (! $this->db->tableExists('orcr_sequences')) {
            return;
        }

        if ($this->db->fieldExists('active_flag', 'orcr_sequences')) {
            $this->db->query('ALTER TABLE orcr_sequences DROP INDEX orcr_sequences_one_active');
            $this->forge->dropColumn('orcr_sequences', 'active_flag');
        }

        foreach (['created_by', 'updated_by'] as $column) {
            if ($this->db->fieldExists($column, 'orcr_sequences')) {
                $this->forge->dropColumn('orcr_sequences', $column);
            }
        }

        // shortcut: id stays SMALLINT AUTO_INCREMENT on rollback because TINYINT
        // could truncate existing ids above 255.
    }
}
