<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Turn the single OR counter into the booklet/series table the Cashier manages.
 * The old id=1 row becomes the legacy series so numbering keeps working.
 */
class AddOrSeriesToOrcrSequences extends Migration
{
    private array $columns = [
        'letter' => [
            'type'       => 'VARCHAR',
            'constraint' => 6,
            'null'       => true,
        ],
        'start_number' => [
            'type'    => 'BIGINT',
            'unsigned' => true,
            'null'    => true,
            'default' => 1,
        ],
        'end_number' => [
            'type'    => 'BIGINT',
            'unsigned' => true,
            'null'    => true,
            'default' => 999999999,
        ],
        'status' => [
            'type'       => 'VARCHAR',
            'constraint' => 20,
            'null'       => true,
            'default'    => 'Active',
        ],
        'remarks' => [
            'type'       => 'VARCHAR',
            'constraint' => 255,
            'null'       => true,
        ],
        'created_at' => [
            'type' => 'DATETIME',
            'null' => true,
        ],
    ];

    public function up()
    {
        if (! $this->db->tableExists('orcr_sequences')) {
            return;
        }

        $missing = [];
        foreach ($this->columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'orcr_sequences')) {
                $missing[$name] = $definition;
            }
        }
        if ($missing !== []) {
            $this->forge->addColumn('orcr_sequences', $missing);
        }

        $row = $this->db->table('orcr_sequences')->where('id', 1)->get()->getRowArray();
        if (! $row) {
            return;
        }

        $this->db->table('orcr_sequences')->where('id', 1)->update([
            'letter'       => $row['letter'] ?? '',
            'start_number' => $row['start_number'] ?? 1,
            'end_number'   => $row['end_number'] ?? max(999999999, (int) ($row['last_number'] ?? 0)),
            'status'       => trim((string) ($row['status'] ?? '')) !== '' ? $row['status'] : 'Active',
            'created_at'   => $row['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        if (! $this->db->tableExists('orcr_sequences')) {
            return;
        }

        foreach (array_keys($this->columns) as $name) {
            if ($this->db->fieldExists($name, 'orcr_sequences')) {
                $this->forge->dropColumn('orcr_sequences', $name);
            }
        }
    }
}
