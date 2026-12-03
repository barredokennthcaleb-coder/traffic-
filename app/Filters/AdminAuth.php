<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuth implements FilterInterface
{
    use ChecksAccountStatus;

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        if ($redirect = $this->accountStatusRedirect()) {
            return $redirect;
        }

        if (session()->get('role') !== 'admin') {
            // An authenticated non-admin deliberately opening an admin route
            // is a security signal, not just a navigation error.
            app_notification_record_blocked_admin_access();

            return redirect()->to('/user/dashboard')->with('error', 'You do not have permission to access the admin area.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}
