<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Guards the in-place navigation contract shared by admin, enforcer and
 * driver screens: the layout exposes stable swap points, loads the engine,
 * and the page-scope cleanup keeps back/forward from forcing a reload.
 *
 * @internal
 */
final class AppNavigationAssetsTest extends CIUnitTestCase
{
    private function layout(): string
    {
        return (string) file_get_contents(APPPATH . 'Views/layouts/admin.php');
    }

    public function testLayoutExposesStableSwapPoints(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString('<!-- app:page-styles:start -->', $layout);
        $this->assertStringContainsString('<!-- app:page-styles:end -->', $layout);
        $this->assertStringContainsString('<!-- app:page-scripts:start -->', $layout);
        $this->assertStringContainsString('<!-- app:page-scripts:end -->', $layout);
        $this->assertStringContainsString('id="appNavProgress"', $layout);
        $this->assertStringContainsString('window.AppShell.initPage = initPage;', $layout);
    }

    public function testLayoutLoadsVersionedNavigationEngine(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString("base_url('js/app-nav.js')", $layout);
        $this->assertStringContainsString("filemtime(FCPATH . 'js/app-nav.js')", $layout);

        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');
        $this->assertStringContainsString('window.AppNavigation = api;', $engine);
        $this->assertStringContainsString('MAX_AUTO_RELOADS = 0', $engine);
        $this->assertStringContainsString("'X-App-Navigation': '1'", $engine);
    }

    public function testNavigationRevealsOneSettledBlock(): void
    {
        $layout = $this->layout();
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        // The shell keeps one optional entrance keyframe, but it never hides
        // or dims the screen: the swap itself is the feedback.
        $this->assertStringNotContainsString('html.app-nav-busy #mainContent', $layout);
        $this->assertStringContainsString('#mainContent.app-nav-animate', $layout);
        $this->assertStringContainsString('html.app-nav-settled #mainContent *', $layout);
        $this->assertStringNotContainsString('app-nav-waiting', $layout);
        $this->assertStringContainsString('.is-nav-source', $layout);
        $this->assertStringContainsString('@keyframes appContentIn', $layout);

        // Phones get the same motion, shorter.
        $this->assertStringContainsString('animation-duration: 140ms', $layout);

        $this->assertStringNotContainsString('function decodeImages(root)', $engine);
        $this->assertStringContainsString("classList.add('app-nav-settled')", $engine);
        $this->assertStringContainsString("classList.add('app-nav-animate')", $engine);
        $this->assertStringContainsString('NAV_MIN_MS       = 0', $engine);
        $this->assertStringContainsString('NAV_ENTER_MS     = 0', $engine);
        $this->assertStringContainsString('return scriptsDone;', $engine);
    }

    public function testFlashToastsAreNotConsumedByBackgroundFetches(): void
    {
        $layout = $this->layout();

        $this->assertStringContainsString("getHeaderLine('X-App-Navigation')", $layout);
        $this->assertStringContainsString("if (! \$isAppFetch && session()->getFlashdata('success'))", $layout);
        $this->assertStringContainsString("if (! \$isAppFetch && session()->getFlashdata('error'))", $layout);
        $this->assertStringContainsString("if (! \$isAppFetch && session()->getFlashdata('errors'))", $layout);
    }

    public function testRailAndDrawerUseOneSharedDecisionTable(): void
    {
        $layout  = $this->layout();
        $sidebar = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');
        $helper  = (string) file_get_contents(APPPATH . 'Helpers/navigation_helper.php');

        // The bottom tab bar is gone. Its destinations now live in the drawer
        // the top hamburger button opens, alongside the desktop rail links.
        $this->assertStringNotContainsString('mobile-tabbar', $layout);
        $this->assertStringNotContainsString('mobile-tab', $layout);
        $this->assertStringContainsString('app_nav_primary_links($role)', $sidebar);
        $this->assertStringContainsString("app_nav_section_active('violators', \$role)", $helper);
        $this->assertStringContainsString("app_nav_section_active('violations', \$role)", $helper);
        $this->assertStringNotContainsString('window.location.reload();', $sidebar);
    }

    public function testSettingsGroupCarriesUsersAndInspections(): void
    {
        $sidebar = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');

        // Users and Inspection are supporting screens, so they live beneath
        // the Settings group rather than taking two permanent primary slots.
        $start = strpos($sidebar, 'id="settingsSubmenu"');
        $this->assertNotFalse($start, 'Settings submenu must exist');

        $end = strpos($sidebar, '</ul>', $start);
        $this->assertNotFalse($end, 'Settings submenu must close');

        $group = substr($sidebar, $start, $end - $start);
        $this->assertStringContainsString("base_url('inspections')", $group);
        $this->assertStringContainsString("base_url('violation-types')", $group);
        $this->assertStringContainsString("base_url('users')", $group);
        $this->assertStringContainsString("base_url('settings/support-contact')", $group);
        $this->assertStringContainsString("base_url('settings/backup')", $group);
        $this->assertStringNotContainsString("base_url('signature')", $group);
        $this->assertStringNotContainsString("base_url('password-reset-requests')", $group);

        // No duplicate top-level rows survived the restore.
        $this->assertSame(1, substr_count($sidebar, "base_url('inspections')"));
        $this->assertSame(1, substr_count($sidebar, "base_url('users')"));
        $this->assertSame(0, substr_count($sidebar, "base_url('password-reset-requests')"));
        $this->assertSame(0, substr_count($sidebar, "base_url('email-delivery')"));
        $this->assertSame(1, substr_count($sidebar, "base_url('settings/support-contact')"));
        $this->assertSame(1, substr_count($sidebar, "base_url('settings/backup')"));
        $this->assertSame(0, substr_count($sidebar, "base_url('signature')"));

        $this->assertMatchesRegularExpression(
            '/\$onSettings\s*=\s*\$onViolationTypes\s*\|\|\s*\$onUsers\s*\|\|\s*\$onInspections\s*\|\|\s*\$onSupportContact\s*\|\|\s*\$onBackup;/',
            $sidebar
        );
        $this->assertStringContainsString('aria-expanded="<?= $onSettings', $sidebar);
        $this->assertStringContainsString('id="settingsSubmenu"', $sidebar);
    }

    public function testCashierShowsPaymentHistoryAndOrSeries(): void
    {
        $sidebar    = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $tabs       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/_cashier_tabs.php');

        $start = strpos($sidebar, 'id="paymentSubmenu"');
        $this->assertNotFalse($start, 'Payments submenu must exist');

        $end = strpos($sidebar, '</ul>', $start);
        $this->assertNotFalse($end, 'Payments submenu must close');

        $group = substr($sidebar, $start, $end - $start);
        $this->assertStringContainsString("base_url('cashier/pending')", $group);
        $this->assertStringContainsString('Pending Payments', $group);
        $this->assertStringContainsString("\$onPendingPayments ? 'active' : ''", $group);
        $this->assertStringContainsString("base_url('penalties/history')", $group);
        $this->assertStringNotContainsString("base_url('cashier/payments')", $group);
        $this->assertStringNotContainsString('OR Payments', $group);
        $this->assertStringNotContainsString("base_url('penalties/receipts')", $group);
        $this->assertStringNotContainsString('OR (Receipt No.)', $group);
        $this->assertStringNotContainsString('$onOrReceipts', $sidebar);

        // OR is a direct link, never a dropdown. The blank official receipt
        // lives inside that section, not as its own sidebar item.
        $this->assertStringNotContainsString('id="orSubmenu"', $sidebar);
        $this->assertStringNotContainsString('href="#orSubmenu"', $sidebar);
        $this->assertDoesNotMatchRegularExpression('/\$onOr\s*=/', $sidebar);
        $this->assertStringContainsString("base_url('cashier/series')", $sidebar);
        $this->assertStringContainsString('>OR</span>', $sidebar);
        $this->assertStringContainsString("\$onOrSeries ? 'active' : ''", $sidebar);
        $this->assertStringNotContainsString("base_url('cashier/official-or')", $sidebar);
        $this->assertStringNotContainsString('$onOfficialOr', $sidebar);
        $this->assertStringNotContainsString('$onOrPayments', $sidebar);
        $this->assertMatchesRegularExpression('/\$onPayments\s*=\s*app_nav_section_active\(\'payments\', \$role\)\s*\|\|\s*\$onPendingPayments;/', $sidebar);

        // The old OR register URL forwards to Payment History.
        $this->assertStringContainsString('return redirect()->to(base_url(\'penalties/history\'));', $controller);

        // Neither the sidebar nor the Cashier tabs still offer OR Payments.
        $this->assertStringNotContainsString('OR Payments', $tabs);
        $this->assertStringNotContainsString("base_url('cashier/payments')", $tabs);
    }

    public function testCashierManagesOrSeriesInsideItsTab(): void
    {
        $routes     = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $tabs       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/_cashier_tabs.php');
        $view       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/or_series.php');
        $helper     = (string) file_get_contents(APPPATH . 'Helpers/tct_helper.php');
        $process    = (string) file_get_contents(APPPATH . 'Views/admin/penalties/cashier_process.php');

        $this->assertStringContainsString("\$routes->get('cashier/series', 'Admin\\PenaltyController::orSeries')", $routes);
        $this->assertStringContainsString("\$routes->post('cashier/series', 'Admin\\PenaltyController::storeOrSeries')", $routes);
        $this->assertStringContainsString("\$routes->post('cashier/series/update/(:num)'", $routes);
        $this->assertStringContainsString("\$routes->post('cashier/series/toggle/(:num)'", $routes);
        $this->assertStringContainsString("\$routes->post('cashier/series/delete/(:num)'", $routes);
        $this->assertStringContainsString("\$routes->get('cashier/series/(:num)/issued'", $routes);

        $this->assertStringContainsString('function orSeries(', $controller);
        $this->assertStringContainsString('function storeOrSeries(', $controller);
        $this->assertStringContainsString('function updateOrSeries(', $controller);
        $this->assertStringContainsString('function toggleOrSeries(', $controller);
        $this->assertStringContainsString('function deleteOrSeries(', $controller);
        $this->assertStringContainsString('function orSeriesIssued(', $controller);
        $this->assertStringContainsString('Only one series may be Active', $view);

        // The OR Cashier tab owns the booklet manager and the blank OR.
        $this->assertStringContainsString('> OR', $tabs);
        $this->assertStringNotContainsString('OR Series', $tabs);
        $this->assertStringContainsString("base_url('cashier/series')", $tabs);
        $this->assertStringContainsString("str_starts_with(\$uri, 'cashier/series')", $tabs);
        $this->assertStringContainsString("str_starts_with(\$uri, 'cashier/official-or')", $tabs);
        $this->assertStringContainsString("base_url('cashier/official-or')", $view);
        $this->assertStringContainsString('Official Receipt', $view);

        $this->assertStringContainsString('name="letter"', $view);
        $this->assertStringContainsString('name="start_number"', $view);
        $this->assertStringContainsString('name="end_number"', $view);
        $this->assertStringContainsString('name="status"', $view);
        $this->assertStringContainsString('Starting number', $view);
        $this->assertLessThan(strpos($view, 'name="letter"'), strpos($view, 'name="start_number"'));
        $this->assertLessThan(strpos($view, 'name="letter"'), strpos($view, 'name="end_number"'));
        $this->assertStringContainsString('Cashier will prefill', $view);

        // The OR sidebar also opens the blank official Accountable Form No. 51
        // original copy, prefilled with the same next OR the Cashier uses.
        $this->assertStringContainsString("\$routes->get('cashier/official-or', 'Admin\\PenaltyController::officialOr')", $routes);
        $this->assertStringContainsString('function officialOr(', $controller);
        $official = (string) file_get_contents(APPPATH . 'Views/admin/penalties/official_or.php');
        $this->assertStringContainsString('Accountable Form No. 51', $official);
        $this->assertStringContainsString('ORIGINAL', $official);
        $this->assertStringContainsString('next_orcr_number', $official);
        $this->assertStringContainsString('Print Blank OR', $official);
        $this->assertStringContainsString("admin/penalties/_cashier_tabs", $official);
        $this->assertStringContainsString('Back to OR', $official);

        // Printed ORs carry the booklet letter; the cashier no longer edits it.
        $this->assertStringContainsString('function or_format_number', $helper);
        $this->assertStringContainsString('function or_number_parts', $helper);
        $this->assertStringContainsString('readonly', $process);
    }

    public function testHamburgerWorksAfterAnInPlaceNavigation(): void
    {
        $layout = $this->layout();

        // The phone top bar is swapped with the content, so the menu button
        // must be delegated from a persistent element and resolved on each use.
        $this->assertStringContainsString("document.body.addEventListener('click'", $layout);
        $this->assertStringContainsString("closest('#mobileMenuBtn')", $layout);
        $this->assertStringContainsString("const getMobileMenuBtn = () => document.getElementById('mobileMenuBtn');", $layout);
    }

    public function testDrawerCarriesTheFormerBottomBarDestinations(): void
    {
        $helper   = (string) file_get_contents(APPPATH . 'Helpers/navigation_helper.php');
        $enforcer = app_nav_primary_links('enforcer');
        $driver   = app_nav_primary_links('driver');
        $admin    = app_nav_primary_links('admin');

        $this->assertSame(['Violations', 'My Profile'], array_column($enforcer, 0));
        $this->assertSame(['Dashboard', 'My Violations', 'History'], array_column($driver, 0));
        $this->assertSame(['Dashboard', 'Violators', 'Reports', 'Cashier'], array_column($admin, 0));

        // Lookup is the public driver portal, not an officer destination.
        $this->assertNotContains('Lookup', array_column($enforcer, 0));
        $this->assertStringEndsWith('/officer/profile', $enforcer[1][1]);
        $this->assertStringEndsWith('/user/history', $driver[2][1]);
        $this->assertStringEndsWith('/reports', $admin[2][1]);
        $this->assertStringEndsWith('/cashier', $admin[3][1]);

        // The admin has no personal-profile screen; the account is shown in
        // the top bar and sidebar only.
        $this->assertNotContains('My Profile', array_column($admin, 0));
        $this->assertSame(0, substr_count($helper, "base_url('profile')"));
    }

    public function testCashierSearchesTctAndListsPendingTransactions(): void
    {
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $routes     = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        $view       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/cashier.php');
        $helper     = (string) file_get_contents(APPPATH . 'Helpers/navigation_helper.php');

        $this->assertStringContainsString('$routes->get(\'cashier\', \'Admin\\PenaltyController::cashier\')', $routes);
        $this->assertStringContainsString('$routes->get(\'cashier/process/(:num)\'', $routes);
        $this->assertStringContainsString('function cashier()', $controller);
        $this->assertStringContainsString('function cashierProcess(', $controller);
        $this->assertStringContainsString("preg_replace('/^\\s*TCT[-\\s]*/i'", $controller);
        $this->assertStringContainsString('normalize_tct_number', $controller);

        // One violator can hold several pending tickets; the cashier lists
        // them all before opening the process screen.
        $this->assertStringContainsString("where('violations.status', 'Pending')", $controller);
        $this->assertStringContainsString('Pending transactions', $view);
        $this->assertStringContainsString('name="q"', $view);
        $this->assertStringContainsString("base_url('cashier/process/'", $view);

        $this->assertStringContainsString("case 'cashier':", $helper);
        $this->assertStringContainsString("base_url('cashier')", $helper);
        $this->assertStringContainsString("str_starts_with(\$uri, 'cashier/')", $helper);
    }

    public function testPendingPaymentCrudLivesInCashier(): void
    {
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $routes     = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        $view       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/index.php');
        $tabs       = (string) file_get_contents(APPPATH . 'Views/admin/penalties/_cashier_tabs.php');
        $sidebar    = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');
        $helper     = (string) file_get_contents(APPPATH . 'Helpers/navigation_helper.php');

        // The pending CRUD is reached under Cashier, and the old address
        // forwards there so bookmarks and dashboard cards keep working.
        $this->assertStringContainsString('$routes->get(\'cashier/pending\', \'Admin\\PenaltyController::cashierPending\')', $routes);
        $this->assertStringContainsString('$routes->post(\'cashier/pending/delete/(:num)\'', $routes);
        $this->assertStringContainsString('function cashierPending(', $controller);
        $this->assertStringContainsString("redirect()->to(base_url('cashier/pending'))", $controller);

        // The pending register is reached from the Counter queue and has no tab
        // of its own; search, pagination and row actions still live there.
        $this->assertStringNotContainsString("base_url('cashier/pending')", $tabs);
        $this->assertStringNotContainsString("str_starts_with(\$uri, 'cashier/pending')", $tabs);
        $this->assertStringContainsString("base_url('cashier/pending')", $view);
        $this->assertStringContainsString("base_url('cashier/pending/delete')", $view);
        $this->assertStringContainsString('?from=cashier', $view);
        $this->assertStringNotContainsString("base_url('cashier/process/'", $view);

        // Pending payments no longer sit in the Payments sidebar group; the
        // ticket viewer opened from Cashier keeps the Cashier section active.
        $this->assertStringNotContainsString("base_url('penalties')", $sidebar);
        $this->assertStringContainsString('$fromCashier', $helper);
        $this->assertStringContainsString('$cashierTicket', $helper);
    }

    public function testCashierProcessComputesReceiptAndVoidActions(): void
    {
        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $process    = (string) file_get_contents(APPPATH . 'Views/admin/penalties/cashier_process.php');

        // The process screen posts the OR number from the active series; the
        // server requires that exact next number, not any free number in range.
        $this->assertStringContainsString("base_url('penalties/store')", $process);
        $this->assertStringContainsString('cashierTotalDisplay', $process);
        $this->assertStringContainsString('name="ticket_ids[]"', $process);
        $this->assertStringContainsString('name="payment_method"', $process);
        $this->assertStringContainsString('name="receipt_number"', $process);
        $this->assertStringContainsString('name="cash_received"', $process);
        $this->assertStringContainsString('next_orcr_number', $process);
        $this->assertStringContainsString('next_orcr_number', $controller);
        $this->assertStringContainsString('cash_received', $controller);
        $this->assertStringContainsString('change_amount', $controller);
        $this->assertStringContainsString('required', $process);
        $this->assertStringNotContainsString('Auto-assign', $process);
        $this->assertStringNotContainsString('receipt_number_edited', $process);
        $this->assertStringNotContainsString("getPost('receipt_number_edited')", $controller);
        $this->assertStringContainsString('or_number_parts($requestedOrNumber)', $controller);

        // A stale screen must reload instead of skipping ahead in the booklet.
        $model = (string) file_get_contents(APPPATH . 'Models/ViolatorRecord.php');
        $this->assertStringContainsString('Reload the page and confirm the printed number.', $model);
        $this->assertStringContainsString('Reload the page and confirm the printed number before recording the payment.', $controller);

        // A receipt can still be voided from Payment History.
        $this->assertStringContainsString("getPost('void_receipt') === '1'", $controller);
        $this->assertStringContainsString("where('receipt_number', \$receiptNumber)", $controller);

        // After printing, the OR page opens the next pending ticket directly.
        $routes  = (string) file_get_contents(APPPATH . 'Config/Routes.php');
        $receipt = (string) file_get_contents(APPPATH . 'Views/user/receipt.php');
        $this->assertStringContainsString('Print Receipt', $receipt);
        $this->assertStringContainsString('$routes->get(\'cashier/pending/next\'', $routes);
        $this->assertStringContainsString('function nextPending(', $controller);
        $this->assertStringContainsString("base_url('cashier/pending/next')", $receipt);
    }

    public function testPhoneDrawerKeepsLogoutReachableWithoutDuplicatingTheme(): void
    {
        $sidebar = (string) file_get_contents(APPPATH . 'Views/theme/sidebar.php');
        $layout  = (string) file_get_contents(APPPATH . 'Views/layouts/admin.php');

        // The header already carries the theme picker; one control per screen.
        $this->assertStringNotContainsString('themeSelectSidebar', $sidebar);
        $this->assertStringNotContainsString('sidebar-theme-switch', $sidebar);

        // Logout clears the home indicator, and the drawer never extends past
        // the visible viewport (100dvh), so the footer stays tappable.
        $this->assertStringContainsString('env(safe-area-inset-bottom, 0px)', $sidebar);
        $this->assertStringContainsString('height: 100dvh;', $layout);

        // The same footer lift applies on every mobile screen, so Profile
        // (which has no dock) keeps Logout above the browser chrome too.
        $this->assertStringContainsString(
            'padding-bottom: calc(96px + env(safe-area-inset-bottom, 0px))',
            $layout
        );

        // Floating install/offline notices must not sit over the drawer footer.
        $this->assertStringContainsString('body.sidebar-open .pwa-notice-stack', $layout);

        // The header picker is swapped with #mainContent on in-place
        // navigation: the change listener lives on body and app-nav re-syncs
        // the new picker, or the theme silently stops changing after one click.
        $this->assertStringContainsString("document.body.addEventListener('change'", $layout);
        $this->assertStringContainsString('window.AppShell.syncThemeSelects = syncThemeSelects;', $layout);
        $this->assertStringContainsString('window.AppShell.syncThemeSelects();', $layout);
    }

    public function testPageLabelsAreTrimmedInOnePlace(): void
    {
        $this->assertSame('Violators', app_nav_page_label('Violators - Admin'));
        $this->assertSame('My Recorded Violations', app_nav_page_label('My Recorded Violations - Traffic Officer'));
        $this->assertSame('Page', app_nav_page_label('   '));
    }

    public function testViewScriptsNoLongerReloadOnHistorySteps(): void
    {
        foreach (['admin/violators/index.php', 'admin/violators/directory.php'] as $view) {
            $source = (string) file_get_contents(APPPATH . 'Views/' . $view);
            $this->assertStringNotContainsString(
                "window.addEventListener('popstate', function () {\n            window.location.reload();",
                $source,
                $view . ' still forces a document reload on back/forward'
            );
        }
    }

    public function testEngineRunsScriptsKeptInsideSwappedContent(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString("nextMain.querySelectorAll('script')", $engine);
        $this->assertStringContainsString('contentScripts.push(node.cloneNode(true));', $engine);
        $this->assertStringContainsString('var allScripts = contentScripts.concat(scriptNodes);', $engine);
        $this->assertStringContainsString('runPageScripts(allScripts, scriptEnd)', $engine);
    }

    public function testEngineScopesInlineScriptsPerPageGeneration(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString('function isExecutableScript(node)', $engine);
        $this->assertStringContainsString('function wrapInlineScript(text)', $engine);
        $this->assertStringContainsString("return '{\\n' + text + '\\n}';", $engine);
        $this->assertStringContainsString('script.textContent = wrapInlineScript(node.textContent);', $engine);
    }

    public function testSidebarGroupsDoNotOverwriteBootstrapPrivateState(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        // Bootstrap 5.3's _isShown is a method. Assigning a boolean to it
        // throws on the next group click and leaves the sidebar unresponsive.
        $this->assertStringNotContainsString('_isShown =', $engine);
        $this->assertStringContainsString('instance._isTransitioning', $engine);
        $this->assertStringContainsString('shown.bs.collapse', $engine);
        $this->assertStringContainsString('hidden.bs.collapse', $engine);
    }

    public function testNavigationClicksYieldToPageHandlers(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString("nativeWinAdd.call(window, 'click'", $engine);
        $this->assertStringNotContainsString("nativeDocAdd.call(document, 'click'", $engine);

        // Inline handlers run first on an anchor. Excluding every onclick
        // forced Dashboard and similar safe links through a full document load.
        $this->assertStringNotContainsString("hasAttribute('onclick')", $engine);
        $this->assertStringContainsString('data-nav-href', $engine);
    }

    public function testNotificationTabsDoNotSwallowPanelClicks(): void
    {
        $layout = $this->layout();

        // applyFilter() stamps data-notification-filter on the whole menu, so a
        // bare closest('[data-notification-filter]') matches every click inside
        // the panel, calls preventDefault() and kills the row action forms.
        $this->assertStringContainsString(
            "event.target.closest('.notification-menu__tab[data-notification-filter]')",
            $layout
        );
        $this->assertStringNotContainsString(
            "event.target.closest('[data-notification-filter]')",
            $layout
        );
    }

    public function testPrefetchIsDrivenByExplicitIntentOnly(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString('MAX_PREFETCH_CONCURRENCY = 2', $engine);
        // Hover/focus/idle warm-up queued requests behind the click and read as
        // a delayed reload. Only a pointer-down on a link starts a prefetch.
        $this->assertStringNotContainsString('PREFETCH_IDLE_DELAY', $engine);
        $this->assertStringNotContainsString('schedulePrimaryPrefetch()', $engine);
        $this->assertStringContainsString("nativeDocAdd.call(document, 'pointerdown'", $engine);
        $this->assertStringContainsString("priority: urgent ? 'high' : 'low'", $engine);
    }

    public function testNavigationHasBoundedWaitAndNoDuplicateRequest(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString('NAV_TIMEOUT = 15000', $engine);
        $this->assertStringContainsString('pendingUrl === url.href', $engine);
        $this->assertStringContainsString('navGeneration', $engine);
        $this->assertStringContainsString('timedOut', $engine);
    }

    public function testClickableRowsUseSharedNavigation(): void
    {
        foreach (['admin/violators/index.php', 'admin/penalties/all.php'] as $view) {
            $source = (string) file_get_contents(APPPATH . 'Views/' . $view);

            $this->assertStringContainsString('data-nav-href=', $source, $view . ' should hand row clicks to the shared engine');
            $this->assertStringNotContainsString("onclick=\"window.location='", $source, $view . ' still forces a full load from a row');
            $this->assertStringNotContainsString('onclick="event.stopPropagation();"', $source, $view . ' blocks link clicks from reaching the shared engine');
        }
    }

    public function testChangeDrivenRefreshNeverReloadsTheDocument(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');
        $this->assertStringContainsString('MAX_AUTO_RELOADS = 0', $engine);

        foreach ([
            'admin/main/dashboard.php',
            'admin/violation_types/index.php',
            'admin/reports/violations.php',
            'violators/profile.php',
            'officer/profile.php',
            'admin/penalties/history.php',
        ] as $view) {
            $source = (string) file_get_contents(APPPATH . 'Views/' . $view);
            $this->assertStringNotContainsString(
                'location.reload()',
                $source,
                $view . ' still forces a document reload'
            );
        }

        $dashboard = (string) file_get_contents(APPPATH . 'Views/admin/main/dashboard.php');
        $this->assertStringContainsString('onchange="this.form.requestSubmit()"', $dashboard);
        $this->assertStringNotContainsString('onchange="this.form.submit()"', $dashboard);

        $history = (string) file_get_contents(APPPATH . 'Views/admin/penalties/history.php');
        $this->assertStringContainsString('window.AppNavigation.navigate(url.href, { skipCache: true })', $history);

        // Reverse, delete and OR corrections post in the background and ask
        // for JSON, then re-fetch the screen in place. The shell never tears
        // down, and the controller's message is shown after the swap.
        $this->assertStringContainsString('async function submitPaymentAction(form)', $history);
        $this->assertStringContainsString("'X-App-Navigation': '1', 'Accept': 'application/json'", $history);
        $this->assertStringContainsString("window.AppNavigation.navigate(target, { replace: true, skipCache: true })", $history);

        $controller = (string) file_get_contents(APPPATH . 'Controllers/Admin/PenaltyController.php');
        $this->assertStringContainsString('private function paymentActionResult(', $controller);
        $this->assertStringContainsString("\$this->request->getHeaderLine('X-App-Navigation') === '1'", $controller);
        $this->assertStringContainsString("return \$this->paymentActionResult(\$returnTo, 'Payment has been reversed", $controller);
        $this->assertStringContainsString("return \$this->paymentActionResult(\$redirectUrl, 'Violation ticket deleted", $controller);
    }

    public function testPaymentHistoryRefreshesItsDataWithoutReloading(): void
    {
        $engine  = (string) file_get_contents(FCPATH . 'js/app-nav.js');
        $history = (string) file_get_contents(APPPATH . 'Views/admin/penalties/history.php');

        // A payment recorded in another tab changes these figures. The engine
        // must never answer the screen from its in-memory copy, and the page
        // itself swaps only the changed blocks so the shell never redraws.
        $this->assertStringContainsString('function isLiveHtml(html)', $engine);
        $this->assertStringContainsString("html.indexOf('data-app-live')", $engine);
        $this->assertStringContainsString('data-app-live', $history);
        $this->assertStringContainsString('HISTORY_REFRESH_MS = 15000', $history);
        $this->assertStringContainsString('async function refreshHistoryData()', $history);
        $this->assertStringContainsString("headers: { 'X-App-Navigation': '1', 'Accept': 'text/html' }", $history);
        $this->assertStringContainsString('nextCard.innerHTML === card.innerHTML', $history);
        $this->assertStringNotContainsString('location.reload()', $history);

        // A hard reload paints the body before a trailing <style> is parsed.
        // The page CSS has to ride in the head or the first frame is unstyled.
        $stylesAt  = strpos($history, "section('styles')");
        $styleAt   = strpos($history, '<style>');
        $contentAt = strpos($history, "section('content')");
        $this->assertNotFalse($stylesAt);
        $this->assertNotFalse($styleAt);
        $this->assertNotFalse($contentAt);
        $this->assertLessThan($styleAt, $stylesAt);
        $this->assertLessThan($contentAt, $styleAt);
    }

    public function testDashboardKpiCssIsDeliveredWithTheMarkup(): void
    {
        $dashboard = (string) file_get_contents(APPPATH . 'Views/admin/main/dashboard.php');
        $script    = (string) file_get_contents(FCPATH . 'js/kpi-cards.js');

        // The KPI deck is the first block on the screen and the one that reads
        // as plain numbers if an external stylesheet is late. Both dashboard
        // stylesheets travel inside the page-styles section, so every swap
        // copies them together with the markup.
        $this->assertStringContainsString('data-dashboard-reference-css', $dashboard);
        $this->assertStringContainsString('data-dashboard-kpi-css', $dashboard);
        $this->assertStringContainsString('file_get_contents($dashboardCssFile)', $dashboard);
        $this->assertStringContainsString('css/dashboard-reference.css', $dashboard);
        $this->assertStringContainsString('css/kpi-cards.css', $dashboard);

        // The pointer script is loaded once but its listeners are page-scoped;
        // the dashboard re-arms them after an in-place swap.
        $this->assertStringContainsString('window.AppKpiCards.init = init;', $script);
        $this->assertStringContainsString('window.AppKpiCards.init()', $dashboard);
    }

    public function testKpiDeckRestoresEmojiMedallionsAndGravityFloat(): void
    {
        $deck = (string) file_get_contents(APPPATH . 'Views/admin/main/_kpi_deck.php');
        $css  = (string) file_get_contents(FCPATH . 'css/kpi-cards.css');

        $this->assertStringContainsString('kpi-card__emoji', $deck);
        $this->assertStringContainsString('kpi-card__emoji--warning', $deck);
        foreach (['👥', '💵', '💰', '⚠️'] as $emoji) {
            $this->assertStringContainsString($emoji, $deck);
        }
        $this->assertStringNotContainsString('bi-people-fill', $deck);
        $this->assertStringNotContainsString('bi-cash-stack', $deck);
        $this->assertStringNotContainsString('bi-pie-chart-fill', $deck);
        $this->assertStringNotContainsString('bi-exclamation-triangle-fill', $deck);

        // The medallion floats on translate so the hover scale on transform
        // can still compose with it; reduced motion removes both.
        $this->assertStringContainsString('animation: kpi-card-icon-gravity 12s', $css);
        $this->assertStringContainsString('@keyframes kpi-card-icon-gravity', $css);
        $this->assertStringContainsString('translate: 0 var(--kpi-gravity-y', $css);
        $this->assertStringContainsString('translate: none !important', $css);
        $this->assertStringContainsString('.kpi-card:hover .kpi-card__icon', $css);
    }

    public function testNatureChartShimmerWaitsForAClick(): void
    {
        $dashboard = (string) file_get_contents(APPPATH . 'Views/admin/main/dashboard.php');

        // The bars must not run a timed ambient cascade. The only light left
        // is the short pulse started by clicking a bar.
        $this->assertStringContainsString('const NATURE_SHIMMER_PULSE_MS', $dashboard);
        $this->assertStringContainsString('state.pulse = pulse;', $dashboard);
        $this->assertStringNotContainsString('NATURE_SHIMMER_SWEEP_MS', $dashboard);
        $this->assertStringNotContainsString('NATURE_SHIMMER_STAGGER_MS', $dashboard);
        $this->assertStringNotContainsString('NATURE_SHIMMER_REST_MS', $dashboard);
        $this->assertStringNotContainsString('window.setTimeout(begin', $dashboard);
    }

    public function testNatureLegendStopsAtTheTopEight(): void
    {
        $dashboard = (string) file_get_contents(APPPATH . 'Views/admin/main/dashboard.php');
        $css       = (string) file_get_contents(FCPATH . 'css/dashboard-reference.css');

        // The card mirrors the eight chart rows only. The complete catalogue
        // belongs in the violation-type dropdown/report, not in this legend.
        $this->assertStringContainsString('topRows.forEach((row, idx) => {', $dashboard);
        $this->assertStringNotContainsString('sortedData.forEach((row, idx) => {', $dashboard);
        $this->assertStringNotContainsString('id="natureShowAllBtn"', $dashboard);
        $this->assertStringNotContainsString('natureShowAllCount', $dashboard);
        $this->assertStringNotContainsString('Show all ', $dashboard);
        $this->assertStringNotContainsString('nature-show-all-btn', $css);
        $this->assertStringNotContainsString('is-expanded', $css);
    }

    public function testPageStylesAreWarmedBeforeTheSwapAndAnnounced(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');
        $layout = $this->layout();

        $this->assertStringContainsString('STYLE_WAIT_MS    = 900', $engine);
        $this->assertStringContainsString('function preloadPageStyles(doc)', $engine);
        $this->assertStringContainsString('return preloadPageStyles(doc).then(function () {', $engine);
        $this->assertStringContainsString('styleAlreadyReady(href)', $engine);
        $this->assertStringContainsString('(node.tagName === \'STYLE\' || isStylesheetLink(node))', $engine);

        $this->assertStringContainsString('id="appNavAnnouncer"', $layout);
        $this->assertStringContainsString('aria-live="polite"', $layout);
        $this->assertStringContainsString("getElementById('appNavAnnouncer')", $engine);
        $this->assertStringContainsString("announcer.textContent = announced + ' loaded'", $engine);
    }

    public function testFirstPaintIsCompleteWithoutABlankCover(): void
    {
        $layout = $this->layout();
        $inter  = (string) file_get_contents(FCPATH . 'vendor/inter/inter.css');
        $sw     = (string) file_get_contents(FCPATH . 'sw.js');

        // A blank cover hid the first frame, but read as a page reload. Preload
        // the icon font instead so the first painted frame is the finished one.
        $this->assertStringNotContainsString('app-boot-cover', $layout);
        $this->assertStringContainsString('rel="preload" as="font"', $layout);
        $this->assertStringContainsString(
            "base_url('vendor/bootstrap-icons/fonts/bootstrap-icons.woff2') ?>?1bb88866b4085542c8ed5fb61b9393dd",
            $layout
        );

        // Optional never swaps the fallback after the first paint, so the
        // header cannot reflow when Inter arrives.
        $this->assertStringContainsString('font-display:optional', $inter);
        $this->assertStringNotContainsString('font-display:swap', $inter);

        // The stylesheet asks for the hashed font URL; precache that exact URL
        // or the cache-first lookup misses on every visit.
        $this->assertStringContainsString(
            'vendor/bootstrap-icons/fonts/bootstrap-icons.woff2?1bb88866b4085542c8ed5fb61b9393dd',
            $sw
        );
    }

    public function testNavigationMarksTheClickedRailItemImmediately(): void
    {
        $engine = (string) file_get_contents(FCPATH . 'js/app-nav.js');

        $this->assertStringContainsString('function markActive(anchor)', $engine);
        $this->assertStringContainsString("anchor.closest('.sidebar')", $engine);
        $this->assertStringContainsString('markActive(anchor);', $engine);
    }
}
