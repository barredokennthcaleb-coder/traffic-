<?php

namespace App\Controllers;

use App\Libraries\RememberMe;
use App\Models\UserModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');

        // App pages are never served from the browser's cache. A stale copy
        // on a phone (Safari caches HTML/JS aggressively) once kept an old
        // auto-print bug alive on iOS long after it was fixed on the server,
        // and cached ticket pages can also show outdated citation data.
        // Static assets under public/ are served by Apache and still cache
        // normally — this only covers the pages rendered by the app.
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->response->setHeader('Pragma', 'no-cache');
    }

    /**
     * Start the app's normal authenticated session for a user row.
     *
     * Both password sign-in and Google sign-in call this, so they share the
     * same session keys, enforcer duty update, remember-token, flash data and
     * role source (the users table).
     */
    protected function startUserSession(array $user, bool $longLived = true): void
    {
        $session = session();

        // A fresh session ID stops a planted pre-login cookie (session
        // fixation) from carrying over into the authenticated session.
        $session->regenerate();

        if (($user['role'] ?? '') === 'enforcer') {
            (new UserModel())->update($user['id'], [
                'duty_status'      => 'Active Patrol',
                'break_started_at' => null,
            ]);
        }

        RememberMe::hydrateSession($user);
        RememberMe::issue((int) $user['id'], $longLived);

        // A successful sign-in resets the per-email/IP failure streak used by
        // the security notification monitor.
        app_notification_clear_login_failures((string) ($user['email'] ?? ''));

        $session->setFlashdata('success', 'Welcome back!');

        // One-time "welcome" flag for the admin dashboard's KPI count-up.
        $session->setFlashdata('kpi_countup', '1');

        // Picked up by app/Views/theme/posthog.php on the next page.
        $session->set('posthog_journey', ['signed_in']);
    }

    /**
     * Central role -> landing page mapping used by both sign-in paths.
     */
    protected function redirectByRole(string $role): RedirectResponse
    {
        return match ($role) {
            'admin'           => redirect()->to(base_url('dashboard')),
            'enforcer'        => redirect()->to(base_url('officer')),
            'driver', 'user'  => redirect()->to(base_url('user/dashboard')),
            default           => (function () {
                session()->destroy();
                return redirect()->to(base_url('login'))
                    ->with('error', 'This account role is not allowed to sign in.');
            })(),
        };
    }
}
