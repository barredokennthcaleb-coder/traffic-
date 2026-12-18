<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ViolationTypeModel;
use App\Models\ViolatorModel;
use App\Models\ViolatorRecord;

class PenaltyController extends BaseController
{
    protected $violationRecord;
    protected $violatorModel;

    public function __construct()
    {
        $this->violationRecord = new ViolatorRecord();
        $this->violatorModel   = new ViolatorModel();
    }

    public function index()
    {
        // Pending-payment CRUD now lives in Cashier; keep old links working.
        return redirect()->to(base_url('cashier/pending'));
    }

    /**
     * Pending payments inside Cashier: search, list, view and delete.
     */
    public function cashierPending()
    {
        $keyword = trim((string) ($this->request->getGet('q') ?? ''));

        $query = $this->violationRecord
            ->select('violations.*, ' . ViolatorRecord::officerNameSql() . ' as officer_name, GROUP_CONCAT(CONCAT(violation_type, \'::\', penalty_amount) SEPARATOR \'||\') as concatenated_violations, SUM(penalty_amount) as total_penalty_sum, SUM(points) as total_points_sum')
            ->join('users', 'users.id = violations.officer_id', 'left')
            ->where('violations.status', 'Pending');

        if ($keyword !== '') {
            // The counter types the printed TCT number, sometimes with "TCT-".
            $ticketTerm = preg_replace('/^\s*TCT[-\s]*/i', '', $keyword);
            $query->groupStart()
                ->like('violations.ticket_id', $ticketTerm)
                ->orLike('violations.driver_name', $keyword)
                ->orLike('violations.first_name', $keyword)
                ->orLike('violations.last_name', $keyword)
                ->orLike('violations.license_plate', $keyword)
                ->orLike('violations.license_number', $keyword)
                ->groupEnd();
        }

        $data = [
            'title' => 'Pending Payments',
            'pending_violations' => $query
                ->groupBy('violations.ticket_id')
                ->orderBy('violations.violation_date', 'DESC')
                ->paginate(10, 'penalties'),
            'pager' => $this->violationRecord->pager,
            'keyword' => $keyword,
        ];

        // Keep the active search when the clerk pages through results.
        if ($keyword !== '') {
            $this->violationRecord->pager->only(['q']);
        }

        return view('admin/penalties/index', $data);
    }

    /**
     * Open the next pending ticket after an OR is printed, so the clerk can
     * keep processing without returning to the list.
     */
    public function nextPending()
    {
        $next = $this->violationRecord
            ->select('id')
            ->where('status', 'Pending')
            ->orderBy('violation_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->first();

        if (! $next) {
            return redirect()->to(base_url('cashier/pending'))->with('success', 'All pending payments are processed.');
        }

        return redirect()->to(base_url('cashier/process/' . (int) $next['id']));
    }

    /**
     * Cashier counter: the clerk types the TCT number printed on the ticket
     * and sees the violator plus every pending transaction still due.
     */
    public function cashier()
    {
        $keyword = trim((string) ($this->request->getGet('q') ?? ''));

        $data = [
            'title'            => 'Cashier - Admin',
            'keyword'          => $keyword,
            'ticket_number'    => '',
            'violation'        => null,
            'violator'         => null,
            'pending_tickets'  => [],
            'pending_total'    => 0.0,
            'pending_queue'    => [],
            'notice'           => '',
            'notice_type'      => 'warning',
        ];

        if ($keyword === '') {
            // Keep the counter useful without a search: show the latest pending
            // tickets with a direct Process payment link. The Pending tab has
            // the full, filterable register.
            $data['pending_queue'] = $this->violationRecord
                ->select('MIN(violations.id) AS process_id, violations.ticket_id, MAX(violations.driver_name) AS driver_name, MAX(violations.first_name) AS first_name, MAX(violations.last_name) AS last_name, MAX(violations.license_plate) AS license_plate, MIN(violations.violation_date) AS violation_date, SUM(violations.penalty_amount) AS total_amount, COUNT(*) AS infraction_count, GROUP_CONCAT(DISTINCT violations.violation_type SEPARATOR \', \') AS violation_summary')
                ->where('violations.status', 'Pending')
                ->groupBy('violations.ticket_id')
                ->orderBy('violations.violation_date', 'DESC')
                ->orderBy('violations.ticket_id', 'DESC')
                ->limit(5)
                ->findAll();

            return view('admin/penalties/cashier', $data);
        }

        // The printed number may carry the "TCT" prefix; the stored id does not.
        $ticketNumber = normalize_tct_number(preg_replace('/^\s*TCT[-\s]*/i', '', $keyword));
        if ($ticketNumber === null) {
            $data['notice'] = 'Enter a valid TCT number, for example ' . date('Y') . '-0000001.';
            return view('admin/penalties/cashier', $data);
        }
        $data['ticket_number'] = $ticketNumber;

        $violation = $this->violationRecord
            ->where('ticket_id', $ticketNumber)
            ->orderBy('id', 'DESC')
            ->first();

        if (! $violation) {
            $data['notice'] = 'No ticket found for TCT ' . $ticketNumber . '.';
            return view('admin/penalties/cashier', $data);
        }
        $data['violation'] = $violation;

        $violatorId = (int) ($violation['violator_id'] ?? 0);
        if ($violatorId > 0) {
            $data['violator'] = $this->violatorModel->find($violatorId);
        }

        // A violator can hold several pending tickets. The counter collects
        // them under one OR from the pay screen, so list every one now.
        $pendingQuery = $this->violationRecord
            ->select('violations.id, violations.ticket_id, violations.violation_type, violations.penalty_amount, violations.violation_date')
            ->where('violations.status', 'Pending');

        if ($violatorId > 0) {
            $pendingQuery->where('violations.violator_id', $violatorId);
        } else {
            // Legacy rows without a violator link still collect on their TCT.
            $pendingQuery->where('violations.ticket_id', $ticketNumber);
        }

        $pendingRows = $pendingQuery
            ->orderBy('violations.violation_date', 'ASC')
            ->orderBy('violations.id', 'ASC')
            ->findAll();

        $pendingTickets = [];
        foreach ($pendingRows as $row) {
            $rowTicketId = trim((string) ($row['ticket_id'] ?? ''));
            $key         = $rowTicketId !== '' ? $rowTicketId : 'ID-' . (int) $row['id'];

            if (! isset($pendingTickets[$key])) {
                $pendingTickets[$key] = [
                    'id'             => (int) $row['id'],
                    'ticket_id'      => $rowTicketId !== '' ? tct_display_ticket_id($rowTicketId) : 'N/A',
                    'violation_date' => $row['violation_date'] ?? null,
                    'infractions'    => [],
                    'total'          => 0.0,
                    'searched'       => $rowTicketId === $ticketNumber,
                ];
            }

            $pendingTickets[$key]['infractions'][] = [
                'type'   => (string) ($row['violation_type'] ?? ''),
                'amount' => (float) ($row['penalty_amount'] ?? 0),
            ];
            $pendingTickets[$key]['total'] += (float) ($row['penalty_amount'] ?? 0);
        }

        $data['pending_tickets'] = array_values($pendingTickets);
        $data['pending_total']   = array_sum(array_column($data['pending_tickets'], 'total'));

        return view('admin/penalties/cashier', $data);
    }

    /**
     * Cashier computation screen: shows every pending ticket of the violator,
     * the running total, and records the payment before the OR is printed.
     */
    public function cashierProcess($id = null)
    {
        $violation = $this->violationRecord->find($id);

        if (! $violation || ($violation['status'] ?? '') !== 'Pending') {
            return redirect()->to(base_url('cashier'))->with('error', 'Violation not found or already paid.');
        }

        $nextOrcrNumber = $this->violationRecord->getNextOrcrNumber();
        if ($nextOrcrNumber === null) {
            return redirect()->to(base_url('cashier'))->with('error', 'No active Official Receipt (OR) series. Add or reopen one in Cashier > OR.');
        }

        [$violation, $infractions, $otherTickets] = $this->prepareTicketPayment($violation);

        $violator  = null;
        $violatorId = (int) ($violation['violator_id'] ?? 0);
        if ($violatorId > 0) {
            $violator = $this->violatorModel->find($violatorId);
        }

        return view('admin/penalties/cashier_process', [
            'title'               => 'Process Payment - Cashier',
            'violation'           => $violation,
            'violator'            => $violator,
            'infractions'         => $infractions,
            'other_tickets'       => $otherTickets,
            'next_orcr_number'    => $nextOrcrNumber,
            'collector_signature' => $this->collectorSignature(),
        ]);
    }

    /**
     * Printable blank Accountable Form No. 51 original copy. The OR number is
     * the same next number the Cashier prefills from the active series.
     */
    public function officialOr()
    {
        return view('admin/penalties/official_or', [
            'title'            => 'Official Receipt',
            'next_orcr_number' => $this->violationRecord->getNextOrcrNumber(),
            'active_series'    => $this->violationRecord->getActiveOrSeries(),
        ]);
    }

    /**
     * OR booklets/series managed by the Cashier. Exactly one series may be
     * Active; it supplies the next printed OR number.
     */
    public function orSeries()
    {
        $db      = \Config\Database::connect();
        $series  = [];
        $editing = null;
        $editId  = (int) ($this->request->getGet('edit') ?? 0);
        $ready   = $db->tableExists('orcr_sequences') && $db->fieldExists('status', 'orcr_sequences');

        if ($ready) {
            $rows = $db->table('orcr_sequences')->orderBy('id', 'DESC')->get()->getResultArray();
            foreach ($rows as $row) {
                $start = max(1, (int) ($row['start_number'] ?? 1));
                $end   = max($start, (int) ($row['end_number'] ?? 999999999));
                $row['letter']       = (string) ($row['letter'] ?? '');
                $row['start_number'] = $start;
                $row['end_number']   = $end;
                $row['status']       = (string) ($row['status'] ?? 'Active');
                $row['used_count']   = $db->tableExists('receipt_registry')
                    ? $db->table('receipt_registry')->where('receipt_no >=', $start)->where('receipt_no <=', $end)->countAllResults()
                    : 0;

                $next = $row['status'] === 'Active'
                    ? $this->violationRecord->nextOrNumberForSeries($row)
                    : null;
                $row['next_or']     = $next['formatted'] ?? '';
                $row['next_number'] = $next['number'] ?? null;

                $series[] = $row;
                if ($editId === (int) $row['id']) {
                    $editing = $row;
                }
            }
        }

        return view('admin/penalties/or_series', [
            'title'   => 'OR - Cashier',
            'series'  => $series,
            'editing' => $editing,
            'ready'   => $ready,
        ]);
    }

    /**
     * @return array{error: string|null, data: array<string, mixed>}
     */
    private function readOrSeriesInput(): array
    {
        $letter = strtoupper(trim((string) ($this->request->getPost('letter') ?? '')));
        if ($letter !== '' && preg_match('/^[A-Z]{1,6}$/', $letter) !== 1) {
            return ['error' => 'The letter must be 1-6 letters (A-Z) or left blank.', 'data' => []];
        }

        $startRaw = trim((string) ($this->request->getPost('start_number') ?? ''));
        $endRaw   = trim((string) ($this->request->getPost('end_number') ?? ''));
        if (
            $startRaw === '' || $endRaw === ''
            || ! ctype_digit($startRaw) || ! ctype_digit($endRaw)
            || strlen($startRaw) > 18 || strlen($endRaw) > 18
            || (int) $startRaw < 1 || (int) $endRaw < 1
        ) {
            return ['error' => 'Enter whole starting and ending OR numbers greater than zero (up to 18 digits).', 'data' => []];
        }

        $start = (int) $startRaw;
        $end   = (int) $endRaw;
        if ($start > $end) {
            return ['error' => 'The starting OR number must not be greater than the ending number.', 'data' => []];
        }

        // Printed leading zeros carry the booklet width: typing 001 keeps
        // three-digit ORs instead of collapsing to 1.
        $startWidth = str_starts_with($startRaw, '0') ? strlen($startRaw) : 0;
        $endWidth   = str_starts_with($endRaw, '0') ? strlen($endRaw) : 0;
        $width      = max($startWidth, $endWidth) ?: null;

        if (strlen(or_format_number($letter, $end, $width ?? 6)) > 18) {
            return ['error' => 'The letter and ending OR number must fit in 18 printed characters.', 'data' => []];
        }

        $status = trim((string) ($this->request->getPost('status') ?? 'Active'));
        if (! in_array($status, ['Active', 'Closed', 'Exhausted'], true)) {
            return ['error' => 'Choose a valid OR series status.', 'data' => []];
        }

        return ['error' => null, 'data' => [
            'letter'       => $letter,
            'start_number' => $start,
            'end_number'   => $end,
            'number_width' => $width,
            'status'       => $status,
        ]];
    }

    private function orSeriesReady(\CodeIgniter\Database\BaseConnection $db): bool
    {
        return $db->tableExists('orcr_sequences')
            && $db->fieldExists('status', 'orcr_sequences')
            && $db->fieldExists('start_number', 'orcr_sequences')
            && $db->fieldExists('end_number', 'orcr_sequences');
    }

    private function otherActiveOrSeries(\CodeIgniter\Database\BaseConnection $db, int $exceptId = 0): bool
    {
        $builder = $db->table('orcr_sequences')->where('status', 'Active');
        if ($exceptId > 0) {
            $builder->where('id !=', $exceptId);
        }

        return $builder->countAllResults() > 0;
    }

    public function storeOrSeries()
    {
        $db = \Config\Database::connect();
        if (! $this->orSeriesReady($db)) {
            return redirect()->back()->with('error', 'Run the database migrations before adding an OR series.');
        }

        $input = $this->readOrSeriesInput();
        if ($input['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $input['error']);
        }
        $data = $input['data'];

        if ($data['status'] === 'Active' && $this->otherActiveOrSeries($db)) {
            return redirect()->back()->withInput()->with('error', 'Set the current active OR series to Inactive before activating another.');
        }

        $now   = date('Y-m-d H:i:s');
        $actor = ((int) (session()->get('id') ?? 0)) ?: null;
        $newRow = [
            'letter'       => $data['letter'],
            'start_number' => $data['start_number'],
            'end_number'   => $data['end_number'],
            'last_number'  => max(0, $data['start_number'] - 1),
            'number_width' => $data['number_width'] ?? 6,
            'status'       => $data['status'],
            'created_at'   => $now,
            'updated_at'   => $now,
        ];
        // Deployments that have not run the actor-column migration still work.
        foreach (['created_by', 'updated_by'] as $column) {
            if ($db->fieldExists($column, 'orcr_sequences')) {
                $newRow[$column] = $actor;
            }
        }

        try {
            $db->table('orcr_sequences')->insert($newRow);
        } catch (\Throwable $e) {
            log_message('error', 'OR series insert failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Could not add the OR series. Run the database migrations, then try again.');
        }

        return redirect()->to(base_url('cashier/series'))->with('success', 'OR series added.');
    }

    public function updateOrSeries($id = null)
    {
        $db = \Config\Database::connect();
        if (! $this->orSeriesReady($db)) {
            return redirect()->back()->with('error', 'Run the database migrations before editing an OR series.');
        }

        $row = $db->table('orcr_sequences')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(base_url('cashier/series'))->with('error', 'OR series not found.');
        }

        $input = $this->readOrSeriesInput();
        if ($input['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $input['error']);
        }
        $data = $input['data'];

        if ($data['status'] === 'Active' && $this->otherActiveOrSeries($db, (int) $id)) {
            return redirect()->back()->withInput()->with('error', 'Set the current active OR series to Inactive before activating another.');
        }

        $usedCount = $db->tableExists('receipt_registry')
            ? $db->table('receipt_registry')
                ->where('receipt_no >=', (int) $row['start_number'])
                ->where('receipt_no <=', (int) $row['end_number'])
                ->countAllResults()
            : 0;
        $hasIssued = $usedCount > 0 || (int) $row['last_number'] >= (int) $row['start_number'];

        // Used numbers are never reused; last_number is the high-water mark, so
        // the range may change as long as the booklet still reaches it.
        if ($hasIssued && $data['end_number'] < (int) $row['last_number']) {
            return redirect()->back()->withInput()->with('error', 'The ending number must stay at or above the last OR number used (' . (int) $row['last_number'] . ').');
        }

        $changes = [
            'letter'       => $data['letter'],
            'start_number' => $data['start_number'],
            'end_number'   => $data['end_number'],
            'status'       => $data['status'],
            'updated_at'   => date('Y-m-d H:i:s'),
        ];
        if ($db->fieldExists('updated_by', 'orcr_sequences')) {
            $changes['updated_by'] = ((int) (session()->get('id') ?? 0)) ?: null;
        }
        if ($data['number_width'] !== null) {
            $changes['number_width'] = $data['number_width'];
        }
        if (! $hasIssued) {
            $changes['last_number'] = max(0, $data['start_number'] - 1);
        }

        $db->table('orcr_sequences')->where('id', (int) $id)->update($changes);

        return redirect()->to(base_url('cashier/series'))->with('success', 'OR series updated.');
    }

    public function toggleOrSeries($id = null)
    {
        $db = \Config\Database::connect();
        if (! $this->orSeriesReady($db)) {
            return redirect()->back()->with('error', 'Run the database migrations before changing an OR series.');
        }

        $row = $db->table('orcr_sequences')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(base_url('cashier/series'))->with('error', 'OR series not found.');
        }

        $status = (string) ($row['status'] ?? 'Closed');
        if ($status === 'Exhausted') {
            return redirect()->to(base_url('cashier/series'))->with('error', 'This series has no OR numbers left. Add the next booklet instead.');
        }

        if ($status === 'Active') {
            $newStatus = 'Closed';
            $message   = 'OR series set to Inactive.';
        } else {
            if ($this->otherActiveOrSeries($db, (int) $id)) {
                return redirect()->to(base_url('cashier/series'))->with('error', 'Set the current active OR series to Inactive before activating another.');
            }
            $newStatus = 'Active';
            $message   = 'OR series set to Active.';
        }

        $changes = [
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($db->fieldExists('updated_by', 'orcr_sequences')) {
            $changes['updated_by'] = ((int) (session()->get('id') ?? 0)) ?: null;
        }

        $db->table('orcr_sequences')->where('id', (int) $id)->update($changes);

        return redirect()->to(base_url('cashier/series'))->with('success', $message);
    }

    public function deleteOrSeries($id = null)
    {
        $db = \Config\Database::connect();
        if (! $this->orSeriesReady($db)) {
            return redirect()->back()->with('error', 'Run the database migrations before deleting an OR series.');
        }

        $row = $db->table('orcr_sequences')->where('id', (int) $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->to(base_url('cashier/series'))->with('error', 'OR series not found.');
        }

        // The Active booklet supplies Cashier's next OR, so deactivate it
        // before deleting. Issued numbers stay in receipt_registry regardless.
        if ((string) ($row['status'] ?? '') === 'Active') {
            return redirect()->to(base_url('cashier/series'))->with('error', 'This series is Active. Set it to Inactive first, then delete it; its issued OR numbers stay in the payment history.');
        }

        $db->table('orcr_sequences')->where('id', (int) $id)->delete();

        return redirect()->to(base_url('cashier/series'))->with('success', 'OR series deleted.');
    }

    /**
     * OR numbers claimed from one booklet: issued receipts and spoiled pages,
     * so the printed book can be reconciled against the registry.
     */
    public function orSeriesIssued($id = null)
    {
        $db = \Config\Database::connect();
        if (! $this->orSeriesReady($db)) {
            return redirect()->to(base_url('cashier/series'))->with('error', 'Run the database migrations before viewing issued OR numbers.');
        }

        $series = $db->table('orcr_sequences')->where('id', (int) $id)->get()->getRowArray();
        if (! $series) {
            return redirect()->to(base_url('cashier/series'))->with('error', 'OR series not found.');
        }

        $start  = max(1, (int) ($series['start_number'] ?? 1));
        $end    = max($start, (int) ($series['end_number'] ?? $start));
        $letter = (string) ($series['letter'] ?? '');
        $rows   = [];

        if ($db->tableExists('receipt_registry')) {
            $builder = $db->table('receipt_registry')
                ->where('receipt_no >=', $start)
                ->where('receipt_no <=', $end);

            // The registry key is numeric; a same-numbered range in another
            // booklet is told apart by the printed letter prefix.
            if ($letter !== '') {
                $builder->like('receipt_number', $letter . '-', 'after');
            } else {
                $builder->notLike('receipt_number', '-', 'both');
            }

            $rows = $builder->orderBy('receipt_no', 'DESC')->get()->getResultArray();
        }

        return view('admin/penalties/or_series_issued', [
            'title'  => 'Issued ORs - Series ' . (($series['letter'] ?? '') !== '' ? $series['letter'] . ' ' : '') . '#' . (int) $series['id'],
            'series' => $series,
            'rows'   => $rows,
        ]);
    }

    /**
     * The older "All Violators" list, kept only as an alias.
     *
     * It paginated ten at a time and dropped fully settled people, so the same
     * registry appeared to hold different numbers depending on the screen you
     * opened it from. Every violator now lives on one page in the directory,
     * which keeps everyone on record and counts exactly what it lists.
     */
    public function all()
    {
        return redirect()->to(base_url('violators'));
    }

    /**
     * Violator dossier with the complete linked ticket history.
     */
    public function violatorProfile($id)
    {
        $profile = $this->violatorModel->getProfile((int) $id, false);

        if (! $profile) {
            return redirect()->to(base_url('violators'))->with('error', 'Violator record not found.');
        }

        // A record opened from an enforcer profile returns to that profile;
        // from anywhere else it returns to the Violators registry.
        $from       = (string) $this->request->getGet('from');
        $enforcerId = (int) $this->request->getGet('enforcer_id');

        if ($from === 'enforcer' && $enforcerId > 0) {
            $backUrl   = base_url('users/view-enforcer/' . $enforcerId);
            $backLabel = 'Enforcer Profile';
        } elseif ($from === 'payment') {
            // Opened from Payment History: stay in that context instead of
            // bouncing to the Violators registry, and keep the page/view.
            $historyParams = [];
            if (trim((string) $this->request->getGet('sort')) === 'date') {
                $historyParams['sort'] = 'date';
            }
            $historyPage = (int) $this->request->getGet('page_history');
            if ($historyPage > 1) {
                $historyParams['page_history'] = $historyPage;
            }
            $backUrl   = base_url('penalties/history') . ($historyParams !== [] ? '?' . http_build_query($historyParams) : '');
            $backLabel = 'Payment History';
        } else {
            // The payment working list hides people whose fines are settled,
            // so the registry is the safe default back target.
            $backUrl   = base_url('violators');
            $backLabel = 'Violators';
        }

        // An administrator edits through the same citation modal the enforcer
        // uses, so the admin dossier needs the same seed data. Only a pending
        // ticket that belongs to this violator can be opened here.
        $editTicket        = null;
        $ticketInfractions = [];
        $editTicketId      = (int) ($this->request->getGet('edit_ticket') ?? 0);

        if ($editTicketId > 0) {
            $candidate = $this->violationRecord->find($editTicketId);

            if (
                $candidate
                && (int) ($candidate['violator_id'] ?? 0) === (int) $id
                && ($candidate['status'] ?? '') === 'Pending'
            ) {
                $editTicket = $candidate;

                $infractionRows = \Config\Database::connect()
                    ->table('violations')
                    ->select('id, ticket_id, violation_type_id, violation_type, penalty_amount, status')
                    ->where('ticket_id', $candidate['ticket_id'])
                    ->where('status', 'Pending')
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($infractionRows as $row) {
                    $ticketInfractions[$row['ticket_id']][] = $row;
                }
            }
        }

        $data = [
            'title'             => 'Violator Profile - ' . ($profile['violator']['driver_name'] ?: 'Record'),
            'violator'          => $profile['violator'],
            'summary'           => $profile['summary'],
            'tickets'           => $profile['tickets'],
            'vehicles'          => $profile['vehicles'],
            'backUrl'           => $backUrl,
            'backLabel'         => $backLabel,
            'ticketViewBase'    => base_url('penalties/view/'),
            'recordUrl'         => base_url('officer/violations?violator_id=' . (int) $profile['violator']['id']),
            'ticketFrom'        => $from === 'payment' ? 'payment' : 'violators',
            'isAdmin'           => true,
            'cancelBase'        => base_url('penalties/cancel/'),
            'violationTypes'    => tct_checklist_violation_types(
                (new ViolationTypeModel())->where('status', 'active')->findAll()
            ),
            'editTicket'        => $editTicket,
            'ticketInfractions' => $ticketInfractions,
            'returnFrom'        => 'admin-violator-profile',
            'returnViolator'    => (int) $id,
        ];

        return view('violators/profile', $data);
    }

    public function pay($id = null)
    {
        $violation = $this->violationRecord->find($id);

        if (!$violation || $violation['status'] != 'Pending') {
            return redirect()->to(base_url('cashier/pending'))->with('error', 'Violation not found or already paid.');
        }

        $nextOrcrNumber = $this->violationRecord->getNextOrcrNumber();
        if ($nextOrcrNumber === null) {
            return redirect()->to(base_url('cashier/pending'))->with('error', 'No active Official Receipt (OR) series. Add or reopen one in Cashier > OR.');
        }

        // Each infraction on the ticket is collected on its own receipt line.
        [$violation, $infractions, $otherTickets] = $this->prepareTicketPayment($violation);

        $collectorSignature = $this->collectorSignature();

        $data = [
            'title' => 'Record Payment',
            'violation' => $violation,
            'infractions' => $infractions,
            'other_tickets' => $otherTickets,
            'collector_signature' => $collectorSignature,
            'next_orcr_number' => $nextOrcrNumber,
        ];
        return view('admin/penalties/pay', $data);
    }

    public function store()
    {
        $rules = [
            'violation_id'                 => 'required|integer',
            'payment_method'               => 'required|in_list[Cash,Check,Money Order]',
            'cash_received'                => 'permit_empty|numeric',
            'remarks'                      => 'permit_empty|max_length[500]',
            'payor_name'                   => 'permit_empty|max_length[255]',
            'collecting_officer_name'      => 'required|max_length[255]',
            'collecting_officer_signature' => 'permit_empty|max_length[5000000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $violationId   = (int) $this->request->getPost('violation_id');
        $paymentMethod = (string) $this->request->getPost('payment_method');
        $remarks       = trim((string) ($this->request->getPost('remarks') ?? ''));

        // Cash received is required only for cash. The change is computed
        // against the actual ticket total inside the payment transaction.
        // The legacy pay screen has no tender field; it may omit the key.
        $cashReceived = null;
        $postedCash   = $this->request->getPost('cash_received');
        if ($paymentMethod === 'Cash' && $postedCash !== null) {
            $rawCash = is_scalar($postedCash) ? trim((string) $postedCash) : '';
            if ($rawCash === '' || ! is_numeric($rawCash)) {
                return redirect()->back()->withInput()->with('error', 'Enter the cash received before recording the payment.');
            }

            $cashReceived = round((float) $rawCash, 2);
            if ($cashReceived < 0 || $cashReceived > 9999999999.99) {
                return redirect()->back()->withInput()->with('error', 'Cash received must be between 0.00 and 9,999,999,999.99.');
            }
        }

        $collectingOfficerName      = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost('collecting_officer_name')));
        $collectingOfficerSignature = trim((string) $this->request->getPost('collecting_officer_signature'));
        $payorName                  = preg_replace('/\s+/', ' ', trim((string) ($this->request->getPost('payor_name') ?? '')));

        // The OR number comes from the active series and is printed as-is
        // (letter + hyphen + serial). The server still re-checks its range.
        $postedOrNumber    = $this->request->getPost('receipt_number');
        $requestedOrNumber = is_string($postedOrNumber) ? strtoupper(trim($postedOrNumber)) : '';
        $orParts           = or_number_parts($requestedOrNumber);
        if ($orParts === null) {
            return redirect()->back()->withInput()->with('error', 'Enter a valid Official Receipt (OR) number (optional letter, 1-18 digits, greater than zero).');
        }
        $requestedOrNumber = or_format_number($orParts['letter'], $orParts['number'], max(6, strlen($orParts['digits'])));
        if (strlen($requestedOrNumber) > 18) {
            return redirect()->back()->withInput()->with('error', 'The Official Receipt (OR) number must not exceed 18 characters.');
        }

        // Catch a stale payment screen before charging: two tabs can show the
        // same next OR, and the second one must reload, not print a wrong slip.
        $nextOr = $this->violationRecord->getNextOrcrNumber();
        if ($nextOr === null) {
            return redirect()->back()->withInput()->with('error', 'No active Official Receipt (OR) number is available. Add or reopen a series in Cashier > OR.');
        }
        $nextOrParts = or_number_parts($nextOr);
        if ($nextOrParts === null
            || $nextOrParts['letter'] !== $orParts['letter']
            || $nextOrParts['number'] !== $orParts['number']) {
            return redirect()->back()->withInput()->with('error', 'The next Official Receipt (OR) is ' . $nextOr . '. Reload the page and confirm the printed number before recording the payment.');
        }

        // The e-signature is optional; the printed OR can be signed by hand.
        // If one is supplied, only accept an image data URL produced by the
        // signature pad/uploader, never arbitrary posted markup.
        if (
            $collectingOfficerSignature !== ''
            && preg_match('/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+\/=\s]+$/', $collectingOfficerSignature) !== 1
        ) {
            return redirect()->back()->withInput()->with('error', 'The collecting officer e-signature is invalid. Clear it and try again, or leave it blank to sign the printed OR by hand.');
        }

        $violation = $this->violationRecord->find($violationId);

        if (! $violation) {
            return redirect()->to(base_url('cashier/pending'))->with('error', 'Violation not found.');
        }

        if (($violation['status'] ?? '') !== 'Pending') {
            return redirect()->to(base_url('cashier/pending'))->with('error', 'This ticket is not pending payment.');
        }

        // Allow an edited collector name (e.g. another collector on duty);
        // fall back to the signed-in user when the field is left blank.
        $sessionName = session_user_full_name();
        if ($sessionName === '') {
            $sessionName = trim((string) (session()->get('username') ?? ''));
        }
        if ($collectingOfficerName === '') {
            $collectingOfficerName = $sessionName;
        }
        if ($collectingOfficerName === '') {
            $collectingOfficerName = 'Administrator';
        }

        $mainTicketId = trim((string) ($violation['ticket_id'] ?? ''));

        if ($payorName === '') {
            $payorName = trim((string) ($violation['driver_name'] ?? ''));
        }
        $payorName = $payorName !== '' ? $payorName : null;

        // Legacy rows without a TCT number still settle by violation ID.
        if ($mainTicketId === '') {
            if ($this->violationRecord->recordPayment($violationId, $paymentMethod, $remarks, $requestedOrNumber, $collectingOfficerName, $collectingOfficerSignature, $payorName)) {
                $this->rememberCollectorSignature($collectingOfficerSignature);

                return redirect()->to(base_url('cashier/pending'))->with('payment_settled', 'Payment has been settled successfully!');
            }

            return redirect()->back()->with('error', 'Failed to record payment. Please try again.');
        }

        $postedTickets = $this->request->getPost('ticket_ids');
        if (! is_array($postedTickets)) {
            $postedTickets = $postedTickets === null ? [] : [$postedTickets];
        }

        $ticketIds = [];
        foreach ($postedTickets as $ticketId) {
            if (! is_scalar($ticketId)) {
                continue;
            }
            $ticketId = trim((string) $ticketId);
            if ($ticketId !== '') {
                $ticketIds[] = $ticketId;
            }
        }
        $ticketIds[] = $mainTicketId;
        $ticketIds = array_values(array_unique($ticketIds));

        $receiptNumber = $this->violationRecord->recordPaymentForTickets(
            $ticketIds,
            $paymentMethod,
            $remarks !== '' ? $remarks : null,
            $collectingOfficerName,
            $collectingOfficerSignature,
            (int) (session()->get('id') ?? 0),
            $payorName,
            $requestedOrNumber,
            $cashReceived
        );

        if ($receiptNumber !== null) {
            $this->rememberCollectorSignature($collectingOfficerSignature);

            log_message('info', 'OR {or} recorded for tickets {tickets} by user {user}.', [
                'or'      => $receiptNumber,
                'tickets' => implode(', ', $ticketIds),
                'user'    => session()->get('id'),
            ]);

            return redirect()
                ->to(base_url('penalties/receipt/' . rawurlencode($mainTicketId)) . '?print=1')
                ->with('success', 'Payment recorded as OR ' . $receiptNumber . '. Print the OR and sign the hardcopy.');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to record payment. The OR number may already be used, a selected ticket may already be paid, the tickets may belong to different violators, or the cash received may be below the total.');
    }

    public function history()
    {
        // Payment timestamps are stored in Philippine time, the same clock the
        // office works on, so calendar-day filters use these values directly.
        $localTz = new \DateTimeZone('Asia/Manila');
        $today = new \DateTimeImmutable('today', $localTz);
        $period = trim((string) $this->request->getGet('period'));
        $monthParam = trim((string) $this->request->getGet('month'));
        if ($period === '') {
            $period = $monthParam !== '' ? 'month' : 'year';
        }
        $dateParam = trim((string) $this->request->getGet('date'));
        $filterStart = null;
        $filterEnd = null;
        $periodLabel = null;
        $selectedDate = $today->format('Y-m-d');
        $selectedMonth = $today->format('Y-m');
        $currentYear = (int) $today->format('Y');

        if ($period === 'year') {
            $yearStart = new \DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $currentYear), $localTz);
            $yearEnd = $yearStart->modify('+1 year');
            $filterStart = $yearStart->format('Y-m-d H:i:s');
            $filterEnd = $yearEnd->format('Y-m-d H:i:s');
            $periodLabel = (string) $currentYear;
        } elseif ($period === 'week') {
            $weekDate = $dateParam !== ''
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $dateParam, $localTz)
                : false;
            $dateErrors = \DateTimeImmutable::getLastErrors();

            if ($weekDate === false || $weekDate->format('Y-m-d') !== $dateParam
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                return redirect()->to(base_url('penalties/history'))->with('error', 'Choose a valid date to filter the payment history.');
            }

            $weekStart = $weekDate->modify('monday this week')->setTime(0, 0);
            $weekEnd = $weekStart->modify('+5 days');
            $filterStart = $weekStart->format('Y-m-d H:i:s');
            $filterEnd = $weekEnd->format('Y-m-d H:i:s');
            $selectedDate = $weekDate->format('Y-m-d');
            $periodLabel = $weekStart->format('M d, Y') . ' - ' . $weekEnd->modify('-1 day')->format('M d, Y');
        } elseif ($period === 'month') {
            $monthKey = $monthParam !== '' ? $monthParam : $dateParam;
            $monthDate = preg_match('/^\d{4}-\d{2}$/', $monthKey) === 1
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $monthKey . '-01', $localTz)
                : false;
            $dateErrors = \DateTimeImmutable::getLastErrors();

            if ($monthDate === false || $monthDate->format('Y-m') !== $monthKey
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
                return redirect()->to(base_url('penalties/history'))->with('error', 'Choose a valid month to filter the payment history.');
            }

            $monthEnd = $monthDate->modify('+1 month');
            $filterStart = $monthDate->format('Y-m-d H:i:s');
            $filterEnd = $monthEnd->format('Y-m-d H:i:s');
            $selectedMonth = $monthDate->format('Y-m');
            $periodLabel = $monthDate->format('F Y');
            $period = 'month';
        } elseif ($period !== '') {
            return redirect()->to(base_url('penalties/history'))->with('error', 'Choose a valid year, week, or month filter.');
        }

        $summaryQuery = $this->violationRecord
            ->select('COUNT(DISTINCT violations.receipt_number) as total_transactions, IFNULL(SUM(violations.penalty_amount), 0) as total_revenue')
            ->where('violations.status', 'Paid');
        if ($filterStart !== null) {
            $summaryQuery->where('violations.paid_date >=', $filterStart)
                         ->where('violations.paid_date <', $filterEnd);
        }
        $periodStats = $summaryQuery->get()->getRowArray();

        $yearRevenueRow = $this->violationRecord
            ->select('IFNULL(SUM(violations.penalty_amount), 0) as year_revenue')
            ->where('violations.status', 'Paid')
            ->where('violations.paid_date >=', (new \DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $currentYear), $localTz))->format('Y-m-d H:i:s'))
            ->where('violations.paid_date <', (new \DateTimeImmutable(sprintf('%04d-01-01 00:00:00', $currentYear + 1), $localTz))->format('Y-m-d H:i:s'))
            ->get()
            ->getRowArray();

        $paymentsQuery = $this->violationRecord
            ->select('violations.*, ' . ViolatorRecord::officerNameSql() . ' as officer_name, GROUP_CONCAT(CONCAT(violation_type, \'::\', penalty_amount) SEPARATOR \'||\') as concatenated_violations, SUM(penalty_amount) as total_penalty_sum, SUM(points) as total_points_sum')
            ->join('users', 'users.id = violations.officer_id', 'left')
            ->where('violations.status', 'Paid');

        if ($filterStart !== null) {
            $paymentsQuery->where('violations.paid_date >=', $filterStart)
                          ->where('violations.paid_date <', $filterEnd);
        }

        // Grouped by driver by default: one row per name, with that driver's
        // individual paid tickets revealed inside the row. "Latest paid" keeps
        // the older flat, one-row-per-ticket view available.
        $grouped = trim((string) $this->request->getGet('sort')) !== 'date';
        $perPage = 10;
        $paymentsQuery->groupBy('violations.ticket_id')
                      ->orderBy('violations.paid_date', 'DESC');

        $groups   = [];
        $payments = [];
        $pager    = service('pager');

        if ($grouped) {
            // All matching tickets are needed to merge them into driver rows;
            // pagination is then done over the merged groups instead of rows.
            foreach ($paymentsQuery->get()->getResultArray() as $row) {
                $displayName = trim(trim((string) ($row['first_name'] ?? '')) . ' ' . trim((string) ($row['last_name'] ?? '')));
                if ($displayName === '') {
                    $displayName = trim((string) ($row['driver_name'] ?? ''));
                }
                if ($displayName === '') {
                    $displayName = 'Unknown';
                }
                $key = strtolower(preg_replace('/\s+/', ' ', $displayName));

                if (! isset($groups[$key])) {
                    $groups[$key] = [
                        'name'        => $displayName,
                        'violator_id' => 0,
                        'rows'        => [],
                        'count'       => 0,
                        'total'       => 0.0,
                        'latest_paid' => '',
                        'plate'       => '',
                        'license'     => '',
                        'receipts'    => [],
                    ];
                }

                $groups[$key]['rows'][] = $row;
                $groups[$key]['count']++;
                if ($groups[$key]['violator_id'] === 0 && (int) ($row['violator_id'] ?? 0) > 0) {
                    $groups[$key]['violator_id'] = (int) $row['violator_id'];
                }
                $groups[$key]['total'] += (float) ($row['total_penalty_sum'] ?? $row['penalty_amount'] ?? 0);
                if ((string) ($row['paid_date'] ?? '') > $groups[$key]['latest_paid']) {
                    $groups[$key]['latest_paid'] = (string) $row['paid_date'];
                }
                foreach (['plate' => 'license_plate', 'license' => 'license_number'] as $field => $column) {
                    if ($groups[$key][$field] === '') {
                        $value = trim((string) ($row[$column] ?? ''));
                        if ($value !== '' && ! in_array(strtolower($value), ['no', 'none', 'n/a', '-'], true)) {
                            $groups[$key][$field] = $value;
                        }
                    }
                }
                $receipt = trim((string) ($row['receipt_number'] ?? ''));
                if ($receipt !== '' && ! in_array($receipt, $groups[$key]['receipts'], true)) {
                    $groups[$key]['receipts'][] = $receipt;
                }
            }

            $groups = array_values($groups);
            $pager->store('history', max(1, $pager->getCurrentPage('history')), $perPage, count($groups), 0);
            $groups = array_slice($groups, ($pager->getCurrentPage('history') - 1) * $perPage, $perPage);
        } else {
            $payments = $paymentsQuery->paginate($perPage, 'history');
        }

        $data = [
            'title'          => 'Payment History',
            'payments'       => $payments,
            'groups'         => $groups,
            'pager'          => $grouped ? $pager : $this->violationRecord->pager,
            'view_mode'      => $grouped ? 'grouped' : 'flat',
            'period_stats'   => [
                'transactions' => (int) ($periodStats['total_transactions'] ?? 0),
                'revenue'      => (float) ($periodStats['total_revenue'] ?? 0),
            ],
            'year_revenue'    => (float) ($yearRevenueRow['year_revenue'] ?? 0),
            'current_year'    => $currentYear,
            'selected_period' => $period,
            'selected_date'   => $selectedDate,
            'selected_month'  => $selectedMonth,
            'period_label'    => $periodLabel,
            'sort_by'         => $grouped ? 'driver' : 'date',
        ];

        return view('admin/penalties/history', $data);
    }

    public function reverse($id = null)
    {
        $returnTo = base_url('penalties/history');

        $violation = $this->violationRecord->find($id);

        if (!$violation || $violation['status'] !== 'Paid') {
            return $this->paymentActionResult($returnTo, 'Violation not found or not in Paid status.', false);
        }

        $updateData = [
            'status'                       => 'Pending',
            'paid_date'                    => null,
            'payment_method'               => null,
            'receipt_number'               => null,
            'collecting_officer_name'      => null,
            'collecting_officer_signature' => null,
        ];

        $receiptNumber = trim((string) ($violation['receipt_number'] ?? ''));
        $reversed = false;

        // Only Paid rows are reversed: Cancelled infractions on the ticket
        // must never be resurrected to Pending.
        if ($this->request->getPost('void_receipt') === '1' && $receiptNumber !== '') {
            // One OR can cover several tickets, so a cashier void reverses the
            // whole receipt rather than only the clicked row.
            $reversed = $this->violationRecord
                ->where('receipt_number', $receiptNumber)
                ->where('status', 'Paid')
                ->set($updateData)
                ->update();
        } elseif (!empty($violation['ticket_id'])) {
            $reversed = $this->violationRecord->where('ticket_id', $violation['ticket_id'])->where('status', 'Paid')->set($updateData)->update();
        } else {
            $reversed = $this->violationRecord->where('id', $id)->where('status', 'Paid')->set($updateData)->update();
        }

        if ($reversed) {
            return $this->paymentActionResult($returnTo, 'Payment has been reversed and the ticket is now Pending.');
        }

        return $this->paymentActionResult($returnTo, 'Failed to reverse payment.', false);
    }

    /**
     * Deliver the outcome of a payment action. A normal form post gets the
     * redirect + flash toast it always had; the Payment History page asks for
     * JSON so it can refresh its table in place without reloading the shell.
     */
    private function paymentActionResult(string $redirect, string $message, bool $success = true)
    {
        if ($this->request->getHeaderLine('X-App-Navigation') === '1') {
            return $this->response->setJSON([
                'success'  => $success,
                'message'  => $message,
                'redirect' => $redirect,
            ]);
        }

        return redirect()->to($redirect)->with($success ? 'success' : 'error', $message);
    }

    /**
     * The OR register now lives in Payment History.
     */
    public function receipts()
    {
        return redirect()->to(base_url('penalties/history'));
    }

    public function receipt($ticketId = null)
    {
        $violation = $this->violationRecord
            ->where('ticket_id', $ticketId)
            ->where('status', 'Paid')
            ->first();

        if (!$violation) {
            return redirect()->to(base_url('penalties/history'))->with('error', 'Paid receipt not found.');
        }

        $receiptNumber = trim((string) ($violation['receipt_number'] ?? ''));
        $infractions   = $this->violationRecord->getTicketInfractions($violation['ticket_id']);
        $payorName     = $this->violationRecord->getReceiptPayor($receiptNumber)
            ?? trim((string) ($violation['driver_name'] ?? ''));
        $tender        = $this->violationRecord->getReceiptTender($receiptNumber);

        // Remaining balance on the violator's other pending citations.
        $balance = array_sum(array_column(
            $this->violationRecord->getOtherPendingTickets((int) ($violation['violator_id'] ?? 0)),
            'total_amount'
        ));

        // One OR can cover several tickets. Print every paid row under the
        // receipt number, not only the ticket used to open this page.
        if ($receiptNumber !== '') {
            $receiptRows = $this->violationRecord->getPaidViolationsByReceipt($receiptNumber);
            if ($receiptRows !== []) {
                $infractions = $receiptRows;
            }
        }

        return view('user/receipt', [
            'title'            => 'Official Receipt',
            'violation'        => $violation,
            'infractions'      => $infractions,
            'payor_name'       => $payorName,
            'cash_received'    => $tender['cash_received'] ?? null,
            'change_amount'    => $tender['change_amount'] ?? null,
            'balance'          => (float) $balance,
            'is_admin_receipt' => true,
            'auto_print'       => $this->request->getGet('print') === '1',
        ]);
    }

    public function updateReceiptNumber($id = null)
    {
        $returnTo = base_url('penalties/history');

        $postedReceiptNumber = $this->request->getPost('receipt_number');
        $receiptNumber = is_string($postedReceiptNumber) ? strtoupper(trim($postedReceiptNumber)) : '';
        $orParts = or_number_parts($receiptNumber);
        if ($orParts === null) {
            return $this->paymentActionResult($returnTo, 'Enter a valid Official Receipt (OR) number (optional letter, 1-18 digits, greater than zero).', false);
        }
        $newNumber = $orParts['number'];

        // Header details are optional: the OR registry posts the number only.
        $postedMethod  = $this->request->getPost('payment_method');
        $postedPayor   = $this->request->getPost('payor_name');
        $postedRemarks = $this->request->getPost('remarks');
        $paymentMethod = is_string($postedMethod) ? trim($postedMethod) : '';
        $payorName     = is_string($postedPayor) ? preg_replace('/\s+/', ' ', trim($postedPayor)) : '';
        $remarks       = is_string($postedRemarks) ? trim($postedRemarks) : '';

        if ($postedMethod !== null && ! in_array($paymentMethod, ['Cash', 'Check', 'Money Order'], true)) {
            return $this->paymentActionResult($returnTo, 'Choose a valid payment method.', false);
        }
        if (mb_strlen($payorName) > 255) {
            return $this->paymentActionResult($returnTo, 'Payor name must not exceed 255 characters.', false);
        }
        if (mb_strlen($remarks) > 500) {
            return $this->paymentActionResult($returnTo, 'Remarks must not exceed 500 characters.', false);
        }

        $violation = $this->violationRecord->find($id);
        if (!$violation || ($violation['status'] ?? '') !== 'Paid') {
            return $this->paymentActionResult($returnTo, 'Paid citation ticket not found.', false);
        }

        $ticketId = trim((string) ($violation['ticket_id'] ?? ''));
        if ($ticketId === '') {
            return $this->paymentActionResult($returnTo, 'This payment is not linked to a citation ticket.', false);
        }

        $oldReceiptRaw = trim((string) ($violation['receipt_number'] ?? ''));
        $oldParts      = or_number_parts($oldReceiptRaw);
        $oldNumber     = $oldParts['number'] ?? 0;

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            // Corrections stay inside a configured booklet. Deployments that
            // have not run the series migration keep the old free-form edit.
            $series = null;
            if ($db->tableExists('orcr_sequences') && $db->fieldExists('start_number', 'orcr_sequences')) {
                $series = $this->violationRecord->findOrSeriesForNumber($newNumber, $orParts['letter'], true);
                if (! $series) {
                    $db->transRollback();
                    return $this->paymentActionResult($returnTo, 'That OR number is outside every configured OR series. Add the series first or use one of its numbers.', false);
                }
            }

            // Print the corrected OR with the booklet's width, so a 001–100
            // series stays three digits.
            $receiptNumber = or_format_number(
                $orParts['letter'],
                $newNumber,
                $series !== null
                    ? max(1, (int) ($series['number_width'] ?? 6))
                    : max(6, strlen($orParts['digits']))
            );
            if (strlen($receiptNumber) > 18) {
                $db->transRollback();
                return $this->paymentActionResult($returnTo, 'The Official Receipt (OR) number must not exceed 18 characters.', false);
            }

            // All tickets printed on the old OR move together, otherwise a
            // multi-ticket receipt would be split into different numbers.
            $groupQuery = $db->table('violations')
                ->select('id, ticket_id')
                ->where('status', 'Paid');
            if ($oldReceiptRaw !== '') {
                $groupQuery->where('receipt_number', $oldReceiptRaw);
            } else {
                $groupQuery->where('ticket_id', $ticketId);
            }
            $groupRows = $groupQuery->get()->getResultArray();

            $groupTicketIds = [];
            foreach ($groupRows as $row) {
                $rowTicketId = trim((string) ($row['ticket_id'] ?? ''));
                if ($rowTicketId !== '') {
                    $groupTicketIds[] = $rowTicketId;
                }
            }
            $groupTicketIds = array_values(array_unique($groupTicketIds));

            $numericReceiptColumn = strcasecmp($db->DBDriver, 'MySQLi') === 0
                ? 'CAST(receipt_number AS UNSIGNED)'
                : 'CAST(receipt_number AS INTEGER)';

            if ($newNumber !== $oldNumber) {
                $duplicate = $db->table('violations')
                    ->where('status', 'Paid');
                if ($orParts['letter'] !== '') {
                    $duplicate->where('receipt_number', $receiptNumber);
                } else {
                    $duplicate->where($numericReceiptColumn . ' =', $newNumber, false);
                }
                if ($duplicate->countAllResults() > 0) {
                    $db->transRollback();
                    return $this->paymentActionResult($returnTo, 'That Official Receipt (OR) number is already assigned to another citation.', false);
                }

                if ($db->table('receipt_registry')->where('receipt_no', $newNumber)->countAllResults() > 0) {
                    $db->transRollback();
                    return $this->paymentActionResult($returnTo, 'That Official Receipt (OR) number is already reserved.', false);
                }
            }

            $violationChanges = ['receipt_number' => $receiptNumber];
            if ($postedMethod !== null) {
                $violationChanges['payment_method'] = $paymentMethod;
            }
            if ($postedRemarks !== null) {
                $violationChanges['remarks'] = $remarks !== '' ? $remarks : null;
            }

            $updateQuery = $db->table('violations')
                ->where('status', 'Paid');
            if ($oldReceiptRaw !== '') {
                $updateQuery->where('receipt_number', $oldReceiptRaw);
            } else {
                $updateQuery->where('ticket_id', $ticketId);
            }
            $updated = $updateQuery->update($violationChanges);

            $registryChanges = [
                'receipt_number' => $receiptNumber,
                'updated_at'     => date('Y-m-d H:i:s'),
            ];
            if ($postedMethod !== null) {
                $registryChanges['payment_method'] = $paymentMethod;
            }
            if ($postedPayor !== null) {
                $registryChanges['payor_name'] = $payorName !== '' ? $payorName : null;
            }
            if ($postedRemarks !== null) {
                $registryChanges['remarks'] = $remarks !== '' ? $remarks : null;
            }
            $registryChanges = array_filter(
                $registryChanges,
                static fn (string $column): bool => $db->fieldExists($column, 'receipt_registry'),
                ARRAY_FILTER_USE_KEY
            );

            $oldRegistry = $oldNumber > 0
                ? $db->table('receipt_registry')->where('receipt_no', $oldNumber)->get()->getRowArray()
                : null;

            if ($oldRegistry && $oldNumber !== $newNumber) {
                $db->table('receipt_registry')->where('receipt_no', $oldNumber)->update(
                    array_merge($registryChanges, ['receipt_no' => $newNumber])
                );
            } elseif ($oldRegistry) {
                $db->table('receipt_registry')->where('receipt_no', $oldNumber)->update($registryChanges);
            } elseif (! $db->table('receipt_registry')->where('receipt_no', $newNumber)->countAllResults()) {
                $db->table('receipt_registry')->insert(array_merge([
                    'receipt_no'     => $newNumber,
                    'ticket_id'      => $groupTicketIds[0] ?? $ticketId,
                    'receipt_number' => $receiptNumber,
                    'created_at'     => date('Y-m-d H:i:s'),
                ], $registryChanges));
            }

            if ($series !== null && $newNumber > (int) ($series['last_number'] ?? 0)) {
                $this->violationRecord->advanceOrSeries($series, $newNumber);
            }

            if ($updated && $db->transStatus()) {
                $db->transCommit();
                return $this->paymentActionResult($returnTo, 'Payment details updated for every ticket on this receipt.');
            }

            $db->transRollback();
            return $this->paymentActionResult($returnTo, 'Failed to update the payment details.', false);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Payment update failed for ticket {ticket}: {message}', [
                'ticket'  => $ticketId,
                'message' => $e->getMessage(),
            ]);
            return $this->paymentActionResult($returnTo, 'Could not update the payment details due to a database error.', false);
        }
    }

    public function view($id)
    {
        $violation = $this->violationRecord->getDetailedViolation($id);

        if (!$violation) {
            return redirect()->to(base_url('violators'))->with('error', 'Violation not found.');
        }

        $allViolations = [];
        if (!empty($violation['ticket_id'])) {
            $allViolations = $this->violationRecord
                ->select('violations.*, vt.violation_name')
                ->join('violation_types vt', 'vt.id = violations.violation_type_id', 'left')
                ->where('violations.ticket_id', $violation['ticket_id'])
                ->findAll();
        }

        $data = [
            'title'          => 'Violation Details',
            'violation'      => $violation,
            'all_violations' => $allViolations,
        ];
        return view('admin/penalties/view', $data);
    }

    public function cancel($id)
    {
        $violation = $this->violationRecord->find($id);

        if (!$violation) {
            return redirect()->to(base_url('violators'))->with('error', 'Violation not found.');
        }

        if ($violation['status'] !== 'Pending') {
            return redirect()->to(base_url('violators'))->with('error', 'Only pending violations can be cancelled.');
        }

        $ticketId = trim((string) ($violation['ticket_id'] ?? ''));

        if ($this->violationRecord->cancelViolation($id)) {
            $msg = 'Violation cancelled successfully.';

            if ($ticketId !== '') {
                if ($this->violationRecord->isTctNumberReleased($ticketId)) {
                    $msg .= ' TCT number ' . tct_display_ticket_id($ticketId) . ' is available for the next new record.';
                }
            }

            return redirect()->to(base_url('violators'))->with('success', $msg);
        } else {
            return redirect()->back()->with('error', 'Failed to cancel violation.');
        }
    }

    public function delete($id = null)
    {
        $returnToHistory = $this->request->getPost('return_to_history') === '1';
        $redirectUrl = base_url($returnToHistory ? 'penalties/history' : 'cashier/pending');
        $violation = $this->violationRecord->find($id);

        if (!$violation) {
            return $this->paymentActionResult($redirectUrl, 'Violation record not found.', false);
        }

        $violatorId   = (int) ($violation['violator_id'] ?? 0);
        $deleted      = false;

        if (!empty($violation['ticket_id'])) {
            $deleted = $this->violationRecord->where('ticket_id', $violation['ticket_id'])->delete();
        } else {
            $deleted = $this->violationRecord->delete($id);
        }

        if ($deleted) {
            $this->violatorModel->pruneIfOrphan($violatorId);

            return $this->paymentActionResult($redirectUrl, 'Violation ticket deleted successfully.');
        }

        return $this->paymentActionResult($redirectUrl, 'Failed to delete violation record.', false);
    }

    /**
     * Infractions on the current ticket plus the violator's other pending
     * tickets, each with its computed total.
     *
     * @return array{0: array<string, mixed>, 1: list<array<string, mixed>>, 2: list<array<string, mixed>>}
     */
    private function prepareTicketPayment(array $violation): array
    {
        $infractions = $this->violationRecord->getTicketInfractions($violation['ticket_id'] ?? '');
        $ticketTotal = array_sum(array_map(
            static fn (array $infraction): float => (float) ($infraction['penalty_amount'] ?? 0),
            $infractions
        ));

        $violation['penalty_amount'] = $infractions === []
            ? (float) ($violation['penalty_amount'] ?? 0)
            : $ticketTotal;

        $otherTickets = [];
        foreach ($this->violationRecord->getOtherPendingTickets(
            (int) ($violation['violator_id'] ?? 0),
            (string) ($violation['ticket_id'] ?? '')
        ) as $ticket) {
            $lines = $this->violationRecord->getTicketInfractions($ticket['ticket_id'] ?? '');
            if ($lines === []) {
                continue;
            }

            $ticket['infractions']  = $lines;
            $ticket['total_amount'] = array_sum(array_map(
                static fn (array $line): float => (float) ($line['penalty_amount'] ?? 0),
                $lines
            ));
            $otherTickets[] = $ticket;
        }

        return [$violation, $infractions, $otherTickets];
    }

    private function collectorSignature(): string
    {
        $collectorId = (int) (session()->get('id') ?? 0);
        if ($collectorId <= 0) {
            return '';
        }

        $db = \Config\Database::connect();
        if (! $db->fieldExists('signature_image', 'users')) {
            return '';
        }

        $row = $db->table('users')
            ->select('signature_image')
            ->where('id', $collectorId)
            ->get()
            ->getRowArray();

        return trim((string) ($row['signature_image'] ?? ''));
    }

    private function rememberCollectorSignature(string $signature): void
    {
        $userId = (int) (session()->get('id') ?? 0);
        if ($userId <= 0 || $signature === '') {
            return;
        }

        $db = \Config\Database::connect();
        if (! $db->fieldExists('signature_image', 'users')) {
            return; // Older/restored schema; migrations add this optional column.
        }

        $db->table('users')->where('id', $userId)->update([
            'signature_image' => $signature,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    public function search()
    {
        $keyword = $this->request->getGet('q');

        if (empty($keyword)) {
            return redirect()->to(base_url('violators'));
        }

        $data = [
            'title' => 'Search Results',
            'violations' => $this->violationRecord->searchViolations($keyword),
            'keyword' => $keyword,
        ];
        return view('admin/penalties/search', $data);
    }
}
