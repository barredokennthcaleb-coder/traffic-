<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\RecoveryCodeService;
use App\Libraries\RememberMe;
use App\Models\PasswordResetRequestModel;
use App\Models\UserModel;
use App\Models\ViolatorRecord;

class UserController extends BaseController
{
    /** The same three field-status options the enforcer can pick in the officer portal. */
    private const DUTY_STATUSES = ['Active Patrol', 'On Break', 'Off Duty'];

    protected $userModel;
    protected $violationModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->violationModel = new ViolatorRecord();
    }

    public function index()
    {
        $role = (string) ($this->request->getGet('role') ?? '');
        $allowedRoles = ['admin', 'enforcer'];

        if ($role !== '' && ! in_array($role, $allowedRoles, true)) {
            $role = '';
        }

        // Duty status belongs to enforcers only, so picking one narrows the
        // list to enforcers even when no role filter was supplied.
        $duty = (string) ($this->request->getGet('duty') ?? '');
        if ($duty !== '' && ! in_array($duty, self::DUTY_STATUSES, true)) {
            $duty = '';
        }
        if ($duty !== '') {
            $role = 'enforcer';
        }

        // Server-side search covers every page, not just the rendered one. The
        // list view sends this on a debounced keystroke and swaps only the
        // results region, so typing never triggers a full page navigation.
        $search = trim((string) ($this->request->getGet('search') ?? ''));

        // Counts first: countAllResults() resets the shared builder state, so
        // the role filter for the paginated list must be applied afterwards.
        // An AJAX refresh replaces only the results fragment, so those six
        // dashboard counts would be pure overhead on every keystroke.
        $isPartial = $this->request->isAJAX();

        $stats = [];
        if (! $isPartial) {
            // One grouped query replaces the previous seven count round-trips
            // (total, two roles, and four duty states). The user directory is
            // a small table today, but the aggregate stays constant-cost as it
            // grows and keeps the full-page render fast.
            $counts = $this->userModel
                ->select('role, duty_status, COUNT(*) AS aggregate')
                ->whereIn('role', $allowedRoles)
                ->groupBy(['role', 'duty_status'])
                ->findAll();

            $stats = [
                'total'    => 0,
                'admin'    => 0,
                'enforcer' => 0,
                'duty'     => array_fill_keys(self::DUTY_STATUSES, 0),
            ];

            foreach ($counts as $row) {
                $count = (int) ($row['aggregate'] ?? 0);
                $rowRole = (string) ($row['role'] ?? '');
                $stats['total'] += $count;

                if ($rowRole === 'admin') {
                    $stats['admin'] += $count;
                }

                if ($rowRole === 'enforcer') {
                    $stats['enforcer'] += $count;
                    $dutyStatus = (string) ($row['duty_status'] ?? '');
                    if (array_key_exists($dutyStatus, $stats['duty'])) {
                        $stats['duty'][$dutyStatus] += $count;
                    }
                }
            }
        }

        if ($role !== '') {
            $this->userModel->where('role', $role);
        } else {
            $this->userModel->whereIn('role', $allowedRoles);
        }
        if ($duty !== '') {
            $this->userModel->where('duty_status', $duty);
        }
        if ($search !== '') {
            $this->userModel->groupStart()
                ->like('username', $search)
                ->orLike('email', $search)
                ->orLike('firstname', $search)
                ->orLike('lastname', $search)
                ->orLike('name_suffix', $search)
                ->groupEnd();
        }

        // The review queue no longer has its own sidebar row. Surface the
        // pending count here so it is still visible from the screen admins use
        // to manage accounts.
        $pendingPasswordRequests = 0;
        if (! $isPartial) {
            try {
                $pendingPasswordRequests = (new PasswordResetRequestModel())
                    ->where('status', 'pending')
                    ->countAllResults();
            } catch (\Throwable $e) {
                log_message('error', 'Pending password request count could not be read: {message}', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $data = [
            'title'                   => 'User Management',
            'selectedRole'            => $role,
            'selectedDuty'            => $duty,
            'selectedSearch'          => $search,
            'dutyStatuses'            => self::DUTY_STATUSES,
            'stats'                   => $stats,
            'pendingPasswordRequests' => $pendingPasswordRequests,
            'users'                   => $this->userModel->paginate(10, 'users'),
            'pager'                   => $this->userModel->pager,
        ];

        // A search/filter/pagination refresh gets only the rows, cards and
        // pager — not the 300 KB page chrome, inline CSS, modals and scripts.
        if ($isPartial) {
            return view('admin/users/_results', $data);
        }

        return view('admin/users/index', $data);
    }

    /**
     * Read-only duty status feed for User Management.
     *
     * Duty status belongs to the enforcer: it is set from the officer portal's
     * Field Status dialog only. An admin never writes it — the list simply
     * reads it and polls this endpoint so the badges always reflect whatever
     * the enforcer last set.
     */
    public function dutyStatusApi()
    {
        $enforcers = $this->userModel
            ->select('id, duty_status')
            ->where('role', 'enforcer')
            ->findAll();

        $statuses = [];
        foreach ($enforcers as $enforcer) {
            $statuses[(int) $enforcer['id']] = (string) ($enforcer['duty_status'] ?? 'Off Duty');
        }

        return $this->response->setJSON([
            'success'  => true,
            'statuses' => $statuses,
        ]);
    }

    public function viewDriver($id = null)
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] !== 'driver') {
            return redirect()->to($this->usersPath() . '?role=driver')->with('error', 'Driver not found.');
        }

        $data = [
            'title' => 'Driver Details: ' . $user['username'],
            'user'  => $user,
            'violations' => $this->violationModel->where('driver_name', $user['username'])->findAll(),
        ];
        return view('admin/users/view_driver', $data);
    }

    public function viewEnforcer($id = null)
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] !== 'enforcer') {
            return redirect()->to($this->usersPath() . '?role=enforcer')->with('error', 'Traffic enforcer not found.');
        }

        // Same officer attribution as the reports: officer_id first, then the
        // account that created the citation for legacy rows.
        $records = $this->violationModel
            ->select('violations.*, ' . ViolatorRecord::officerNameSql() . ' as officer_name')
            ->join('users', 'users.id = COALESCE(violations.officer_id, violations.created_by)', 'left')
            ->where('COALESCE(violations.officer_id, violations.created_by)', (int) $id)
            ->orderBy('violations.violation_date', 'DESC')
            ->findAll();

        // Assessed fines only: a cancelled citation is void and adds no money
        // anywhere, so assessed = paid + pending.
        $totalAssessedAmount = 0.0;
        foreach ($records as $record) {
            if (($record['status'] ?? '') !== 'Cancelled') {
                $totalAssessedAmount += (float) ($record['penalty_amount'] ?? 0);
            }
        }

        // Group by violator first, then keep every ticket underneath that
        // person. A driver caught on several dates appears once, with all of
        // their issued citations available in the expanded row.
        $violatorGroups = [];

        foreach ($records as $record) {
            $violatorId  = (int) ($record['violator_id'] ?? 0);
            $firstName   = trim((string) ($record['first_name'] ?? ''));
            $lastName    = trim((string) ($record['last_name'] ?? ''));
            $driverName  = trim((string) ($record['driver_name'] ?? ''));
            $displayName = trim($firstName . ' ' . $lastName);

            if ($displayName === '') {
                $displayName = $driverName !== '' ? $driverName : 'Unknown Violator';
            }

            // The linked violator id is the registry identity. Legacy rows
            // without one fall back to the normalised name + plate.
            $normalName = preg_replace('/\s+/', ' ', $displayName) ?? $displayName;
            $nameKey    = mb_strtolower($normalName);
            $plateKey   = strtoupper(trim((string) ($record['license_plate'] ?? '')));
            $groupKey   = $violatorId > 0 ? 'v' . $violatorId : 'n' . $nameKey . '|' . $plateKey;

            if (! isset($violatorGroups[$groupKey])) {
                $violatorGroups[$groupKey] = [
                    'violator_id'      => $violatorId,
                    'display_name'     => $displayName,
                    'driver_name'      => $driverName,
                    'plates'           => [],
                    'tickets'          => [],
                    'ticket_count'     => 0,
                    'infraction_count' => 0,
                    'total_amount'     => 0.0,
                    'assessed_amount'  => 0.0,
                    'latest_date'      => null,
                ];
            }

            $group =& $violatorGroups[$groupKey];

            $plate = trim((string) ($record['license_plate'] ?? ''));
            if ($plate !== '') {
                $group['plates'][$plate] = true;
            }

            $ticketId  = trim((string) ($record['ticket_id'] ?? ''));
            $ticketKey = $ticketId !== '' ? $ticketId : 'single_' . $record['id'];

            if (! isset($group['tickets'][$ticketKey])) {
                $group['tickets'][$ticketKey] = [
                    'id'             => (int) $record['id'],
                    'ticket_id'      => $ticketId !== '' ? tct_display_ticket_id($ticketId) : 'N/A',
                    'status'         => (string) ($record['status'] ?? 'Pending'),
                    'statuses'       => [],
                    'violation_date' => $record['violation_date'] ?? null,
                    'latest_date'    => $record['violation_date'] ?? null,
                    'total_amount'   => 0.0,
                    'infractions'    => [],
                ];
            }

            $ticket =& $group['tickets'][$ticketKey];

            $recordStatus = (string) ($record['status'] ?? 'Pending');
            $ticket['statuses'][$recordStatus] = true;

            // A ticket is only settled when every offense line is paid; one
            // pending line keeps the whole citation open.
            if ($recordStatus === 'Pending') {
                $ticket['status'] = 'Pending';
            }

            $penalty = (float) ($record['penalty_amount'] ?? 0);
            $ticket['total_amount'] += $penalty;
            $ticket['infractions'][] = [
                'id'             => (int) $record['id'],
                'violation_type' => $record['violation_type'] ?? '-',
                'penalty_amount' => $penalty,
                'status'         => $recordStatus,
            ];

            if (! empty($record['violation_date'])) {
                $date = (string) $record['violation_date'];
                if ($ticket['latest_date'] === null || $date > $ticket['latest_date']) {
                    $ticket['latest_date'] = $date;
                }
                if ($group['latest_date'] === null || $date > $group['latest_date']) {
                    $group['latest_date'] = $date;
                }
            }

            $group['total_amount'] += $penalty;
            if ($recordStatus !== 'Cancelled') {
                $group['assessed_amount'] += $penalty;
            }
            $group['infraction_count']++;

            unset($group, $ticket);
        }

        // Resolve each ticket's final status from all of its offense lines,
        // then roll the tickets up into the person's overall standing. The
        // rule is exclusive: all cancelled -> Cancelled, any pending ->
        // Pending, otherwise Paid.
        $totalTickets     = 0;
        $pendingTickets   = 0;
        $paidTickets      = 0;
        $cancelledTickets = 0;

        foreach ($violatorGroups as &$group) {
            $group['tickets'] = array_values($group['tickets']);
            $group['ticket_count'] = count($group['tickets']);
            $group['plates'] = array_keys($group['plates']);

            $pendingInGroup   = 0;
            $paidInGroup      = 0;
            $cancelledInGroup = 0;

            foreach ($group['tickets'] as &$ticket) {
                $statuses = $ticket['statuses'] ?? [];

                if (isset($statuses['Pending'])) {
                    $ticket['status'] = 'Pending';
                } elseif (isset($statuses['Paid'])) {
                    $ticket['status'] = 'Paid';
                } elseif (isset($statuses['Cancelled'])) {
                    $ticket['status'] = 'Cancelled';
                } else {
                    $ticket['status'] = 'Pending';
                }

                unset($ticket['statuses']);

                if ($ticket['status'] === 'Pending') {
                    $pendingInGroup++;
                    $pendingTickets++;
                } elseif ($ticket['status'] === 'Paid') {
                    $paidInGroup++;
                    $paidTickets++;
                } else {
                    $cancelledInGroup++;
                    $cancelledTickets++;
                }

                $totalTickets++;
            }
            unset($ticket);

            $group['pending_tickets']   = $pendingInGroup;
            $group['paid_tickets']      = $paidInGroup;
            $group['cancelled_tickets'] = $cancelledInGroup;

            if ($group['ticket_count'] > 0 && $cancelledInGroup === $group['ticket_count']) {
                $group['status'] = 'Cancelled';
            } elseif ($pendingInGroup > 0) {
                $group['status'] = 'Pending';
            } elseif ($paidInGroup > 0) {
                $group['status'] = 'Paid';
            } else {
                $group['status'] = 'Pending';
            }

            // Newest ticket first inside the expanded citations list.
            usort($group['tickets'], static fn ($a, $b) =>
                strcmp((string) ($b['latest_date'] ?? ''), (string) ($a['latest_date'] ?? ''))
            );
        }
        unset($group);

        $violatorGroups = array_values($violatorGroups);

        usort($violatorGroups, static fn ($a, $b) =>
            strcmp((string) ($b['latest_date'] ?? ''), (string) ($a['latest_date'] ?? ''))
        );

        $totalViolators     = count($violatorGroups);
        $pendingViolators   = count(array_filter($violatorGroups, static fn ($group) => ($group['status'] ?? '') === 'Pending'));
        $paidViolators      = count(array_filter($violatorGroups, static fn ($group) => ($group['status'] ?? '') === 'Paid'));
        $cancelledViolators = count(array_filter($violatorGroups, static fn ($group) => ($group['status'] ?? '') === 'Cancelled'));

        $data = [
            'title'               => 'Traffic Enforcer Profile: ' . $user['username'],
            'user'                => $user,
            'records'             => $records,
            'violatorGroups'      => $violatorGroups,
            'totalViolators'      => $totalViolators,
            'totalTickets'        => $totalTickets,
            'totalInfractions'    => count($records),
            'pendingViolators'    => $pendingViolators,
            'paidViolators'       => $paidViolators,
            'cancelledViolators'  => $cancelledViolators,
            'pendingTickets'      => $pendingTickets,
            'paidTickets'         => $paidTickets,
            'cancelledTickets'    => $cancelledTickets,
            'totalAssessedAmount' => $totalAssessedAmount,
        ];

        return view('admin/users/view_enforcer', $data);
    }

    /**
     * Register a Gmail account from the User Management directory modal.
     *
     * Privacy by design: the administrator never chooses, sees, or stores a
     * password. A long random secret is hashed by UserModel, and the owner
     * sets their own private password with a one-time setup code. Profile
     * details are entirely opt-in and blank fields are stored as null, so
     * no personal data is kept that was not explicitly entered.
     */
    public function registerGmail()
    {
        $fillProfile = $this->request->getPost('fill_profile') === '1';

        $rules = [
            'email' => 'required|valid_email|is_unique[users.email]',
            'role'  => 'required|in_list[admin,enforcer]',
            'assigned_station' => 'permit_empty|max_length[255]',
            'assigned_area' => 'permit_empty|max_length[255]',
        ];

        // Personal details are opt-in and every field is optional. Only
        // supplied values are validated; blanks are stored as null rather
        // than empty placeholders, so unnecessary data is never collected.
        if ($fillProfile) {
            $rules += [
                'firstname'        => 'permit_empty|max_length[100]',
                'lastname'         => 'permit_empty|max_length[100]',
                'middle_initial'   => 'permit_empty|max_length[10]',
                'name_suffix'      => 'permit_empty|max_length[20]',
                'birthdate'        => 'permit_empty|valid_date',
                'address'          => 'permit_empty|max_length[255]',
                'contact_number'   => 'permit_empty|max_length[20]',
                'license_number'   => 'permit_empty|max_length[50]',
            ];
        }

        $errors = [];

        if (! $this->validate($rules)) {
            $errors = $this->validator->getErrors();
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $role  = (string) $this->request->getPost('role');

        // Access is limited to Gmail accounts, matching the sign-in policy.
        // The check is skipped when the address already failed format or
        // uniqueness validation, so the field keeps its first, clearest error.
        if (! isset($errors['email']) && ! $this->isGmailAddress($email)) {
            $errors['email'] = 'Only Gmail addresses (@gmail.com) can be registered.';
        }

        // Gmail ignores dots in the local part and anything after a plus
        // sign, so those aliases share one mailbox. The exact-email unique
        // rule cannot see that; reject the alias while preserving the first,
        // clearest email error.
        if (! isset($errors['email'])) {
            $aliasOwner = $this->findGmailAliasOwner($email);
            if ($aliasOwner !== null) {
                $errors['email'] = 'That Gmail address belongs to the same mailbox as the existing account "'
                    . $aliasOwner['username'] . '".';
            }
        }

        $birthdate = null;
        $age       = null;

        if ($fillProfile) {
            $birthdate = trim((string) $this->request->getPost('birthdate'));

            if ($birthdate !== '' && ! isset($errors['birthdate'])) {
                $age = $this->ageFromBirthdate($birthdate);

                if ($age === null) {
                    $errors['birthdate'] = 'Enter a valid birthdate in the past (age 1–120).';
                }
            }

            if ($birthdate === '') {
                $birthdate = null;
            }
        }

        $contactNumber = null;
        if ($fillProfile) {
            $rawContact    = $this->request->getPost('contact_number');
            $contactNumber = is_string($rawContact) ? trim($rawContact) : null;

            if ($contactNumber !== null
                && $contactNumber !== ''
                && ! isset($errors['contact_number'])
                && ! preg_match('/^[0-9+().\-\s]{7,20}$/', $contactNumber)
            ) {
                $errors['contact_number'] = 'Enter a valid contact number (7–20 characters; digits, spaces, +, -, and parentheses only).';
            }

            if ($contactNumber === '') {
                $contactNumber = null;
            }
        }

        if ($errors !== []) {
            return $this->registrationErrorResponse($errors);
        }

        // Privacy: the admin cannot set or learn the password. A random
        // secret is hashed by UserModel; only the owner can choose a real
        // password by redeeming the one-time setup code below.
        $password  = bin2hex(random_bytes(24));
        $setupCode = strtoupper(implode('-', str_split(bin2hex(random_bytes(6)), 4)));

        // Normalize optional details to null so blank inputs leave no data.
        $cleanOptional = static function ($value): ?string {
            $value = trim((string) $value);

            return $value === '' ? null : $value;
        };

        $firstname = $fillProfile ? $cleanOptional($this->request->getPost('firstname')) : null;
        $lastname  = $fillProfile ? $cleanOptional($this->request->getPost('lastname')) : null;
        $middle    = $fillProfile ? $cleanOptional($this->request->getPost('middle_initial')) : null;
        $suffix    = $fillProfile ? user_name_suffix($cleanOptional($this->request->getPost('name_suffix'))) : null;
        $address   = $fillProfile ? $cleanOptional($this->request->getPost('address')) : null;
        $license   = $fillProfile ? $cleanOptional($this->request->getPost('license_number')) : null;

        // Work assignment is part of the enforcer account, not the optional
        // personal details, so it can be filled in even when the admin skips
        // the profile section. Admin accounts never carry a duty station.
        $assignedStation = $role === 'enforcer' ? $cleanOptional($this->request->getPost('assigned_station')) : null;
        $assignedArea    = $role === 'enforcer' ? $cleanOptional($this->request->getPost('assigned_area')) : null;

        $data = [
            'username'             => $this->uniqueUsernameFromEmail($email),
            'email'                => $email,
            'password'             => $password,
            'role'                 => $role,
            'status'               => 'active',
            'firstname'            => $firstname,
            'lastname'             => $lastname,
            'middle_initial'       => $middle,
            'name_suffix'          => $suffix !== '' ? $suffix : null,
            'age'                  => $age,
            'birthdate'            => $birthdate,
            'address'              => $address,
            'contact_number'       => $contactNumber,
            'license_number'       => $license,
            'assigned_station'     => $assignedStation,
            'assigned_area'        => $assignedArea,
            'recovery_code_hash'       => password_hash($this->normalizeRecoveryCode($setupCode), PASSWORD_DEFAULT),
            'recovery_code_set_at'     => date('Y-m-d H:i:s'),
            'recovery_code_expires_at' => date('Y-m-d H:i:s', strtotime('+' . RecoveryCodeService::SETUP_CODE_TTL_HOURS . ' hours')),
        ];

        if (! $this->userModel->save($data)) {
            return $this->registrationErrorResponse(
                $this->userModel->errors() ?: ['email' => 'The account could not be created. Please try again.']
            );
        }

        $userId   = (int) $this->userModel->getInsertID();
        $fullName = trim(implode(' ', array_filter([$firstname, $middle, $lastname, $suffix], static fn ($part) => $part !== null && $part !== '')));

        log_message('info', 'Gmail account {username} ({email}, role {role}) registered by admin {admin} from IP {ip}.', [
            'username' => $data['username'],
            'email'    => $email,
            'role'     => $role,
            'admin'    => session()->get('id'),
            'ip'       => $this->request->getIPAddress(),
        ]);

        $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
        app_notification_record_system_event(
            'account-created',
            'New account created',
            $adminName . ' created a ' . $role . ' account for ' . $email . '.',
            [
                'user_id' => $userId,
                'email'   => $email,
                'role'    => $role,
                'url'     => base_url('users?role=' . rawurlencode($role)),
                'icon'    => 'bi-person-plus-fill',
                'details' => ['source' => 'gmail-registration'],
            ]
        );

        // AJAX: the directory modal shows the code once, with copy buttons.
        // Never let a proxy or the browser cache a one-time credential.
        if ($this->request->isAJAX()) {
            $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

            return $this->response->setJSON([
                'success'   => true,
                'message'   => 'Gmail account registered.',
                'user'      => [
                    'id'        => $userId,
                    'username'  => $data['username'],
                    'email'     => $email,
                    'role'      => $role,
                    'full_name' => $fullName,
                ],
                'setup_code'           => $setupCode,
                'login_url'            => parse_url(base_url('login'), PHP_URL_PATH) ?: '/login',
                'forgot_password_url'  => parse_url(base_url('forgot-password'), PHP_URL_PATH) ?: '/forgot-password',
            ]);
        }

        // No-JS fallback: reuse the one-time code banner on the directory.
        session()->setFlashdata('recovery_code_once', [
            'username'           => $data['username'],
            'code'               => $setupCode,
            'expires_at_display' => \App\Libraries\RecoveryCodeService::displayTime(
                date('Y-m-d H:i:s', strtotime('+' . RecoveryCodeService::SETUP_CODE_TTL_HOURS . ' hours'))
            ),
        ]);

        $flash = 'Gmail account registered. Hand the one-time setup code to ' . $data['username'] . '.';

        return redirect()->to($this->usersPath() . '?role=' . $role)->with('success', $flash);
    }

    /**
     * Live Gmail availability check for the Add New User modal.
     *
     * The modal calls this on a debounced keystroke so the admin sees a
     * duplicate — including a Gmail dot/plus alias of an existing mailbox —
     * before submitting. registerGmail() remains the source of truth.
     */
    public function checkEmail()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $this->isGmailAddress($email)) {
            return $this->response->setJSON([
                'success'   => true,
                'valid'     => false,
                'available' => false,
                'message'   => 'Use a Gmail address ending in @gmail.com.',
            ]);
        }

        $existing = $this->userModel
            ->select('id, username, email, role')
            ->where('email', $email)
            ->first();

        if (! $existing) {
            $existing = $this->findGmailAliasOwner($email);
        }

        if ($existing) {
            $sameMailbox = strtolower((string) $existing['email']) !== $email;

            return $this->response->setJSON([
                'success'   => true,
                'valid'     => true,
                'available' => false,
                'message'   => $sameMailbox
                    ? 'This Gmail address belongs to the same mailbox as an existing account.'
                    : 'This Gmail address is already registered.',
                'user'      => [
                    'id'       => (int) $existing['id'],
                    'username' => (string) $existing['username'],
                    'email'    => (string) $existing['email'],
                    'role'     => (string) $existing['role'],
                ],
            ]);
        }

        return $this->response->setJSON([
            'success'   => true,
            'valid'     => true,
            'available' => true,
            'message'   => 'Gmail address is available.',
        ]);
    }

    /**
     * Generate a directory-safe username from the Gmail local part
     * (e.g. juan.dela.cruz@gmail.com → juandelacruz), then add a numeric
     * suffix only when that handle is already taken.
     */
    private function uniqueUsernameFromEmail(string $email): string
    {
        $local = (string) strstr($email, '@', true);
        $base  = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $local));

        if (strlen($base) < 3) {
            $base = 'user' . $base;
        }

        $base      = substr($base, 0, 92);
        $candidate = $base;
        $suffix    = 1;

        while ($this->userModel->where('username', $candidate)->countAllResults() > 0) {
            $suffix++;
            $tail      = (string) $suffix;
            $candidate = substr($base, 0, 100 - strlen($tail)) . $tail;
        }

        return $candidate;
    }

    /**
     * Whole-year age from a Y-m-d birthdate, or null when the date is
     * invalid, in the future, or outside the accepted 1–120 range.
     */
    private function ageFromBirthdate(string $birthdate): ?int
    {
        $birthdate = trim($birthdate);
        if ($birthdate === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthdate);
        $last = \DateTimeImmutable::getLastErrors();

        if ($date === false || ($last !== false && ($last['warning_count'] > 0 || $last['error_count'] > 0))) {
            return null;
        }

        $today = new \DateTimeImmutable('today');
        if ($date > $today) {
            return null;
        }

        $age = $date->diff($today)->y;

        return ($age >= 1 && $age <= 120) ? $age : null;
    }

    /**
     * Validation failures for the registration modal return JSON to the
     * fetch() call, and the normal redirect + flash pair everywhere else.
     */
    private function registrationErrorResponse(array $errors)
    {
        if ($this->request->isAJAX()) {
            $first = reset($errors);

            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => is_string($first) ? $first : 'Please check the form and try again.',
                'errors'  => $errors,
            ]);
        }

        return redirect()->back()->withInput()->with('errors', $errors);
    }

    public function create()
    {
        $data = [
            'title' => 'Create New User',
            'defaults' => [
                'username'  => '',
                'firstname' => '',
                'lastname'  => '',
                'middle_initial' => '',
                'name_suffix' => '',
                'age'       => '',
                'birthdate' => '',
                'address'   => '',
                'role'      => 'enforcer',
            ],
        ];
        return view('admin/users/create', $data);
    }

    public function store()
    {
        $defaultRole = 'driver';

        $rules = [
            'username' => 'required|alpha_numeric_space|min_length[3]|is_unique[users.username]',
            'firstname'=> 'required|min_length[2]|max_length[100]',
            'lastname' => 'required|min_length[2]|max_length[100]',
            'middle_initial' => 'permit_empty|max_length[10]',
            'name_suffix' => 'permit_empty|max_length[20]',
            'age'      => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[120]',
            'birthdate'=> 'required|valid_date',
            'address'  => 'required|max_length[255]',
            'contact_number' => 'permit_empty|max_length[20]',
            'license_number' => 'permit_empty|max_length[50]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'role'     => 'permit_empty|in_list[admin,driver,enforcer]',
            'assigned_station' => 'permit_empty|max_length[255]',
            'assigned_area' => 'permit_empty|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! $this->isGmailAddress($email)) {
            return redirect()->back()->withInput()->with('errors', [
                'email' => 'Only Gmail addresses (@gmail.com) can be registered.',
            ]);
        }

        $role = (string) ($this->request->getPost('role') ?: $defaultRole);

        // Administrators never choose or see the account password. A random
        // value is stored so the account cannot be signed into until the
        // owner sets a private password with the one-time setup code below.
        $password    = bin2hex(random_bytes(24));
        $setupCode   = RecoveryCodeService::generateCode();
        $setupExpires = date('Y-m-d H:i:s', strtotime('+' . RecoveryCodeService::SETUP_CODE_TTL_HOURS . ' hours'));

        $data = array_merge($this->accountFieldsFromPost(), [
            'password'                 => $password,
            'role'                     => $role,
            'status'                   => 'active',
            'recovery_code_hash'       => password_hash($this->normalizeRecoveryCode($setupCode), PASSWORD_DEFAULT),
            'recovery_code_set_at'     => date('Y-m-d H:i:s'),
            'recovery_code_expires_at' => $setupExpires,
        ]);

        if ($this->userModel->save($data)) {
            $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
            app_notification_record_system_event(
                'account-created',
                'New account created',
                $adminName . ' created a ' . $data['role'] . ' account for ' . $data['email'] . '.',
                [
                    'user_id' => (int) $this->userModel->getInsertID(),
                    'email'   => (string) $data['email'],
                    'role'    => (string) $data['role'],
                    'url'     => base_url('users?role=' . rawurlencode((string) $data['role'])),
                    'icon'    => 'bi-person-plus-fill',
                    'details' => ['source' => 'user-management'],
                ]
            );

            session()->setFlashdata('recovery_code_once', [
                'username'           => $data['username'],
                'code'               => $setupCode,
                'expires_at_display' => RecoveryCodeService::displayTime($setupExpires),
            ]);

            return redirect()->to($this->usersPath() . ($data['role'] ? '?role=' . $data['role'] : ''))
                ->with('success', 'User created. Hand the one-time setup code to the account owner.');
        } else {
            return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
        }
    }

    public function edit($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return redirect()->to($this->usersPath())->with('error', 'User not found.');
        }

        $data = [
            'title' => 'Edit User',
            'user'  => $user,
        ];
        return view('admin/users/edit', $data);
    }

    public function update($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return redirect()->to($this->usersPath())->with('error', 'User not found.');
        }

        $rules = [
            'username' => "required|alpha_numeric_space|min_length[3]|is_unique[users.username,id,{$id}]",
            'firstname'=> 'required|min_length[2]|max_length[100]',
            'lastname' => 'required|min_length[2]|max_length[100]',
            'middle_initial' => 'permit_empty|max_length[10]',
            'name_suffix' => 'permit_empty|max_length[20]',
            'age'      => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[120]',
            'birthdate'=> 'required|valid_date',
            'address'  => 'required|max_length[255]',
            'contact_number' => 'permit_empty|max_length[20]',
            'license_number' => 'permit_empty|max_length[50]',
            'email'    => "required|valid_email|is_unique[users.email,id,{$id}]",
            'role'     => 'required|in_list[admin,driver,enforcer]',
            'assigned_station' => 'permit_empty|max_length[255]',
            'assigned_area' => 'permit_empty|max_length[255]',
            'status'   => 'required|in_list[active,inactive,suspended]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        if (! $this->isGmailAddress($email)) {
            return redirect()->back()->withInput()->with('errors', [
                'email' => 'Only Gmail addresses (@gmail.com) can be registered.',
            ]);
        }

        $newRole       = (string) $this->request->getPost('role');
        $newStatus     = (string) $this->request->getPost('status');
        $currentStatus = strtolower(trim((string) ($user['status'] ?? 'active'))) ?: 'active';

        // An administrator must not be able to lock themselves out by
        // changing their own role or account status.
        if ((int) $id === (int) session()->get('id')
            && ($newRole !== $user['role'] || $newStatus !== $currentStatus)) {
            return redirect()->back()->withInput()->with('errors', [
                'role' => 'You cannot change your own role or account status. Ask another administrator.',
            ]);
        }

        // Keep at least one active administrator: the last one is the
        // break-glass account that can restore everyone else.
        $wasActiveAdmin    = $user['role'] === 'admin' && $currentStatus === 'active';
        $willBeActiveAdmin = $newRole === 'admin' && $newStatus === 'active';

        if ($wasActiveAdmin && ! $willBeActiveAdmin && $this->activeAdminCount() <= 1) {
            return redirect()->back()->withInput()->with('errors', [
                'role' => 'You cannot remove or deactivate the last active administrator.',
            ]);
        }

        $data = array_merge($this->accountFieldsFromPost(), [
            'id'        => $id,
            'role'      => $newRole,
            'status'    => $newStatus,
        ]);

        $changes = [];
        if ((string) ($user['role'] ?? '') !== $newRole) {
            $changes[] = 'role ' . ($user['role'] ?? 'unknown') . ' to ' . $newRole;
        }
        if ($currentStatus !== $newStatus) {
            $changes[] = 'status ' . $currentStatus . ' to ' . $newStatus;
        }
        if ($this->userModel->save($data)) {
            if ($changes !== []) {
                $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
                app_notification_record_security_event(
                    'account-access-changed',
                    'Account access changed',
                    $adminName . ' updated ' . $user['username'] . ' (' . $email . '): ' . implode(', ', $changes) . '.',
                    [
                        'user_id' => (int) $id,
                        'email'   => $email,
                        'role'    => $newRole,
                        'url'     => base_url('users/edit/' . (int) $id),
                        'icon'    => 'bi-person-gear',
                        'details' => [
                            'old_role'   => $user['role'] ?? null,
                            'new_role'   => $newRole,
                            'old_status' => $currentStatus,
                            'new_status' => $newStatus,
                            'changes'    => $changes,
                        ],
                    ],
                    'warning'
                );
            }

            return redirect()->to($this->usersPath() . ($data['role'] ? '?role=' . $data['role'] : ''))->with('success', 'User updated successfully.');
        } else {
            return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
        }
    }

    /**
     * Set a new password for one account from User Management.
     *
     * The administrator types the password and hands it to the owner. The
     * current password is not required, but the change is recorded as a
     * security event, the owner is emailed, every outstanding recovery code
     * and backup password is burned, and auth_version is bumped so any open
     * session or remember-me token stops working.
     */
    public function changePassword($id = null)
    {
        $user = $this->userModel->find($id);

        if (! $user) {
            return $this->passwordChangeResponse(false, 'User not found.', 404);
        }

        $new     = (string) $this->request->getPost('new_password');
        $confirm = (string) $this->request->getPost('confirm_password');

        if (strlen($new) < 10) {
            return $this->passwordChangeResponse(false, 'The new password must be at least 10 characters long.');
        }

        if ($new !== $confirm) {
            return $this->passwordChangeResponse(false, 'The new passwords do not match.');
        }

        if (password_verify($new, (string) ($user['password'] ?? ''))) {
            return $this->passwordChangeResponse(false, 'Choose a password different from the current one.');
        }

        $version = max(1, (int) ($user['auth_version'] ?? 1)) + 1;

        $saved = $this->userModel->update((int) $id, [
            'password'                 => $new,
            'auth_version'             => $version,
            'backup_password_hash'     => null,
            'backup_password_set_at'   => null,
            'recovery_code_hash'       => null,
            'recovery_code_set_at'     => null,
            'recovery_code_expires_at' => null,
        ]);

        if (! $saved) {
            return $this->passwordChangeResponse(false, 'The password could not be saved. Please try again.');
        }

        // The administrator's own session must survive their own change; the
        // version bump still ends every other device on its next request.
        if ((int) $id === (int) session()->get('id')) {
            session()->set('auth_version', $version);
        }

        RememberMe::revoke((int) $id);

        // A waiting recovery request is moot once the admin has set the
        // password directly; close it so the review queue stays honest.
        (new RecoveryCodeService())->markCompletedForUser((int) $id);

        $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
        $ipAddress = (string) $this->request->getIPAddress();
        $changedAt = date('Y-m-d H:i:s');

        log_message('info', 'Password changed for user {id} by admin {admin} from IP {ip}.', [
            'id'    => (int) $id,
            'admin' => session()->get('id'),
            'ip'    => $ipAddress,
        ]);

        // Best-effort alert to the account owner; delivery problems must not
        // undo a change that already happened.
        try {
            (new \App\Libraries\EmailDeliveryService())->sendPasswordChanged($user, $changedAt, $ipAddress);
        } catch (\Throwable $e) {
            log_message('error', 'Password-changed email could not be sent for user {id}: {message}', [
                'id'      => (int) $id,
                'message' => $e->getMessage(),
            ]);
        }

        app_notification_record_security_event(
            'account-password-changed',
            'Password changed',
            $adminName . ' changed the password for ' . $user['username'] . ' (' . $user['email'] . ').',
            [
                'user_id' => (int) $id,
                'email'   => (string) $user['email'],
                'role'    => (string) ($user['role'] ?? ''),
                'url'     => base_url('users/edit/' . (int) $id),
                'icon'    => 'bi-key-fill',
                'details' => ['source' => 'user-management'],
            ],
            'warning'
        );

        return $this->passwordChangeResponse(
            true,
            'Password changed for ' . $user['username'] . '. Hand the new password to the account owner.'
        );
    }

    /**
     * JSON for the directory modal, a flash + redirect for plain form posts.
     * The password is never flashed back, even on failure.
     */
    private function passwordChangeResponse(bool $success, string $message, int $status = 200)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'success' => $success,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with($success ? 'success' : 'error', $message);
    }

    public function delete($id = null)
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            return redirect()->back()->with('error', 'User not found.');
        }

        if ((int) $id === (int) session()->get('id')) {
            return redirect()->back()->with('error', 'You cannot delete the account you are signed in with.');
        }

        $status = strtolower(trim((string) ($user['status'] ?? 'active'))) ?: 'active';
        if ($user['role'] === 'admin' && $status === 'active' && $this->activeAdminCount() <= 1) {
            return redirect()->back()->with('error', 'You cannot delete the last active administrator.');
        }

        $role = $user['role'];
        if ($this->userModel->delete($id)) {
            $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
            app_notification_record_security_event(
                'account-deleted',
                'Account deleted',
                $adminName . ' deleted the ' . $role . ' account ' . $user['username'] . ' (' . $user['email'] . ').',
                [
                    'user_id' => (int) $id,
                    'email'   => (string) $user['email'],
                    'role'    => (string) $role,
                    'url'     => base_url('users?role=' . rawurlencode((string) $role)),
                    'icon'    => 'bi-person-dash-fill',
                    'details' => ['deleted_username' => $user['username']],
                ],
                'warning'
            );

            return redirect()->to($this->usersPath() . ($role ? '?role=' . $role : ''))->with('success', 'User deleted successfully.');
        } else {
            return redirect()->back()->with('error', 'Failed to delete user.');
        }
    }

    /**
     * Issue a one-time recovery code for an account.
     *
     * The administrator must explicitly confirm that the account owner's
     * identity was verified. The code is emailed to the registered Gmail
     * address. If that delivery fails, the code is invalidated and the request
     * is returned to the pending queue; the plaintext is never shown or
     * handed over. Every code still gets a request record so there is an
     * audit trail even for walk-in requests.
     */
    public function generateRecoveryCode($id = null)
    {
        $user = $this->userModel->find($id);

        if (! $user) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'User not found.']);
            }

            return redirect()->to($this->usersPath())->with('error', 'User not found.');
        }

        // The checkbox is enforced server-side, not merely by the browser.
        if ((string) $this->request->getPost('verified_identity') !== '1') {
            $message = 'Confirm that you verified the account owner\'s identity before generating a code.';

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => $message,
                ]);
            }

            return redirect()->to($this->usersPath())->with('error', $message);
        }

        // A second click must not invalidate a code that was just emailed.
        $throttler = \Config\Services::throttler();
        $throttleKey = 'recovery-generate-' . (int) $user['id'];

        if (! $throttler->check($throttleKey, 1, MINUTE)) {
            $message = 'A recovery code was generated for this account very recently. Please wait a minute before generating another.';

            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(429)->setJSON([
                    'success' => false,
                    'message' => $message,
                ]);
            }

            return redirect()->to($this->usersPath())->with('error', $message);
        }

        $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
        $adminId   = (int) session()->get('id');
        $result    = (new RecoveryCodeService())->generateDirect((int) $user['id'], $adminId, $adminName);

        if (! $result['ok']) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => $result['message'],
                ]);
            }

            return redirect()->to($this->usersPath())->with('error', $result['message']);
        }

        app_notification_record_security_event(
            'recovery-code-generated',
            'Recovery code generated',
            $adminName . ' generated a new one-time recovery code for ' . $user['username'] . ' (' . $user['email'] . '). '
                . 'It was emailed to ' . $result['email_masked'] . '.',
            [
                'user_id' => (int) $user['id'],
                'email'   => (string) $user['email'],
                'role'    => (string) ($user['role'] ?? ''),
                'url'     => base_url('password-reset-requests') . '#request-' . (int) ($result['request_id'] ?? 0),
                'icon'    => 'bi-life-preserver',
                'details' => [
                    'action'      => 'recovery-code-generated',
                    'request_id'  => (int) ($result['request_id'] ?? 0),
                    'email_sent'  => true,
                ],
            ],
            'warning'
        );

        // AJAX: the code is only ever delivered by email. The response never
        // contains the plaintext code.
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'            => true,
                'username'           => $user['username'],
                'email_sent'         => true,
                'email_masked'       => $result['email_masked'],
                'expires_at_display' => $result['expires_at_display'],
                'message'            => $result['message'],
            ]);
        }

        return redirect()->to($this->usersPath() . ($user['role'] ? '?role=' . $user['role'] : ''))
            ->with('success', 'A recovery code was emailed to ' . $result['email_masked'] . '.');
    }

    /**
     * Upper-case, dashless form used for hashing and comparisons, so a code
     * is accepted whether it is typed with or without the dashes.
     */
    private function normalizeRecoveryCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    /**
     * Access is limited to Gmail accounts. The form validates the address
     * format, and this check enforces the domain on both create and update.
     */
    private function isGmailAddress(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), '@gmail.com');
    }

    /**
     * Gmail treats dots in the local part and anything after a plus sign as
     * the same mailbox. This canonical form is only used for duplicate
     * checks; the stored address keeps the spelling the admin typed.
     */
    private function canonicalGmailAddress(string $email): string
    {
        $email = strtolower(trim($email));

        if (! $this->isGmailAddress($email)) {
            return $email;
        }

        $local = substr($email, 0, -strlen('@gmail.com'));
        $local = explode('+', $local, 2)[0];
        $local = str_replace('.', '', $local);

        return $local . '@gmail.com';
    }

    /**
     * Find an account whose Gmail address resolves to the same mailbox.
     * Exact matches are handled by the unique-email rule; this covers the
     * dot/plus aliases that MySQL's string comparison treats as different.
     * The directory has a small admin-managed user base, so scanning Gmail
     * rows is acceptable for this on-demand check.
     */
    private function findGmailAliasOwner(string $email): ?array
    {
        $canonical = $this->canonicalGmailAddress($email);
        if ($canonical === '') {
            return null;
        }

        $candidates = $this->userModel
            ->select('id, username, email, role')
            ->where('email LIKE', '%@gmail.com')
            ->findAll();

        foreach ($candidates as $candidate) {
            if ($this->canonicalGmailAddress((string) ($candidate['email'] ?? '')) === $canonical) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Active administrators currently able to sign in. Used to prevent the
     * directory from emptying its own break-glass access.
     */
    private function activeAdminCount(): int
    {
        return $this->userModel
            ->where('role', 'admin')
            ->where('status', 'active')
            ->countAllResults();
    }

    /**
     * Origin-relative directory path. Redirects keep the host and port that
     * served the request instead of the configured baseURL host.
     */
    private function usersPath(): string
    {
        $path = parse_url(base_url('users'), PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/users';
    }

    private function accountFieldsFromPost(): array
    {
        return [
            'username'        => trim((string) $this->request->getPost('username')),
            'firstname'       => trim((string) $this->request->getPost('firstname')),
            'lastname'        => trim((string) $this->request->getPost('lastname')),
            'middle_initial'  => trim((string) $this->request->getPost('middle_initial')),
            'name_suffix'     => user_name_suffix((string) $this->request->getPost('name_suffix')),
            'age'             => (int) $this->request->getPost('age'),
            'birthdate'       => $this->request->getPost('birthdate'),
            'address'         => trim((string) $this->request->getPost('address')),
            'contact_number'  => trim((string) $this->request->getPost('contact_number')),
            'license_number'  => trim((string) $this->request->getPost('license_number')),
            'email'           => strtolower(trim((string) $this->request->getPost('email'))),
            'assigned_station' => trim((string) $this->request->getPost('assigned_station')),
            'assigned_area'    => trim((string) $this->request->getPost('assigned_area')),
        ];
    }
}
