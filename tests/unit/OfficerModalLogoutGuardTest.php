<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the officer ledger modal against opening for unrelated flash errors
 * (such as a stale logout CSRF redirect) while keeping prefilled and failed
 * record-form submissions working.
 *
 * @internal
 */
final class OfficerModalLogoutGuardTest extends CIUnitTestCase
{
    public function testRecordModalOnlyReopensForRecordFormOldInput(): void
    {
        $script = (string) file_get_contents(APPPATH . 'Views/officer/partials/record_ticket_modal_script.php');
        $this->assertStringContainsString(
            "\$reopenFormOnError  = old('submission_token', null, false) !== null;",
            $script
        );
        $this->assertStringNotContainsString(
            "session()->getFlashdata('error') || session()->getFlashdata('errors')",
            $script
        );

        $index = (string) file_get_contents(APPPATH . 'Views/officer/index.php');
        $this->assertStringNotContainsString(
            "session()->getFlashdata('error') || session()->getFlashdata('errors') || ! empty(\$prefillViolator)",
            $index
        );
        $this->assertStringContainsString("if (! empty(\$prefillViolator))", $index);
    }

    public function testLogoutRefreshesStaleSidebarCsrfToken(): void
    {
        $routes  = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        $sidebar = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');
        $layout  = (string) file_get_contents(APPPATH . 'Views/layouts/admin.php');
        $auth    = (string) file_get_contents(APPPATH . 'Controllers/AuthController.php');

        $this->assertStringContainsString("\$routes->get('csrf-token', 'AuthController::csrfToken');", $routes);
        $this->assertStringContainsString('data-logout-form', $sidebar);
        $this->assertStringContainsString('function csrfToken()', $auth);
        $this->assertStringContainsString("base_url('csrf-token')", $layout);
        $this->assertStringContainsString("form.hasAttribute('data-logout-form')", $layout);
        // app-nav drops document/window listeners after an in-place swap; the
        // logout delegate must stay on the persistent body.
        $layout = str_replace("\r\n", "\n", $layout);
        $this->assertStringContainsString(
            "document.body.addEventListener('submit', function(event) {\n            const form = event.target;\n            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-logout-form')) return;",
            $layout
        );

        $dashboard = (string) file_get_contents(APPPATH . 'Views/user/dashboard.php');
        $this->assertStringContainsString('data-logout-form', $dashboard);
    }
}
