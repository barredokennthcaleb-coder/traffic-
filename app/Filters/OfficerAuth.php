<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class OfficerAuth implements FilterInterface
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

        $role = session()->get('role');
        if ($role !== 'enforcer' && $role !== 'admin') {
            return redirect()->to('/user/dashboard')->with('error', 'You do not have permission to access the officer area.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
