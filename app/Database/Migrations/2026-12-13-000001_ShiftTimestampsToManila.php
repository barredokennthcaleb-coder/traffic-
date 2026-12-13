<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The app used to run on UTC while the office works in Philippine time, so
 * every system timestamp (payments, audit stamps, expiries) was written eight
 * hours behind. The app now runs on Asia/Manila; this shifts the existing
 * stamps forward once.
 *
 * violations.violation_date is deliberately excluded: it has always held the
 * wall-clock time the enforcer entered on the citation, not a UTC stamp.
 * DATE columns such as users.birthdate and inspections.inspection_date are
 * local dates already and are untouched.
 */
class ShiftTimestampsToManila extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private array $columns = [
        'email_delivery_settings' => ['created_at', 'last_tested_at', 'updated_at'],
        'inspections'             => ['created_at', 'deleted_at', 'updated_at'],
        'notification_events'     => ['created_at', 'first_seen_at', 'last_seen_at', 'updated_at'],
        'orcr_sequences'          => ['updated_at'],
        'password_reset_requests' => [
            'approved_at', 'archived_at', 'code_expires_at', 'code_sent_at',
            'completed_at', 'created_at', 'expires_at', 'requested_at',
            'updated_at', 'verified_at',
        ],
        'payments'                => ['created_at', 'payment_date', 'updated_at'],
        'receipt_registry'        => ['created_at'],
        'remember_tokens'         => ['created_at', 'expires_at', 'updated_at'],
        'support_contact_settings' => ['created_at', 'updated_at'],
        'tct_released_numbers'    => ['released_at'],
        'tct_sequences'           => ['updated_at'],
        'ticket_registry'         => ['created_at'],
        'users'                   => [
            'backup_password_set_at', 'break_started_at', 'created_at',
            'google_link_expires_at', 'google_linked_at', 'recovery_code_expires_at',
            'recovery_code_set_at', 'updated_at',
        ],
        'violations'              => ['created_at', 'paid_date', 'updated_at'],
        'violation_types'         => ['created_at', 'updated_at'],
        'violators'               => ['created_at', 'updated_at'],
    ];

    public function up()
    {
        $db = $this->db;
        $db->transBegin();

        try {
            foreach ($this->columns as $table => $columns) {
                if (! $db->tableExists($table)) {
                    continue;
                }

                foreach ($columns as $column) {
                    if (! $db->fieldExists($column, $table)) {
                        continue;
                    }

                    $identifier = $db->protectIdentifiers($column);
                    $db->query(
                        'UPDATE ' . $db->protectIdentifiers($table)
                        . ' SET ' . $identifier . ' = ' . $this->plusEightHours($identifier)
                        . ' WHERE ' . $identifier . ' IS NOT NULL'
                    );
                }
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Could not shift the existing timestamps to Manila time.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }
    }

    public function down()
    {
        // Intentional no-op: subtracting eight hours could double-shift data
        // that has already been written in Manila time after the switch.
    }

    private function plusEightHours(string $column): string
    {
        return match (true) {
            strcasecmp($this->db->DBDriver, 'MySQLi') === 0 => 'DATE_ADD(' . $column . ', INTERVAL 8 HOUR)',
            in_array($this->db->DBDriver, ['Postgre', 'PostgreSQL'], true) => $column . " + INTERVAL '8 hours'",
            default => "datetime(" . $column . ", '+8 hours')",
        };
    }
}
