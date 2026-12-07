<?php

namespace App\Models;

use App\Libraries\ViolatorIdentity;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use RuntimeException;

/**
 * Violator-centred view over the existing violations table.
 *
 * One violator row is linked to many issued tickets (each ticket can contain
 * several infraction rows). Attempts, fines and balances are always calculated
 * from the linked tickets so they stay accurate after edits, cancellations and
 * payments.
 */
class ViolatorModel extends Model
{
    protected $table            = 'violators';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'identity_key',
        'license_key',
        'name_key',
        'plate_key',
        'license_number',
        'driver_name',
        'first_name',
        'middle_name',
        'last_name',
        'age',
        'address',
        'license_plate',
        'vehicle_type',
        'mtop_number',
        'owner_name',
        'profile_image',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Resolve the violator for an issued ticket, creating the record only when
     * no reliable match exists. A preferred violator id (selected from a
     * violator profile) always wins.
     */
    public function resolveForTicket(array $data, ?int $preferredId = null, ?string $ticketId = null): int
    {
        if ($preferredId !== null && $preferredId > 0) {
            $preferred = $this->find($preferredId);

            if ($preferred) {
                $this->updateSnapshot((int) $preferred['id'], $data);

                return (int) $preferred['id'];
            }
        }

        $licenseKey = ViolatorIdentity::licenseKey($data['license_number'] ?? null);
        $nameKey    = ViolatorIdentity::nameKey(
            $data['first_name'] ?? null,
            $data['last_name'] ?? null,
            $data['driver_name'] ?? null
        );
        $plateKey   = ViolatorIdentity::plateKey($data['license_plate'] ?? null);

        if ($licenseKey !== '') {
            $match = $this->where('license_key', $licenseKey)->orderBy('id', 'ASC')->first();

            if ($match) {
                $this->updateSnapshot((int) $match['id'], $data);

                return (int) $match['id'];
            }
        }

        if ($nameKey !== '' && $plateKey !== '') {
            $match = $this->where('name_key', $nameKey)
                ->where('plate_key', $plateKey)
                ->orderBy('id', 'ASC')
                ->first();

            if ($match) {
                $this->updateSnapshot((int) $match['id'], $data);

                return (int) $match['id'];
            }
        }

        // The officer may not know this person is already on file (no license
        // number typed, or a different plate for the same driver). A single
        // same-name record is the same violator, so the new ticket is filed
        // under their existing history instead of starting a duplicate.
        // Only a unique name match is accepted: two people who share a name
        // stay separate records, and a real plate that contradicts the record
        // on file means a different person (or a typo) we must not merge.
        if ($nameKey !== '') {
            $nameMatches = $this->where('name_key', $nameKey)
                ->orderBy('id', 'ASC')
                ->findAll(2);

            if (count($nameMatches) === 1) {
                $candidate        = $nameMatches[0];
                $candidatePlate   = ViolatorIdentity::plateKey($candidate['license_plate'] ?? null);
                $candidateLicense = (string) ($candidate['license_key'] ?? '');
                $platesAgree      = $plateKey === '' || $candidatePlate === '' || $candidatePlate === $plateKey;
                // Two different license numbers mean two different people who
                // happen to share a name.
                $licensesAgree    = $licenseKey === '' || $candidateLicense === '' || $candidateLicense === $licenseKey;

                if ($platesAgree && $licensesAgree) {
                    $this->updateSnapshot((int) $candidate['id'], $data);

                    return (int) $candidate['id'];
                }
            }
        }

        $identityKey = ViolatorIdentity::key($data, $ticketId);
        $snapshot    = $this->snapshotData($data);

        $existing = $this->where('identity_key', $identityKey)->first();

        if ($existing) {
            $this->updateSnapshot((int) $existing['id'], $data);

            return (int) $existing['id'];
        }

        $insert = array_merge($snapshot, [
            'identity_key' => $identityKey,
            'license_key'  => $licenseKey !== '' ? $licenseKey : null,
            'name_key'     => $nameKey !== '' ? $nameKey : null,
            'plate_key'    => $plateKey !== '' ? $plateKey : null,
        ]);

        try {
            if ($this->insert($insert)) {
                return (int) $this->getInsertID();
            }
        } catch (DatabaseException $e) {
            // A concurrent request may have created the same identity. Re-read it
            // instead of failing the citation with a database error.
        }

        $existing = $this->where('identity_key', $identityKey)->first();

        if ($existing) {
            return (int) $existing['id'];
        }

        throw new RuntimeException('Unable to create the violator record.');
    }

    /**
     * Keep the violator snapshot aligned with the latest ticket details.
     */
    public function updateSnapshot(int $violatorId, array $data): void
    {
        $violator = $this->find($violatorId);

        if (! $violator) {
            return;
        }

        $snapshot = $this->snapshotData($data, true);

        if (empty($snapshot)) {
            return;
        }

        $licenseKey = ViolatorIdentity::licenseKey($data['license_number'] ?? null);
        $nameKey    = ViolatorIdentity::nameKey(
            $data['first_name'] ?? null,
            $data['last_name'] ?? null,
            $data['driver_name'] ?? null
        );
        $plateKey   = ViolatorIdentity::plateKey($data['license_plate'] ?? null);

        if ($licenseKey !== '' && empty($violator['license_key'])) {
            $snapshot['license_key'] = $licenseKey;
        }

        if ($nameKey !== '' && empty($violator['name_key'])) {
            $snapshot['name_key'] = $nameKey;
        }

        if ($plateKey !== '' && empty($violator['plate_key'])) {
            $snapshot['plate_key'] = $plateKey;
        }

        // Upgrade a legacy name/plate identity when the license number becomes
        // available and no other violator already owns that license.
        if ($licenseKey !== '' && strpos((string) $violator['identity_key'], 'dl:') !== 0) {
            $newIdentity = 'dl:' . $licenseKey;
            $conflict    = $this->where('identity_key', $newIdentity)
                ->where('id !=', $violatorId)
                ->countAllResults();

            if ($conflict === 0) {
                $snapshot['identity_key'] = $newIdentity;
                $snapshot['license_key']  = $licenseKey;
            }
        }

        $this->update($violatorId, $snapshot);
    }

    /**
     * Ensure every infraction row on a ticket points at the same violator.
     */
    public function syncTicket(?string $ticketId, int $violatorId, array $data = []): void
    {
        if ($violatorId <= 0) {
            return;
        }

        if ($ticketId !== null && trim($ticketId) !== '') {
            $this->db->table('violations')
                ->where('ticket_id', trim($ticketId))
                ->update(['violator_id' => $violatorId]);
        }

        if (! empty($data)) {
            $this->updateSnapshot($violatorId, $data);
        }
    }

    public function pruneIfOrphan(int $violatorId): void
    {
        if ($violatorId <= 0) {
            return;
        }

        $tickets = $this->db->table('violations')
            ->where('violator_id', $violatorId)
            ->countAllResults();

        if ($tickets === 0) {
            $this->delete($violatorId);
        }
    }

    /**
     * Paginated violator list. The Pending and Paid chips are slices of the
     * same record: each sums and counts only the citations of that status, so
     * a person holding both kinds appears in both sections with only the
     * matching badge. "All" and "Cancelled" still read the whole standing.
     *
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, per_page: int, stats: array<string, mixed>}
     */
    public function getViolatorList(array $filters = [], int $perPage = 10, int $page = 1, ?int $officerId = null): array
    {
        $db       = $this->db;
        $where    = [];
        $having   = [];
        $params   = [];

        if ($officerId !== null && $officerId > 0) {
            // Scope the aggregated ticket rows themselves, not just the person
            // lookup. This keeps tickets, paid totals, balances, date and the
            // Recorded By value specific to the selected enforcer.
            $where[]  = 'COALESCE(vi.officer_id, vi.created_by) = ?';
            $params[] = $officerId;
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $like     = '%' . $search . '%';
            $where[]  = '(v.driver_name LIKE ? OR v.license_number LIKE ? OR v.license_plate LIKE ? OR v.address LIKE ? OR EXISTS (SELECT 1 FROM violations sv WHERE sv.violator_id = v.id AND sv.ticket_id LIKE ?))';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $status = trim((string) ($filters['status'] ?? ''));

        // The working list (Payment → All Violators) drops fully settled people
        // so collectors only see open accounts. A registry that is meant to hold
        // every apprehension ever recorded passes include_settled instead.
        $includeSettled = ! empty($filters['include_settled']);
        $hideSettled    = false;

        if ($status === 'Pending' || $status === 'Paid') {
            // Sections are slices of the same record, not mutually exclusive
            // buckets. Scope the joined citations to the chosen status so the
            // Pending view shows only unpaid tickets (and their amounts and
            // offenses) while the Paid view shows only settled ones. A driver
            // holding one of each therefore appears in BOTH sections, each time
            // with only the matching badge. The inner join already drops anyone
            // without a ticket of that status, so no HAVING clause is needed.
            $where[]  = 'vi.status = ?';
            $params[] = $status;
        } elseif ($status === 'Cancelled') {
            // A cancelled record is one where no live ticket is left, which is
            // exactly what the aggregate's overall_status already reports over
            // every linked citation. Keep that rule here: the cancelled chip is
            // about the person's whole standing, not a single void ticket.
            $having[] = "overall_status = ?";
            $params[] = 'Cancelled';
        } elseif (! $includeSettled) {
            // Working list: once every ticket of a violator is settled they drop
            // off the default view. Paid status filter brings them back.
            $hideSettled = true;
        }

        $attempts = trim((string) ($filters['attempts'] ?? ''));

        if ($attempts === '3plus') {
            // Cancelled tickets are void and must not push a violator into an
            // offense tier they no longer hold on their live record.
            $having[] = "COUNT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN vi.ticket_id END) >= 3";
        } elseif (in_array($attempts, ['1', '2'], true)) {
            $having[] = "COUNT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN vi.ticket_id END) = ?";
            $params[] = (int) $attempts;
        }

        $aggregateSelect = "
            v.id,
            v.identity_key,
            v.license_number,
            v.driver_name,
            v.first_name,
            v.middle_name,
            v.last_name,
            v.age,
            v.address,
            v.license_plate,
            v.owner_name,
            COALESCE(NULLIF(TRIM(v.vehicle_type), ''), (SELECT NULLIF(TRIM(v2.vehicle_type), '') FROM violations v2 WHERE v2.violator_id = v.id AND v2.status <> 'Cancelled' AND TRIM(COALESCE(v2.vehicle_type, '')) <> '' ORDER BY v2.violation_date DESC LIMIT 1)) AS vehicle_type,
            COALESCE(NULLIF(TRIM(v.mtop_number), ''), (SELECT NULLIF(TRIM(v2.mtop_number), '') FROM violations v2 WHERE v2.violator_id = v.id AND v2.status <> 'Cancelled' AND TRIM(COALESCE(v2.mtop_number, '')) <> '' ORDER BY v2.violation_date DESC LIMIT 1)) AS mtop_number,
            -- A cancelled citation is void, so it is not an apprehension on the
            -- live record of the driver. The ticket, offense and date figures
            -- below therefore read only the non-cancelled rows; the person is
            -- still counted once because the join remains ticket-based.
            COUNT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN vi.ticket_id END) AS attempt_count,
            -- Sanctions on the whole record, not on the slice this query was
            -- asked for. An enforcer filter narrows what the row shows, but the
            -- three-strike count is a fact about the driver and must not shrink
            -- just because the reader picked an officer; cancelled (void)
            -- citations are left out the way the lookup page leaves them out of
            -- its sanction badges.
            (SELECT COUNT(DISTINCT svi.ticket_id) FROM violations svi WHERE svi.violator_id = v.id AND svi.status <> 'Cancelled') AS sanction_ticket_count,
            COUNT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN vi.ticket_id END) AS active_ticket_count,
            COUNT(DISTINCT CASE WHEN vi.status = 'Cancelled' THEN vi.ticket_id END) AS cancelled_ticket_count,
            COUNT(DISTINCT CASE WHEN vi.status = 'Paid' THEN vi.ticket_id END) AS paid_ticket_count,
            COUNT(DISTINCT CASE WHEN vi.status = 'Pending' THEN vi.ticket_id END) AS pending_ticket_count,
            COALESCE(SUM(CASE WHEN vi.status <> 'Cancelled' THEN 1 ELSE 0 END), 0) AS infraction_count,
            COALESCE(SUM(CASE WHEN vi.status <> 'Cancelled' THEN vi.penalty_amount ELSE 0 END), 0) AS total_fines,
            COALESCE(SUM(CASE WHEN vi.status = 'Paid' THEN vi.penalty_amount ELSE 0 END), 0) AS total_paid,
            COALESCE(SUM(CASE WHEN vi.status = 'Pending' THEN vi.penalty_amount ELSE 0 END), 0) AS balance,
            MAX(CASE WHEN vi.status <> 'Cancelled' THEN vi.violation_date END) AS last_violation_at,
            -- The row states what the person was caught for, newest first, the
            -- same way the enforcer ledger does. Deduplicated when read, since
            -- GROUP_CONCAT cannot combine DISTINCT with an ORDER BY. Voided
            -- citations are excluded from the offense list as well.
            GROUP_CONCAT(CASE WHEN vi.status <> 'Cancelled' THEN vi.violation_type END ORDER BY vi.violation_date DESC, vi.id DESC SEPARATOR '||') AS violation_type_list,
            GROUP_CONCAT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.firstname, ''), ' ', COALESCE(u.lastname, ''), ' ', COALESCE(u.name_suffix, ''))), ''), u.username) END ORDER BY vi.violation_date DESC SEPARATOR ', ') AS officer_names,
            CASE
                WHEN SUM(CASE WHEN vi.status <> 'Cancelled' THEN 1 ELSE 0 END) = 0 THEN 'Cancelled'
                WHEN SUM(CASE WHEN vi.status = 'Pending' THEN 1 ELSE 0 END) > 0 THEN 'Pending'
                ELSE 'Paid'
            END AS overall_status
        ";

        // Group the citations per person; the WHERE clause above scopes every
        // count and sum to the selected status (and enforcer) before the
        // person-level totals are calculated. Only the Cancelled chip relies on
        // the unscoped overall_status in a HAVING clause.
        $baseSql = 'FROM violators v'
            . ' INNER JOIN violations vi ON vi.violator_id = v.id'
            . ' LEFT JOIN users u ON u.id = COALESCE(vi.officer_id, vi.created_by)';

        if ($where !== []) {
            $baseSql .= ' WHERE ' . implode(' AND ', $where);
        }

        $baseSql .= ' GROUP BY v.id';

        if ($having !== []) {
            $baseSql .= ' HAVING ' . implode(' AND ', $having);
        }

        // Counting and paging use the working list (settled violators removed);
        // the KPI statistics below keep reporting on the whole population.
        $rowBaseSql = $baseSql;

        if ($hideSettled) {
            $rowBaseSql .= ($having !== [] ? ' AND ' : ' HAVING ') . "overall_status <> 'Paid'";
        }

        $countRow = $db->query(
            'SELECT COUNT(*) AS total FROM (SELECT ' . $aggregateSelect . ' ' . $rowBaseSql . ') AS grouped',
            $params
        )->getRowArray();

        $total = (int) ($countRow['total'] ?? 0);

        $sort = trim((string) ($filters['sort'] ?? 'last'));
        $orderBy = match ($sort) {
            'name'     => 'v.driver_name ASC, v.id ASC',
            'balance'  => 'balance DESC, last_violation_at DESC',
            'attempts' => 'attempt_count DESC, last_violation_at DESC',
            default    => 'last_violation_at DESC, v.driver_name ASC',
        };

        $perPage = max(0, $perPage);
        $page    = max(1, $page);
        $sql     = 'SELECT ' . $aggregateSelect . ' ' . $rowBaseSql . ' ORDER BY ' . $orderBy;

        if ($perPage > 0) {
            $offset = ($page - 1) * $perPage;
            $sql .= ' LIMIT ' . $perPage . ' OFFSET ' . $offset;
        }

        $rows = $db->query($sql, $params)->getResultArray();

        foreach ($rows as &$row) {
            $row['id']               = (int) $row['id'];
            $row['attempt_count']    = (int) $row['attempt_count'];
            $row['sanction_ticket_count'] = (int) $row['sanction_ticket_count'];
            $row['paid_ticket_count'] = (int) ($row['paid_ticket_count'] ?? 0);
            $row['pending_ticket_count'] = (int) ($row['pending_ticket_count'] ?? 0);
            $row['active_ticket_count'] = (int) $row['active_ticket_count'];
            $row['cancelled_ticket_count'] = (int) $row['cancelled_ticket_count'];
            $row['infraction_count'] = (int) $row['infraction_count'];
            $row['total_fines']      = (float) $row['total_fines'];
            $row['total_paid']       = (float) $row['total_paid'];
            $row['balance']          = (float) $row['balance'];
            $row['officer_names']    = trim((string) ($row['officer_names'] ?? ''));
            $row['officers']         = array_values(array_filter(array_map(
                'trim',
                explode(',', $row['officer_names'])
            ), static fn ($name) => $name !== ''));
        }
        unset($row);

        $statsRow = $db->query(
            'SELECT COUNT(*) AS violators,
                    COALESCE(SUM(attempt_count), 0) AS attempts,
                    COALESCE(SUM(total_fines), 0) AS fines,
                    COALESCE(SUM(total_paid), 0) AS paid,
                    COALESCE(SUM(paid_ticket_count), 0) AS paid_tickets,
                    COALESCE(SUM(balance), 0) AS balance
             FROM (SELECT ' . $aggregateSelect . ' ' . $baseSql . ') AS stats',
            $params
        )->getRowArray();

        return [
            'rows'     => $rows,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
            'stats'    => [
                'violators'   => (int) ($statsRow['violators'] ?? 0),
                'attempts'    => (int) ($statsRow['attempts'] ?? 0),
                'fines'       => (float) ($statsRow['fines'] ?? 0),
                'paid'        => (float) ($statsRow['paid'] ?? 0),
                'paid_tickets' => (int) ($statsRow['paid_tickets'] ?? 0),
                'balance'     => (float) ($statsRow['balance'] ?? 0),
            ],
        ];
    }

    /**
     * Head-counts behind the ledger filter chips: everyone still on the working
     * list (not fully settled) and, among them, those with a pending ticket.
     *
     * @return array{active: int, pending: int}
     */
    public function statusCounts(): array
    {
        $row = $this->db->query(
            "SELECT
                COALESCE(SUM(CASE WHEN overall_status <> 'Paid' THEN 1 ELSE 0 END), 0) AS active_violators,
                COALESCE(SUM(CASE WHEN overall_status = 'Pending' THEN 1 ELSE 0 END), 0) AS pending_violators
             FROM (
                SELECT CASE
                    WHEN SUM(CASE WHEN status <> 'Cancelled' THEN 1 ELSE 0 END) = 0 THEN 'Cancelled'
                    WHEN SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) > 0 THEN 'Pending'
                    ELSE 'Paid'
                END AS overall_status
                FROM violations
                GROUP BY violator_id
             ) AS grouped"
        )->getRowArray();

        return [
            'active'  => (int) ($row['active_violators'] ?? 0),
            'pending' => (int) ($row['pending_violators'] ?? 0),
        ];
    }

    /**
     * Head-counts for the violator registry chips.
     *
     * Counts follow the same slices the list shows: Pending is everyone with at
     * least one unpaid ticket, Paid is everyone with at least one settled
     * ticket, and a person holding both is counted in both. All counts each
     * person once (linked violators with at least one citation) and Cancelled
     * means no live ticket is left. Pending and Paid may therefore overlap and
     * need not add up to All.
     *
     * @return array{all: int, pending: int, paid: int, cancelled: int}
     */
    public function directoryCounts(?int $officerId = null): array
    {
        $officerFilter = $officerId !== null && $officerId > 0 ? ' AND COALESCE(vi.officer_id, vi.created_by) = ?' : '';
        $params        = $officerFilter !== '' ? [$officerId] : [];

        $row = $this->db->query(
            "SELECT
                COUNT(*) AS all_count,
                COALESCE(SUM(CASE WHEN pending_tickets > 0 THEN 1 ELSE 0 END), 0) AS pending_count,
                COALESCE(SUM(CASE WHEN paid_tickets > 0 THEN 1 ELSE 0 END), 0) AS paid_count,
                COALESCE(SUM(CASE WHEN active_tickets = 0 THEN 1 ELSE 0 END), 0) AS cancelled_count
             FROM (
                SELECT
                    COUNT(DISTINCT CASE WHEN vi.status = 'Pending' THEN vi.ticket_id END) AS pending_tickets,
                    COUNT(DISTINCT CASE WHEN vi.status = 'Paid' THEN vi.ticket_id END) AS paid_tickets,
                    COUNT(DISTINCT CASE WHEN vi.status <> 'Cancelled' THEN vi.ticket_id END) AS active_tickets
                FROM violations vi
                INNER JOIN violators v ON v.id = vi.violator_id
                WHERE vi.violator_id IS NOT NULL{$officerFilter}
                GROUP BY vi.violator_id
             ) AS grouped",
            $params
        )->getRowArray();

        return [
            'all'       => (int) ($row['all_count'] ?? 0),
            'pending'   => (int) ($row['pending_count'] ?? 0),
            'paid'      => (int) ($row['paid_count'] ?? 0),
            'cancelled' => (int) ($row['cancelled_count'] ?? 0),
        ];
    }

    /**
     * Full violator dossier: profile, summary and ticket history.
     *
     * When $includeCancelled is false the dossier presents only live citations:
     * cancelled tickets are void, so they are not shown as apprehensions,
     * offenses or associated vehicles. The rows stay in the violations table
     * for audit, and the caller can still see cancelled_ticket_count in the
     * summary to explain a record whose every citation was voided.
     */
    public function getProfile(int $violatorId, bool $includeCancelled = true): ?array
    {
        $violator = $this->find($violatorId);

        if (! $violator) {
            return null;
        }

        // The unit is captured on the citation, so a record logged before the
        // vehicle field existed still carries its plate and MTOP on the ticket.
        // Fill the snapshot gaps from the newest citation that has them, which
        // lets the dossier name the tricycle and its MTOP number. When voided
        // citations are left off the dossier they cannot supply that vehicle
        // either.
        $liveOnly = $includeCancelled ? '' : " AND status <> 'Cancelled'";
        $vehicle  = $this->db->query(
            "SELECT
                (SELECT vehicle_type FROM violations WHERE violator_id = ?{$liveOnly} AND TRIM(COALESCE(vehicle_type, '')) <> '' ORDER BY violation_date DESC, id DESC LIMIT 1) AS vehicle_type,
                (SELECT mtop_number FROM violations WHERE violator_id = ?{$liveOnly} AND TRIM(COALESCE(mtop_number, '')) <> '' ORDER BY violation_date DESC, id DESC LIMIT 1) AS mtop_number",
            [$violatorId, $violatorId]
        )->getRowArray();

        if ($vehicle) {
            if (trim((string) ($violator['vehicle_type'] ?? '')) === '') {
                $violator['vehicle_type'] = (string) ($vehicle['vehicle_type'] ?? '');
            }

            if (trim((string) ($violator['mtop_number'] ?? '')) === '') {
                $violator['mtop_number'] = (string) ($vehicle['mtop_number'] ?? '');
            }
        }

        $summary = $this->db->query(
            "SELECT
                COUNT(DISTINCT ticket_id) AS attempt_count,
                COUNT(DISTINCT CASE WHEN status <> 'Cancelled' THEN ticket_id END) AS active_ticket_count,
                COUNT(DISTINCT CASE WHEN status = 'Cancelled' THEN ticket_id END) AS cancelled_ticket_count,
                COUNT(DISTINCT CASE WHEN status = 'Pending' THEN ticket_id END) AS pending_ticket_count,
                COUNT(DISTINCT CASE WHEN status = 'Paid' THEN ticket_id END) AS paid_ticket_count,
                COUNT(*) AS infraction_count,
                COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN penalty_amount ELSE 0 END), 0) AS total_fines,
                COALESCE(SUM(CASE WHEN status = 'Paid' THEN penalty_amount ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN status = 'Pending' THEN penalty_amount ELSE 0 END), 0) AS balance,
                MAX(violation_date) AS last_violation_at
             FROM violations
             WHERE violator_id = ?",
            [$violatorId]
        )->getRowArray();

        $summary = $summary ?: [];
        $summary['attempt_count']        = (int) ($summary['attempt_count'] ?? 0);
        $summary['active_ticket_count']  = (int) ($summary['active_ticket_count'] ?? 0);
        $summary['cancelled_ticket_count'] = (int) ($summary['cancelled_ticket_count'] ?? 0);
        $summary['pending_ticket_count'] = (int) ($summary['pending_ticket_count'] ?? 0);
        $summary['paid_ticket_count']    = (int) ($summary['paid_ticket_count'] ?? 0);
        $summary['infraction_count']     = (int) ($summary['infraction_count'] ?? 0);
        $summary['total_fines']          = (float) ($summary['total_fines'] ?? 0);
        $summary['total_paid']           = (float) ($summary['total_paid'] ?? 0);
        $summary['balance']              = (float) ($summary['balance'] ?? 0);
        $summary['overall_status']       = $this->overallStatus($summary);

        $rows = $this->db->query(
            "SELECT vi.*,
                    u.username AS officer_username,
                    " . ViolatorRecord::officerNameSql('u') . " AS officer_fullname
             FROM violations vi
             LEFT JOIN users u ON u.id = COALESCE(vi.officer_id, vi.created_by)
             WHERE vi.violator_id = ?
             ORDER BY vi.violation_date DESC, vi.id ASC",
            [$violatorId]
        )->getResultArray();

        // Every citation the person ever received stays on the dossier, settled
        // ones included: paying a fine clears the balance, it does not erase the
        // apprehension from the record. The ticket then shows as Paid with its
        // receipt and payment date, which is the history the administrator's
        // Payment History refers back to.
        if (! $includeCancelled) {
            // Cancelled citations are void, not prior apprehensions. Leaving
            // them out here also keeps the offense badge, the ticket count and
            // the associated vehicles aligned with what the profile actually
            // lists.
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (string) ($row['status'] ?? '') !== 'Cancelled'
            ));
        }

        $tickets  = $this->groupTickets($rows);
        $vehicles = $this->collectVehicles($rows);

        if (! $includeCancelled) {
            // The banner and the list below must read the same live rows: the
            // individual violator's standing is Pending when at least one live
            // ticket is unpaid, not because a cancelled ticket was counted.
            $liveDates = array_values(array_filter(array_map(
                static fn (array $row): string => trim((string) ($row['violation_date'] ?? '')),
                $rows
            )));

            $summary['attempt_count']        = count($tickets);
            $summary['active_ticket_count']  = count($tickets);
            $summary['infraction_count']     = count($rows);
            $summary['last_violation_at']    = $liveDates === [] ? null : max($liveDates);
            $summary['overall_status']       = $this->overallStatus($summary);
        }

        return [
            'violator' => $violator,
            'summary'  => $summary,
            'tickets'  => $tickets,
            'vehicles' => $vehicles,
        ];
    }

    /**
     * Everything known about a violator for the record form: the person's own
     * details plus the vehicle/owner fields, which live on the citations.
     */
    public function getForPrefill(int $violatorId): ?array
    {
        $violator = $this->find($violatorId);

        if (! $violator) {
            return null;
        }

        $lastTicket = $this->db->table('violations')
            ->select('mtop_number, vehicle_type, owner_name, owner_address, license_plate, age')
            ->where('violator_id', $violatorId)
            ->orderBy('violation_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($lastTicket) {
            $violator['mtop_number']   = (string) ($lastTicket['mtop_number'] ?? '');
            $violator['owner_address'] = (string) ($lastTicket['owner_address'] ?? '');

            if (trim((string) ($violator['vehicle_type'] ?? '')) === '') {
                $violator['vehicle_type'] = (string) ($lastTicket['vehicle_type'] ?? '');
            }

            if (trim((string) ($violator['owner_name'] ?? '')) === '') {
                $violator['owner_name'] = (string) ($lastTicket['owner_name'] ?? '');
            }
        }

        return $violator;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function groupTickets(array $rows): array
    {
        $tickets = [];

        foreach ($rows as $row) {
            $ticketId = trim((string) ($row['ticket_id'] ?? ''));
            $key      = $ticketId !== '' ? $ticketId : 'ID-' . (int) $row['id'];

            if (! isset($tickets[$key])) {
                $tickets[$key] = [
                    'id'             => (int) $row['id'],
                    'ticket_id'      => $ticketId !== '' ? tct_display_ticket_id($ticketId) : 'N/A',
                    'violation_date' => $row['violation_date'] ?? null,
                    'location'       => trim((string) ($row['location'] ?? '')),
                    'officer_name'   => trim((string) ($row['officer_fullname'] ?? '')) ?: ($row['officer_username'] ?? ''),
                    'receipt_number' => '',
                    'payment_method' => '',
                    'paid_date'      => '',
                    'notes'          => trim((string) ($row['notes'] ?? '')),
                    'violations'     => [],
                    'total_amount'   => 0.0,
                    'paid_amount'    => 0.0,
                    'balance'        => 0.0,
                    'statuses'       => [],
                ];
            }

            $amount = (float) ($row['penalty_amount'] ?? 0);

            $tickets[$key]['violations'][] = [
                'id'              => (int) $row['id'],
                'type'            => (string) ($row['violation_type'] ?? 'Traffic Infraction'),
                'amount'          => $amount,
                'status'          => (string) ($row['status'] ?? 'Pending'),
                'violation_date'  => $row['violation_date'] ?? null,
            ];
            $tickets[$key]['total_amount'] += $amount;
            $tickets[$key]['statuses'][]   = (string) ($row['status'] ?? 'Pending');

            if (! empty($row['receipt_number'])) {
                $tickets[$key]['receipt_number'] = (string) $row['receipt_number'];
            }

            if (! empty($row['payment_method'])) {
                $tickets[$key]['payment_method'] = (string) $row['payment_method'];
            }

            if (! empty($row['paid_date'])) {
                $tickets[$key]['paid_date'] = (string) $row['paid_date'];
            }

            if (strtotime((string) ($row['violation_date'] ?? '')) > strtotime((string) ($tickets[$key]['violation_date'] ?? ''))) {
                $tickets[$key]['violation_date'] = $row['violation_date'];
            }

            if ($tickets[$key]['location'] === '' && ! empty($row['location'])) {
                $tickets[$key]['location'] = (string) $row['location'];
            }
        }

        foreach ($tickets as &$ticket) {
            $statuses = array_values(array_unique($ticket['statuses']));

            if ($statuses === ['Cancelled']) {
                $status = 'Cancelled';
            } elseif (in_array('Pending', $statuses, true) || $statuses === []) {
                $status = 'Pending';
            } elseif (in_array('Paid', $statuses, true)) {
                $status = 'Paid';
            } else {
                $status = 'Pending';
            }

            $ticket['status'] = $status;
            unset($ticket['statuses']);

            if ($status === 'Paid') {
                $ticket['paid_amount'] = $ticket['total_amount'];
                $ticket['balance']     = 0.0;
            } elseif ($status === 'Pending') {
                $ticket['paid_amount'] = 0.0;
                $ticket['balance']     = $ticket['total_amount'];
            } else {
                $ticket['paid_amount'] = 0.0;
                $ticket['balance']     = 0.0;
            }
        }
        unset($ticket);

        $tickets = array_values($tickets);

        usort($tickets, static function (array $a, array $b): int {
            return strtotime((string) ($b['violation_date'] ?? '0')) <=> strtotime((string) ($a['violation_date'] ?? '0'));
        });

        return $tickets;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array{plate: string, count: int, last_seen: string}>
     */
    private function collectVehicles(array $rows): array
    {
        $vehicles = [];

        foreach ($rows as $row) {
            $plate = ViolatorIdentity::clean($row['license_plate'] ?? '');

            if ($plate === '' || ViolatorIdentity::isPlaceholder($plate)) {
                continue;
            }

            $key = ViolatorIdentity::plateKey($plate);

            if (! isset($vehicles[$key])) {
                $vehicles[$key] = ['plate' => strtoupper($plate), 'count' => 0, 'last_seen' => ''];
            }

            $vehicles[$key]['count']++;

            if (strtotime((string) ($row['violation_date'] ?? '')) > strtotime((string) $vehicles[$key]['last_seen'])) {
                $vehicles[$key]['last_seen'] = (string) ($row['violation_date'] ?? '');
            }
        }

        $vehicles = array_values($vehicles);

        usort($vehicles, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

        return $vehicles;
    }

    private function overallStatus(array $summary): string
    {
        $attempts  = (int) ($summary['attempt_count'] ?? 0);
        $cancelled = (int) ($summary['cancelled_ticket_count'] ?? 0);

        if ($attempts === 0 && $cancelled === 0) {
            return 'No Records';
        }

        if (($summary['active_ticket_count'] ?? 0) === 0) {
            return 'Cancelled';
        }

        // The person is pending when at least one of their live tickets is
        // unpaid — one standing per violator, not one status per amount.
        if (isset($summary['pending_ticket_count'])) {
            return ((int) $summary['pending_ticket_count']) > 0 ? 'Pending' : 'Paid';
        }

        return ($summary['balance'] ?? 0) > 0 ? 'Pending' : 'Paid';
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotData(array $data, bool $onlyFilled = false): array
    {
        $snapshot = [
            'driver_name'    => ViolatorIdentity::clean($data['driver_name'] ?? ''),
            'first_name'     => ViolatorIdentity::clean($data['first_name'] ?? ''),
            'middle_name'    => ViolatorIdentity::clean($data['middle_name'] ?? ''),
            'last_name'      => ViolatorIdentity::clean($data['last_name'] ?? ''),
            'age'            => isset($data['age']) && $data['age'] !== '' ? (int) $data['age'] : null,
            'address'        => ViolatorIdentity::clean($data['address'] ?? ''),
            'license_number' => ViolatorIdentity::clean($data['license_number'] ?? ''),
            'license_plate'  => strtoupper(ViolatorIdentity::clean($data['license_plate'] ?? '')),
            'owner_name'     => ViolatorIdentity::clean($data['owner_name'] ?? ''),
        ];

        // The vehicle the person was driving, kept on their snapshot so the
        // ledger can show it (and its MTOP number) without reloading tickets.
        // Guarded because older databases (and the historical backfill migration,
        // which runs before these columns are added) may not have them yet.
        if ($this->db->fieldExists('vehicle_type', 'violators')) {
            $snapshot['vehicle_type'] = ViolatorIdentity::clean($data['vehicle_type'] ?? '');
        }

        if ($this->db->fieldExists('mtop_number', 'violators')) {
            $snapshot['mtop_number'] = ViolatorIdentity::clean($data['mtop_number'] ?? '');
        }

        if (! $snapshot['driver_name']) {
            $snapshot['driver_name'] = trim(implode(' ', array_filter([
                $snapshot['first_name'],
                $snapshot['middle_name'],
                $snapshot['last_name'],
            ])));
        }

        if ($onlyFilled) {
            return array_filter($snapshot, static function ($value): bool {
                return $value !== null && $value !== '';
            });
        }

        return $snapshot;
    }
}
