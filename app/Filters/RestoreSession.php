<?php

namespace App\Filters;

use App\Libraries\RememberMe;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Runs before the route's auth filter. If the PHP session was lost (file
 * race, browser restart, etc.) but the visitor still holds a valid remember
 * token, rebuild the session so they stay signed in. Only Logout revokes it.
 */
class RestoreSession implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn')) {
            return;
        }

        RememberMe::restore();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do.
    }
}
