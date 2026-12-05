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
 * registered Gmail address; the plaintext code is only shown when email
 * delivery fails, so the administrator can complete a verified handover.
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

        $requestQuery = static fn () => $db->table('password_reset_requests r')
            ->select('r.*, ' . $userColumns)
            ->select($adminColumns)
            ->join('users u', 'u.id = r.user_id', 'left')
            ->join('users a', 'a.id = r.verified_by', 'left');

        // Pending requests are loaded separately so a long history can never
        // push one out of the administrator's queue. History stays bounded.
        $pendingRequests = $requestQuery()
            ->where('r.status', 'pending')
            ->orderBy('r.requested_at', 'DESC')
            ->get()
            ->getResultArray();

        $history = $requestQuery()
            ->where('r.status !=', 'pending')
            ->orderBy('r.requested_at', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $requests     = array_merge($pendingRequests, $history);
        $pendingCount = count($pendingRequests);

        return view('admin/password_requests/index', [
            'title'        => 'Password Requests - Admin',
            'requests'     => $requests,
            'pendingCount' => $pendingCount,
            'mailStatus'   => $service->mailStatus(),
            'fallbackCode' => session()->getFlashdata('recovery_code_fallback'),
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

        if (! $result['email_sent']) {
            session()->setFlashdata('recovery_code_fallback', [
                'username'           => $result['user']['username'] ?? '',
                'code'               => $result['code'],
                'email_error'        => $result['email_error'] ?? 'Email delivery failed.',
                'expires_at_display' => $result['expires_at_display'] ?? '',
            ]);

            return redirect()->to(base_url('password-reset-requests') . '#request-' . $requestId)
                ->with('warning', 'The code was generated, but the email could not be sent. Hand it to the verified account owner now.');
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
}
