<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Indexes used by the administrator review queue and its notifications.
 *
 * The queue orders pending requests by requested_at and searches across the
 * joined account columns, so a status+requested_at index keeps the first page
 * cheap as the audit trail grows. Notifications and the public contact card
 * also look up active administrators by role and status.
 *
 * Additive only: no data is rewritten and no columns change.
 */
class AddPasswordRequestQueueIndexes extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('password_reset_requests')) {
            $indexes = $this->db->getIndexData('password_reset_requests');

            if (! isset($indexes['idx_pwd_reset_status_requested'])) {
                $this->forge->addKey(
                    ['status', 'requested_at'],
                    false,
                    false,
                    'idx_pwd_reset_status_requested'
                );
                $this->forge->processIndexes('password_reset_requests');
            }
        }

        if ($this->db->tableExists('users')) {
            $indexes = $this->db->getIndexData('users');

            if (! isset($indexes['idx_users_role_status'])) {
                $this->forge->addKey(
                    ['role', 'status'],
                    false,
                    false,
                    'idx_users_role_status'
                );
                $this->forge->processIndexes('users');
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('password_reset_requests')) {
            $this->forge->dropKey('password_reset_requests', 'idx_pwd_reset_status_requested');
        }

        if ($this->db->tableExists('users')) {
            $this->forge->dropKey('users', 'idx_users_role_status');
        }
    }
}
