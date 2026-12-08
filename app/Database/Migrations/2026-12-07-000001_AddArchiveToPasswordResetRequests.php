<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Soft-delete support for the password request history.
 *
 * "Deleting" a history row archives it instead of removing it: the audit
 * trail stays intact in the database, but the row disappears from the
 * administrator's request history. Pending requests are never archived; they
 * must be approved, declined, or expired first.
 *
 * Additive only: existing rows keep running with archived_at = NULL.
 */
class AddArchiveToPasswordResetRequests extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('password_reset_requests')) {
            return;
        }

        if (! $this->db->fieldExists('archived_at', 'password_reset_requests')) {
            $this->forge->addColumn('password_reset_requests', [
                'archived_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }

        if (! $this->db->fieldExists('archived_by', 'password_reset_requests')) {
            $this->forge->addColumn('password_reset_requests', [
                'archived_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        }

        $indexes = $this->db->getIndexData('password_reset_requests');

        if (! isset($indexes['idx_pwd_reset_archived'])) {
            $this->forge->addKey(
                ['archived_at', 'status', 'requested_at'],
                false,
                false,
                'idx_pwd_reset_archived'
            );
            $this->forge->processIndexes('password_reset_requests');
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if (! $this->db->tableExists('password_reset_requests')) {
            return;
        }

        if ($this->db->fieldExists('archived_at', 'password_reset_requests')) {
            $this->forge->dropKey('password_reset_requests', 'idx_pwd_reset_archived');
        }

        if ($this->db->fieldExists('archived_by', 'password_reset_requests')) {
            $this->forge->dropColumn('password_reset_requests', 'archived_by');
        }

        if ($this->db->fieldExists('archived_at', 'password_reset_requests')) {
            $this->forge->dropColumn('password_reset_requests', 'archived_at');
        }
    }
}
