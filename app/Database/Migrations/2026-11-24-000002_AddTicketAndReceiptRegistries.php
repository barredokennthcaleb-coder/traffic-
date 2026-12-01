<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * One ticket (TCT) number and one Official Receipt (OR) number may be shared
 * by several rows in `violations` — each infraction is its own row. A UNIQUE
 * index on the violations table would therefore reject legitimate data.
 *
 * These small registries hold one row per *document* number. Their primary
 * keys give the database the final say when two officers/admins submit the
 * same number at the same instant; the existing application checks remain as
 * the friendly first line of defence.
 */
class AddTicketAndReceiptRegistries extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('ticket_registry')) {
            $this->forge->addField([
                'ticket_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => false,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('ticket_id', true);
            $this->forge->createTable('ticket_registry', true);
        }

        if (! $this->db->tableExists('receipt_registry')) {
            $this->forge->addField([
                'receipt_no' => [
                    'type'     => 'BIGINT',
                    'unsigned' => true,
                    'null'     => false,
                ],
                'ticket_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'null'       => false,
                ],
                'receipt_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 18,
                    'null'       => false,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('receipt_no', true);
            $this->forge->createTable('receipt_registry', true);
        }

        if (! $this->db->tableExists('violations')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // Backfill with de-duplicated values so a legacy duplicate cannot make
        // this migration fail. New writes are protected by the primary keys.
        $tickets = $this->db->table('violations')
            ->select('ticket_id')
            ->where('ticket_id IS NOT NULL', null, false)
            ->where("TRIM(ticket_id) <> ''", null, false)
            ->groupBy('ticket_id')
            ->get()
            ->getResultArray();

        foreach ($tickets as $row) {
            $ticketId = trim((string) ($row['ticket_id'] ?? ''));
            if ($ticketId === '') {
                continue;
            }
            if (! $this->db->table('ticket_registry')->where('ticket_id', $ticketId)->countAllResults()) {
                $this->db->table('ticket_registry')->insert([
                    'ticket_id'  => $ticketId,
                    'created_at' => $now,
                ]);
            }
        }

        $paid = $this->db->table('violations')
            ->select('ticket_id, receipt_number')
            ->where('status', 'Paid')
            ->where('receipt_number IS NOT NULL', null, false)
            ->where("TRIM(receipt_number) <> ''", null, false)
            ->get()
            ->getResultArray();

        $seen = [];
        foreach ($paid as $row) {
            $raw = trim((string) ($row['receipt_number'] ?? ''));
            if ($raw === '' || ! ctype_digit($raw) || (int) $raw < 1) {
                continue;
            }
            $number = (int) $raw;
            if (isset($seen[$number])) {
                continue;
            }
            $seen[$number] = true;

            if (! $this->db->table('receipt_registry')->where('receipt_no', $number)->countAllResults()) {
                $this->db->table('receipt_registry')->insert([
                    'receipt_no'     => $number,
                    'ticket_id'      => trim((string) ($row['ticket_id'] ?? '')),
                    'receipt_number' => $raw,
                    'created_at'     => $now,
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('receipt_registry')) {
            $this->forge->dropTable('receipt_registry', true);
        }
        if ($this->db->tableExists('ticket_registry')) {
            $this->forge->dropTable('ticket_registry', true);
        }
    }
}
