<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\RecoveryCodeService;

/**
 * Administrator review queue for password-reset requests.
 *
 * A self-service request is only a request. No code exists until an
 * administrator opens this page, confirms that the requester's identity was
 * verified, and approves it. The code is then emailed to the account's
 * registered Gmail address. Delivery is mandatory: if the email cannot be
 * sent, the code is invalidated and the request returns to the pending queue.
 */
class PasswordResetRequestController extends BaseController
{
    public function index()
    {
        $service = new RecoveryCodeService();
        $service->expireStaleRequests();

        $db = db_connect();

        // Name suffix support is optional. Including it conditionally keeps the
        // recovery queue deployable without the separate name-suffix migration.
        $hasSuffix    = $db->fieldExists('name_suffix', 'users');
        $userColumns  = 'u.username, u.email AS account_email, u.firstname, u.lastname, u.role, u.status AS user_status'
            . ($hasSuffix ? ', u.name_suffix' : '');
        $adminColumns = 'a.username AS admin_username, a.firstname AS admin_firstname, a.lastname AS admin_lastname'
            . ($hasSuffix ? ', a.name_suffix AS admin_name_suffix' : '');

        // Archived rows are soft-deleted history: keep them in the database for
        // the audit trail, but never show them in the queue or its counts.
        $requestQuery = static fn () => $db->table('password_reset_requests r')
            ->select('r.*, ' . $userColumns)
            ->select($adminColumns)
            ->join('users u', 'u.id = r.user_id', 'left')
            ->join('users a', 'a.id = r.verified_by', 'left')
            ->where('r.archived_at', null);

        $rawSearch = $this->request->getGet('q');
        $search    = is_string($rawSearch) ? trim($rawSearch) : '';
        $search    = mb_substr((string) preg_replace('/\s+/', ' ', $search), 0, 100);

        // Split a full-name query into terms so "Maria Santos" can match the
        // first and last name columns even though neither column contains the
        // whole phrase. Five terms is enough for a person's full name and
        // prevents a pasted paragraph turning into a very expensive query.
        $searchTerms = $search === ''
            ? []
            : array_slice(
                preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                0,
                5
            );

        // Searching the account name, username, or either recorded address is
        // enough to find a request without loading the entire history.
        $applySearch = static function ($builder) use ($searchTerms) {
            foreach ($searchTerms as $term) {
                $builder->groupStart()
                    ->like('u.username', $term)
                    ->orLike('u.firstname', $term)
                    ->orLike('u.lastname', $term)
                    ->orLike('u.email', $term)
                    ->orLike('r.email', $term)
                    ->groupEnd();
            }

            return $builder;
        };

        // Pending requests are loaded separately so a long history can never
        // push one out of the administrator's queue. Both sections are
        // paginated, which keeps the page constant-cost even when a backlog
        // builds up during a holiday or an outage.
        $pendingCount = $requestQuery()
            ->where('r.status', 'pending')
            ->countAllResults();

        $pendingMatches = $search === ''
            ? $pendingCount
            : $applySearch($requestQuery()->where('r.status', 'pending'))->countAllResults();

        $pendingPerPage    = 10;
        $pendingTotalPages = max(1, (int) ceil($pendingMatches / $pendingPerPage));
        $rawPendingPage    = $this->request->getGet('pending_page');
        $pendingPage       = min(
            max(1, is_scalar($rawPendingPage) ? (int) $rawPendingPage : 1),
            $pendingTotalPages
        );
        $pendingOffset    = ($pendingPage - 1) * $pendingPerPage;

        $pendingRequests = $applySearch(
            $requestQuery()->where('r.status', 'pending')
        )
            // Oldest first: pending requests expire, so the ones closest to
            // expiry are reviewed before a new request arrives.
            ->orderBy('r.requested_at', 'ASC')
            ->limit($pendingPerPage, $pendingOffset)
            ->get()
            ->getResultArray();

        // History is paginated rather than capped at a single large table.
        // This keeps the page fast as the audit trail grows and gives the
        // administrator a reliable way to reach older requests.
        $perPage      = 20;
        $historyTotal = $applySearch(
            $requestQuery()->where('r.status !=', 'pending')
        )->countAllResults();
        $totalPages = max(1, (int) ceil($historyTotal / $perPage));

        $rawPage     = $this->request->getGet('page');
        $historyPage = min(max(1, is_scalar($rawPage) ? (int) $rawPage : 1), $totalPages);
        $offset      = ($historyPage - 1) * $perPage;

        $history = $applySearch(
            $requestQuery()->where('r.status !=', 'pending')
        )
            ->orderBy('r.requested_at', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $requests = array_merge($pendingRequests, $history);

        return view('admin/password_requests/index', [
            'title'             => 'Password Requests - Admin',
            'requests'          => $requests,
            'pendingCount'      => $pendingCount,
            'pendingMatches'    => $pendingMatches,
            'pendingPage'       => $pendingPage,
            'pendingPerPage'    => $pendingPerPage,
            'pendingTotalPages' => $pendingTotalPages,
            'search'            => $search,
            'historyTotal'      => $historyTotal,
            'historyPage'       => $historyPage,
            'historyPerPage'    => $perPage,
            'historyTotalPages' => $totalPages,
            'mailStatus'        => $service->mailStatus(),
        ]);
    }

    public function approve($id = null)
    {
        $requestId = (int) $id;

        if ($requestId <= 0) {
            return redirect()->to(base_url('password-reset-requests'))
                ->with('error', 'Invalid password reset request.');
        }

        if ((string) $this->request->getPost('verified_identity') !== '1') {
            return redirect()->to(base_url('password-reset-requests') . '#request-' . $requestId)
                ->with('error', 'Confirm that you verified the requester\'s identity before approving this request.');
        }

        $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
        $adminId   = (int) session()->get('id');

        $result = (new RecoveryCodeService())->approveRequest($requestId, $adminId, $adminName);

        if (! $result['ok']) {
            return redirect()->to(base_url('password-reset-requests') . '#request-' . $requestId)
                ->with('error', $result['message']);
        }

        return redirect()->to(base_url('password-reset-requests') . '#request-' . $requestId)
            ->with('success', 'The recovery code was emailed to ' . ($result['email_masked'] ?? 'the registered Gmail address') . '.');
    }

    public function decline($id = null)
    {
        $requestId = (int) $id;

        if ($requestId <= 0) {
            return redirect()->to(base_url('password-reset-requests'))
                ->with('error', 'Invalid password reset request.');
        }

        $adminName = trim((string) (session()->get('full_name') ?? session()->get('username') ?? 'An administrator'));
        $adminId   = (int) session()->get('id');

        $result = (new RecoveryCodeService())->declineRequest($requestId, $adminId, $adminName);

        return redirect()->to(base_url('password-reset-requests') . '#request-' . $requestId)
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Archive a resolved history row.
     *
     * Deleting a request would destroy the audit trail, so the row is marked
     * archived instead and filtered out of the history table. Pending
     * requests are refused: they must be approved or declined first.
     */
    public function archive($id = null)
    {
        $requestId = (int) $id;
        $historyUrl = base_url('password-reset-requests') . '#requestHistoryHeading';

        if ($requestId <= 0) {
            return redirect()->to($historyUrl)
                ->with('error', 'Invalid password reset request.');
        }

        $db  = db_connect();
        $row = $db->table('password_reset_requests')
            ->select('id, status, archived_at')
            ->where('id', $requestId)
            ->get(1)
            ->getRowArray();

        if (! $row) {
            return redirect()->to($historyUrl)
                ->with('error', 'That password reset request could not be found.');
        }

        if ((string) ($row['archived_at'] ?? '') !== '') {
            return redirect()->to($historyUrl)
                ->with('success', 'That request is already archived.');
        }

        if ((string) ($row['status'] ?? '') === 'pending') {
            return redirect()->to($historyUrl)
                ->with('error', 'Pending requests must be approved or declined before they can be deleted.');
        }

        $now     = date('Y-m-d H:i:s');
        $adminId = (int) session()->get('id');

        $db->table('password_reset_requests')
            ->where('id', $requestId)
            ->update([
                'archived_at' => $now,
                'archived_by' => $adminId > 0 ? $adminId : null,
                'updated_at'  => $now,
            ]);

        log_message('info', 'Password reset request {request} was archived by admin {admin}.', [
            'request' => $requestId,
            'admin'   => $adminId,
        ]);

        return redirect()->to($historyUrl)
            ->with('success', 'Request #' . $requestId . ' was deleted from the history.');
    }
}
