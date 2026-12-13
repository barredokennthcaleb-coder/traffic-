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
        $data = [
            'title' => 'Penalty Management',
            'pending_violations' => $this->violationRecord
                ->select('violations.*, ' . ViolatorRecord::officerNameSql() . ' as officer_name, GROUP_CONCAT(CONCAT(violation_type, \'::\', penalty_amount) SEPARATOR \'||\') as concatenated_violations, SUM(penalty_amount) as total_penalty_sum, SUM(points) as total_points_sum')
                ->join('users', 'users.id = violations.officer_id', 'left')
                ->where('violations.status', 'Pending')
                ->groupBy('violations.ticket_id')
                ->orderBy('violations.violation_date', 'DESC')
                ->paginate(10, 'penalties'),
            'pager' => $this->violationRecord->pager,
        ];
        return view('admin/penalties/index', $data);
    }    /**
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
            return redirect()->to(base_url('penalties'))->with('error', 'Violation not found or already paid.');
        }

        $nextOrcrNumber = $this->violationRecord->getNextOrcrNumber();
        if ($nextOrcrNumber === null) {
            return redirect()->to(base_url('penalties'))->with('error', 'Official Receipt (OR) numbering is not initialized. Run the database migrations.');
        }

        // Each infraction on the ticket is collected on its own receipt line,
        // so the receipt lists every violation with its own fine.
        $infractions = $this->violationRecord->getTicketInfractions($violation['ticket_id'] ?? '');
        $ticketTotal = array_sum(array_map(
            static fn($infraction) => (float) $infraction['penalty_amount'],
            $infractions
        ));

        $violation['penalty_amount'] = $infractions === [] ? (float) $violation['penalty_amount'] : $ticketTotal;

        // Other pending tickets of the same violator can be settled under the
        // same OR. Their lines stay hidden until the collector ticks them.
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

        $collectorId = (int) (session()->get('id') ?? 0);
        $collectorSignature = '';
        if ($collectorId > 0) {
            $signatureRow = \Config\Database::connect()
                ->table('users')
                ->select('signature_image')
                ->where('id', $collectorId)
                ->get()
                ->getRowArray();
            $collectorSignature = trim((string) ($signatureRow['signature_image'] ?? ''));
        }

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
            'remarks'                      => 'permit_empty|max_length[500]',
            'collecting_officer_name'      => 'required|max_length[255]',
            'collecting_officer_signature' => 'required|max_length[5000000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $violationId   = (int) $this->request->getPost('violation_id');
        $paymentMethod = (string) $this->request->getPost('payment_method');
        $remarks       = trim((string) ($this->request->getPost('remarks') ?? ''));

        $collectingOfficerName      = preg_replace('/\s+/', ' ', trim((string) $this->request->getPost('collecting_officer_name')));
        $collectingOfficerSignature = trim((string) $this->request->getPost('collecting_officer_signature'));

        // Only accept an image data URL produced by the signature pad/uploader,
        // never arbitrary posted markup that could be echoed on the receipt.
        if (
            $collectingOfficerSignature === ''
            || preg_match('/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+\/=\s]+$/', $collectingOfficerSignature) !== 1
        ) {
            return redirect()->back()->withInput()->with('error', 'Please apply the collecting officer e-signature before recording the payment.');
        }

        $violation = $this->violationRecord->find($violationId);

        if (! $violation) {
            return redirect()->to(base_url('penalties'))->with('error', 'Violation not found.');
        }

        if (($violation['status'] ?? '') !== 'Pending') {
            return redirect()->to(base_url('penalties'))->with('error', 'This ticket is not pending payment.');
        }

        // The signature belongs to the signed-in collector, not to a name typed
        // into the form. Keep the two from drifting apart.
        $sessionName = trim((string) (session()->get('full_name') ?? ''));
        if ($sessionName === '') {
            $sessionName = trim((string) (session()->get('username') ?? ''));
        }
        if ($sessionName !== '') {
            $collectingOfficerName = $sessionName;
        }
        if ($collectingOfficerName === '') {
            $collectingOfficerName = 'Administrator';
        }

        $mainTicketId = trim((string) ($violation['ticket_id'] ?? ''));

        // Legacy rows without a TCT number still settle by violation ID.
        if ($mainTicketId === '') {
            if ($this->violationRecord->recordPayment($violationId, $paymentMethod, $remarks, null, $collectingOfficerName, $collectingOfficerSignature)) {
                $this->rememberCollectorSignature($collectingOfficerSignature);

                $amount = (float) ($violation['penalty_amount'] ?? 0);
                app_notification_record_payment_event(
                    '',
                    (int) ($violation['id'] ?? 0),
                    (string) ($violation['driver_name'] ?? ''),
                    $amount,
                    $paymentMethod,
                    $collectingOfficerName
                );

                return redirect()->to(base_url('penalties'))->with('payment_settled', 'Payment has been settled successfully!');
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
            (int) (session()->get('id') ?? 0)
        );

        if ($receiptNumber !== null) {
            $this->rememberCollectorSignature($collectingOfficerSignature);

            // One activity event per covered ticket keeps the feed useful while
            // the OR stays the single receipt document.
            foreach ($ticketIds as $ticketId) {
                $infractions = $this->violationRecord->getTicketInfractions($ticketId);
                if ($infractions === []) {
                    continue;
                }
                $amount = array_sum(array_map(
                    static fn (array $row): float => (float) ($row['penalty_amount'] ?? 0),
                    $infractions
                ));
                $first = $infractions[0];

                app_notification_record_payment_event(
                    $ticketId,
                    (int) ($first['id'] ?? 0),
                    (string) ($violation['driver_name'] ?? ''),
                    (float) $amount,
                    $paymentMethod,
                    $collectingOfficerName
                );
            }

            log_message('info', 'OR {or} recorded for tickets {tickets} by user {user}.', [
                'or'      => $receiptNumber,
                'tickets' => implode(', ', $ticketIds),
                'user'    => session()->get('id'),
            ]);

            return redirect()
                ->to(base_url('penalties/receipt/' . rawurlencode($mainTicketId)) . '?print=1&upload=1')
                ->with('success', 'Payment recorded. Print the OR, sign the hardcopy, then upload the wet-signed photo.');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to record payment. One of the selected tickets may already be paid, or they belong to different violators.');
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
            ->select('violations.*, ' . ViolatorRecord::officerNameSql() . ' as officer_name, GROUP_CONCAT(CONCAT(violation_type, \'::\', penalty_amount) SEPARATOR \'||\') as concatenated_violations, SUM(penalty_amount) as total_penalty_sum, SUM(points) as total_points_sum, MAX(rr.receipt_no) AS registry_receipt_no, MAX(rr.paid_at) AS receipt_paid_at, MAX(CASE WHEN rr.wet_signed_image IS NOT NULL AND rr.wet_signed_image <> \'\' THEN 1 ELSE 0 END) AS has_wet_proof')
            ->join('users', 'users.id = violations.officer_id', 'left')
            ->join('receipt_registry rr', 'rr.receipt_number = violations.receipt_number', 'left')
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
            'pending_wet_proofs' => $this->violationRecord->getPendingWetSignatureCount(),
        ];

        return view('admin/penalties/history', $data);
    }

    public function wetSignatures()
    {
        $perPage = 15;
        $total   = $this->violationRecord->getPendingWetSignatureCount();
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        if ($total > 0) {
            $page = min($page, (int) ceil($total / $perPage));
        }

        $receipts = $this->violationRecord->getPendingWetSignatures($perPage, ($page - 1) * $perPage);

        foreach ($receipts as $index => $receipt) {
            $tickets = $this->violationRecord->getReceiptTickets((string) ($receipt['receipt_number'] ?? ''));
            $receipts[$index]['tickets']      = $tickets;
            $receipts[$index]['first_ticket'] = $tickets[0] ?? '';
        }

        $pager = service('pager');
        $pager->store('wet_signatures', $page, $perPage, $total, 0);

        return view('admin/penalties/wet_signatures', [
            'title'         => 'Wet-signed ORs',
            'receipts'      => $receipts,
            'pager'         => $pager,
            'pending_count' => $total,
        ]);
    }

    public function uploadWetSignature($receiptNo = null)
    {
        $receiptNo = (int) $receiptNo;
        $target    = $this->wetProofRedirectTarget();
        $db = \Config\Database::connect();

        $registry = $db->table('receipt_registry')
            ->where('receipt_no', $receiptNo)
            ->get()
            ->getRowArray();

        if (! $registry || empty($registry['paid_at'])) {
            return redirect()->to($target)->with('error', 'This receipt is not waiting for a wet-signed copy.');
        }

        $file = $this->request->getFile('wet_signed_image');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->to($target)->with('error', 'Choose a photo or scan of the wet-signed OR.');
        }

        if ($file->getSize() > 6 * 1024 * 1024) {
            return redirect()->to($target)->with('error', 'The wet-signed photo must be 6 MB or smaller.');
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return redirect()->to($target)->with('error', 'Upload a JPG, PNG, or WebP photo/scan.');
        }

        $tempPath = $file->getTempName();
        if (@getimagesize($tempPath) === false) {
            return redirect()->to($target)->with('error', 'The uploaded file is not a readable image.');
        }

        $bytes = file_get_contents($tempPath);
        if ($bytes === false || $bytes === '') {
            return redirect()->to($target)->with('error', 'The uploaded image could not be read.');
        }

        $saved = $this->violationRecord->saveWetSignature(
            $receiptNo,
            'data:' . $mime . ';base64,' . base64_encode($bytes)
        );

        if (! $saved) {
            return redirect()->to($target)->with('error', 'Could not save the wet-signed copy. Please try again.');
        }

        return redirect()->to($target)->with('success', 'Wet-signed OR uploaded. The payment record is complete.');
    }

    /**
     * Keep receipt uploads on the receipt (without auto-print) and queue uploads
     * on the queue. Only admin proof paths are accepted as return targets.
     */
    private function wetProofRedirectTarget(): string
    {
        $returnTo = trim((string) ($this->request->getPost('return_to') ?? ''));
        if ($returnTo !== '' && preg_match('#^penalties/(?:receipt/[A-Za-z0-9%_.~-]+|wet-signatures)$#', $returnTo) === 1) {
            return base_url($returnTo);
        }

        return base_url('penalties/wet-signatures');
    }

    public function reverse($id = null)
    {
        $violation = $this->violationRecord->find($id);

        if (!$violation || $violation['status'] !== 'Paid') {
            return redirect()->to(base_url('penalties/history'))->with('error', 'Violation not found or not in Paid status.');
        }

        $receiptNumber = trim((string) ($violation['receipt_number'] ?? ''));
        $updateData = [
            'status'                       => 'Pending',
            'paid_date'                    => null,
            'payment_method'               => null,
            'receipt_number'               => null,
            'collecting_officer_name'      => null,
            'collecting_officer_signature' => null,
        ];

        $reversed = false;
        if (!empty($violation['ticket_id'])) {
            // Only Paid rows are reversed: Cancelled infractions on the ticket
            // must never be resurrected to Pending.
            $reversed = $this->violationRecord->where('ticket_id', $violation['ticket_id'])->where('status', 'Paid')->set($updateData)->update();
        } else {
            $reversed = $this->violationRecord->where('id', $id)->where('status', 'Paid')->set($updateData)->update();
        }

        if ($reversed) {
            $this->releaseReceiptProofIfUnused($receiptNumber);

            return redirect()->to(base_url('penalties/history'))->with('success', 'Payment has been reversed and ticket is now Pending.');
        }

        return redirect()->to(base_url('penalties/history'))->with('error', 'Failed to reverse payment.');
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
            'is_admin_receipt' => true,
            'auto_print'       => $this->request->getGet('print') === '1',
            'just_recorded'    => $this->request->getGet('upload') === '1',
            'payment_receipt'  => $receiptNumber !== ''
                ? $this->violationRecord->getReceiptRegistryByNumber($receiptNumber)
                : null,
        ]);
    }

    public function updateReceiptNumber($id = null)
    {
        $postedReceiptNumber = $this->request->getPost('receipt_number');
        $receiptNumber = is_string($postedReceiptNumber) ? trim($postedReceiptNumber) : '';
        if (
            $receiptNumber === ''
            || ! ctype_digit($receiptNumber)
            || (int) $receiptNumber < 1
            || strlen($receiptNumber) > 18
        ) {
            return redirect()->to(base_url('penalties/history'))->with('error', 'Enter a valid numeric Official Receipt (OR) number greater than zero (up to 18 digits).');
        }

        $violation = $this->violationRecord->find($id);
        if (!$violation || ($violation['status'] ?? '') !== 'Paid') {
            return redirect()->to(base_url('penalties/history'))->with('error', 'Paid citation ticket not found.');
        }

        $ticketId = trim((string) ($violation['ticket_id'] ?? ''));
        if ($ticketId === '') {
            return redirect()->to(base_url('penalties/history'))->with('error', 'This payment is not linked to a citation ticket.');
        }

        $oldReceiptRaw = trim((string) ($violation['receipt_number'] ?? ''));
        $oldNumber     = ctype_digit($oldReceiptRaw) ? (int) $oldReceiptRaw : 0;
        $newNumber     = (int) $receiptNumber;

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $lockSuffix = strcasecmp($db->DBDriver, 'MySQLi') === 0 ? ' FOR UPDATE' : '';
            $sequence = $db->query(
                'SELECT last_number, number_width FROM orcr_sequences WHERE id = 1' . $lockSuffix
            )->getRowArray();
            if (! $sequence) {
                $db->transRollback();
                return redirect()->to(base_url('penalties/history'))->with('error', 'Official Receipt (OR) sequence is not initialized. Run the database migrations.');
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
                    ->where('status', 'Paid')
                    ->where($numericReceiptColumn . ' =', $newNumber, false);
                if ($duplicate->countAllResults() > 0) {
                    $db->transRollback();
                    return redirect()->to(base_url('penalties/history'))->with('error', 'That Official Receipt (OR) number is already assigned to another citation.');
                }

                if ($db->table('receipt_registry')->where('receipt_no', $newNumber)->countAllResults() > 0) {
                    $db->transRollback();
                    return redirect()->to(base_url('penalties/history'))->with('error', 'That Official Receipt (OR) number is already reserved.');
                }
            }

            $updateQuery = $db->table('violations')
                ->where('status', 'Paid');
            if ($oldReceiptRaw !== '') {
                $updateQuery->where('receipt_number', $oldReceiptRaw);
            } else {
                $updateQuery->where('ticket_id', $ticketId);
            }
            $updated = $updateQuery->update(['receipt_number' => $receiptNumber]);

            $oldRegistry = $oldNumber > 0
                ? $db->table('receipt_registry')->where('receipt_no', $oldNumber)->get()->getRowArray()
                : null;

            if ($oldRegistry && $oldNumber !== $newNumber) {
                $db->table('receipt_registry')->where('receipt_no', $oldNumber)->update([
                    'receipt_no'     => $newNumber,
                    'receipt_number' => $receiptNumber,
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
            } elseif ($oldRegistry) {
                $db->table('receipt_registry')->where('receipt_no', $oldNumber)->update([
                    'receipt_number' => $receiptNumber,
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
            } elseif (! $db->table('receipt_registry')->where('receipt_no', $newNumber)->countAllResults()) {
                $db->table('receipt_registry')->insert([
                    'receipt_no'     => $newNumber,
                    'ticket_id'      => $groupTicketIds[0] ?? $ticketId,
                    'receipt_number' => $receiptNumber,
                    'created_at'     => date('Y-m-d H:i:s'),
                ]);
            }

            $lastNumber = (int) $sequence['last_number'];
            $numberWidth = max((int) $sequence['number_width'], strlen($receiptNumber));
            if ($newNumber > $lastNumber || $numberWidth > (int) $sequence['number_width']) {
                $db->table('orcr_sequences')->where('id', 1)->update([
                    'last_number'  => max($lastNumber, $newNumber),
                    'number_width' => $numberWidth,
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            if ($updated && $db->transStatus()) {
                $db->transCommit();
                return redirect()->to(base_url('penalties/history'))->with('success', 'Official Receipt (OR) number updated for every ticket on this receipt.');
            }

            $db->transRollback();
            return redirect()->to(base_url('penalties/history'))->with('error', 'Failed to update the Official Receipt (OR) number.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Official Receipt (OR) update failed for ticket {ticket}: {message}', [
                'ticket'  => $ticketId,
                'message' => $e->getMessage(),
            ]);
            return redirect()->to(base_url('penalties/history'))->with('error', 'Could not update the Official Receipt (OR) number due to a database error.');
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
        $redirectUrl = base_url($returnToHistory ? 'penalties/history' : 'penalties');
        $violation = $this->violationRecord->find($id);

        if (!$violation) {
            return redirect()->to($redirectUrl)->with('error', 'Violation record not found.');
        }

        $violatorId   = (int) ($violation['violator_id'] ?? 0);
        $receiptNumber = trim((string) ($violation['receipt_number'] ?? ''));
        $deleted      = false;

        if (!empty($violation['ticket_id'])) {
            $deleted = $this->violationRecord->where('ticket_id', $violation['ticket_id'])->delete();
        } else {
            $deleted = $this->violationRecord->delete($id);
        }

        if ($deleted) {
            $this->violatorModel->pruneIfOrphan($violatorId);
            $this->releaseReceiptProofIfUnused($receiptNumber);

            return redirect()->to($redirectUrl)->with('success', 'Violation ticket deleted successfully.');
        }

        return redirect()->to($redirectUrl)->with('error', 'Failed to delete violation record.');
    }

    private function rememberCollectorSignature(string $signature): void
    {
        $userId = (int) (session()->get('id') ?? 0);
        if ($userId <= 0 || $signature === '') {
            return;
        }

        $db = \Config\Database::connect();
        $db->table('users')->where('id', $userId)->update([
            'signature_image' => $signature,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * A reversed/deleted payment no longer needs its wet-signed proof. Keep the
     * OR number reserved but clear the receipt header so it drops out of the
     * proof queue.
     */
    private function releaseReceiptProofIfUnused(string $receiptNumber): void
    {
        $receiptNumber = trim($receiptNumber);
        if ($receiptNumber === '') {
            return;
        }

        $db = \Config\Database::connect();
        if (! $db->tableExists('receipt_registry')) {
            return;
        }

        $stillPaid = $db->table('violations')
            ->where('receipt_number', $receiptNumber)
            ->where('status', 'Paid')
            ->countAllResults();

        if ($stillPaid > 0) {
            return;
        }

        $db->table('receipt_registry')
            ->where('receipt_number', $receiptNumber)
            ->update([
                'collector_id'         => null,
                'collector_name'       => null,
                'collector_signature'  => null,
                'payment_method'       => null,
                'total_amount'         => null,
                'remarks'              => null,
                'paid_at'              => null,
                'wet_signed_image'     => null,
                'wet_signed_at'        => null,
                'updated_at'           => date('Y-m-d H:i:s'),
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
