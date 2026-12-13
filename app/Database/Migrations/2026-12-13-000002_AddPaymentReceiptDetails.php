<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Keeps the collector e-signature on the account and stores the receipt header
 * (collector, payment method, total) on the OR registry.
 *
 * One OR can now cover several tickets, so the receipt-level details live in
 * `receipt_registry` instead of being repeated per violation row. The legacy
 * wet-signed photo columns are kept so existing evidence is never dropped.
 */
class AddPaymentReceiptDetails extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('users') && ! $this->db->fieldExists('signature_image', 'users')) {
            $this->forge->addColumn('users', [
                'signature_image' => [
                    'type' => 'MEDIUMTEXT',
                    'null' => true,
                ],
            ]);
        }

        if (! $this->db->tableExists('receipt_registry')) {
            return;
        }

        $columns = [
            'collector_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'collector_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'collector_signature' => [
                'type' => 'MEDIUMTEXT',
                'null' => true,
            ],
            'payment_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'null'       => true,
            ],
            'remarks' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'paid_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'wet_signed_image' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'wet_signed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ];

        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'receipt_registry')) {
                $this->forge->addColumn('receipt_registry', [$name => $definition]);
            }
        }

        // Receipt lookups use receipt_number; paid_at stays for audit queries.
        $this->addIndex('receipt_registry', 'receipt_registry_receipt_number', ['receipt_number']);
        $this->addIndex('receipt_registry', 'receipt_registry_paid_at', ['paid_at']);
    }

    public function down()
    {
        // Collected signatures and wet-signed proof photos are audit evidence.
        // Keep them even when the feature is rolled back in code.
    }

    private function addIndex(string $table, string $name, array $columns): void
    {
        if (strcasecmp($this->db->DBDriver, 'MySQLi') !== 0) {
            return;
        }

        $existing = $this->db->query('SHOW INDEX FROM `' . $table . '`')->getResultArray();
        foreach ($existing as $row) {
            if (($row['Key_name'] ?? '') === $name) {
                return;
            }
        }

        $this->db->query(
            'ALTER TABLE `' . $table . '` ADD INDEX `' . $name . '` (`'
            . implode('`, `', $columns) . '`)'
        );
    }
}
