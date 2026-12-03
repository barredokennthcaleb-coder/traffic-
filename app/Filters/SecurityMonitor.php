<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Cheap request-level intrusion monitor.
 *
 * The actual matching and notification write live in the notification helper
 * so other entry points can reuse the same signal. This filter is global and
 * intentionally does not block requests; it only records high-signal probes
 * for the admin notification centre.
 */
class SecurityMonitor implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        app_notification_monitor_request($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Nothing to do.
    }
}
