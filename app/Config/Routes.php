<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'AuthController::login');

// Auth Routes
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::loginPost');
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::forgotPasswordPost');
// Ask the administrator for a fresh recovery code. This creates a pending
// request only; it never issues or emails a code.
$routes->post('forgot-password/request', 'AuthController::requestRecoveryCode');
// Step 2 of the recovery page. Kept as an explicit path so the two forms have
// separate, readable endpoints; both resolve to the same verified reset.
$routes->post('forgot-password/reset', 'AuthController::forgotPasswordPost');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::registerPost');
$routes->post('logout', 'AuthController::logout');

// Google Sign-In (existing accounts only; never creates users)
$routes->get('auth/google', 'GoogleAuthController::start');
$routes->get('auth/google/callback', 'GoogleAuthController::callback');
$routes->post('auth/google/credential', 'GoogleAuthController::credential');

// Public Portal Route
$routes->get('lookup', 'LookupController::index');

// Officer Routes
$routes->group('officer', ['filter' => 'officer'], function($routes) {
    $routes->get('/', 'Officer\OfficerController::index');
    $routes->get('profile', 'Officer\OfficerController::profile');
    $routes->get('profile/enforcement-summary', 'Officer\OfficerController::enforcementSummary');
    $routes->post('profile/photo', 'Officer\OfficerController::updateProfilePhoto');
    $routes->post('profile/photo/remove', 'Officer\OfficerController::removeProfilePhoto');
    $routes->post('profile/update', 'Officer\OfficerController::updateProfile');
    $routes->post('profile/confirm-area', 'Officer\OfficerController::confirmAssignedArea');
    $routes->post('profile/duty-status', 'Officer\OfficerController::updateDutyStatus');

    $routes->post('store', 'Officer\OfficerController::store');
    $routes->get('next-tct-number', 'Officer\OfficerController::nextTctNumber');
    $routes->get('violations', 'Officer\OfficerController::violations');

    // Live payment / repeat-offender feed for the enforcer notification bell.
    $routes->get('notifications/feed', 'Officer\NotificationController::feed');
    $routes->post('notifications/seen', 'Officer\NotificationController::seen');

    $routes->get('violator-records', 'Officer\OfficerController::violatorRecordsApi');
    $routes->get('violator-profile/(:num)', 'Officer\OfficerController::violatorProfile/$1');
    $routes->post('violator/(:num)/photo', 'Officer\OfficerController::updateViolatorPhoto/$1');
    $routes->post('violator/(:num)/photo/remove', 'Officer\OfficerController::removeViolatorPhoto/$1');
    $routes->get('violator/(:any)', 'Officer\OfficerController::violatorRecord/$1');
    $routes->get('view/(:num)', 'Officer\OfficerController::view/$1');
    $routes->post('update/(:num)', 'Officer\OfficerController::update/$1');
    $routes->post('delete/(:num)', 'Officer\OfficerController::delete/$1');
    $routes->post('cancel/(:num)', 'Officer\OfficerController::cancel/$1');
    $routes->post('violation-types/store', 'Officer\OfficerController::storeViolationType');
});

// Driver/User Routes
$routes->group('user', ['filter' => 'auth'], function($routes) {
    $routes->get('dashboard', 'User\UserController::index');
    $routes->get('violations', 'User\UserController::violations');
    $routes->get('history', 'User\UserController::history');
    $routes->get('view/(:segment)', 'User\UserController::viewViolation/$1');
    $routes->get('pay/(:segment)', 'User\UserController::payViolation/$1');
    $routes->post('pay/process', 'User\UserController::processPayment');
    $routes->get('receipt/(:segment)', 'User\UserController::receipt/$1');
});

// Admin Routes
$routes->group('', ['filter' => 'admin'], function($routes) {
    $routes->get('dashboard', 'Admin\AdminController::index');

    
    // Violator registry (every apprehension on record)
    $routes->get('violators', 'Admin\ViolatorController::index');
    // Printable apprehension and sanction report for one violator
    $routes->get('violators/report/(:num)', 'Admin\ViolatorController::report/$1');

    // User CRUD Routes
    $routes->get('users', 'Admin\UserController::index');
    $routes->get('users/view/(:num)', 'Admin\UserController::viewDriver/$1');
    $routes->get('users/view-enforcer/(:num)', 'Admin\UserController::viewEnforcer/$1');
    $routes->get('users/create', 'Admin\UserController::create');
    $routes->post('users/store', 'Admin\UserController::store');
    // Quick Gmail registration from the User Management directory modal
    $routes->post('users/register-gmail', 'Admin\UserController::registerGmail');
    // Debounced availability check used by that modal before submitting
    $routes->post('users/check-email', 'Admin\UserController::checkEmail');
    $routes->get('users/edit/(:num)', 'Admin\UserController::edit/$1');
    $routes->post('users/update/(:num)', 'Admin\UserController::update/$1');
    // Admin-set password from the row actions menu. The account owner is
    // notified by email and every existing session is invalidated.
    $routes->post('users/change-password/(:num)', 'Admin\UserController::changePassword/$1');
    $routes->post('users/delete/(:num)', 'Admin\UserController::delete/$1');
    $routes->post('users/recovery-code/(:num)', 'Admin\UserController::generateRecoveryCode/$1');
    // Read-only: duty status is owned by the enforcer, the admin list only reads it.
    $routes->get('users/duty-status', 'Admin\UserController::dutyStatusApi');

    // Password-reset request review queue. A code is only issued after the
    // administrator verifies the requester and approves the request.
    $routes->get('password-reset-requests', 'Admin\PasswordResetRequestController::index');
    $routes->post('password-reset-requests/approve/(:num)', 'Admin\PasswordResetRequestController::approve/$1');
    $routes->post('password-reset-requests/decline/(:num)', 'Admin\PasswordResetRequestController::decline/$1');
    // History rows are archived, not hard-deleted, so the audit trail survives.
    $routes->post('password-reset-requests/archive/(:num)', 'Admin\PasswordResetRequestController::archive/$1');

    // Admin-only Gmail sender setup for recovery-code delivery. The App
    // Password is encrypted before storage and never rendered back.
    $routes->get('email-delivery', 'Admin\EmailDeliveryController::index');
    $routes->post('email-delivery/save', 'Admin\EmailDeliveryController::save');
    $routes->post('email-delivery/test', 'Admin\EmailDeliveryController::test');
    $routes->post('email-delivery/clear', 'Admin\EmailDeliveryController::clear');

    // Shared public support-contact details. Reached only from Settings in
    // the sidebar; no API keys or integration secrets are stored here.
    $routes->get('settings/support-contact', 'Admin\SupportContactController::index');
    $routes->post('settings/support-contact', 'Admin\SupportContactController::save');
    $routes->post('settings/support-contact/reset', 'Admin\SupportContactController::reset');

    // Database backup directory. Downloads are ZIP-only, restores accept a
    // signed ZIP, and the automatic generator can be scheduled with Spark.
    $routes->get('settings/backup', 'Admin\BackupController::index');
    $routes->post('settings/backup/create', 'Admin\BackupController::create');
    $routes->get('settings/backup/download/(:segment)', 'Admin\BackupController::download/$1');
    $routes->post('settings/backup/delete', 'Admin\BackupController::delete');
    $routes->post('settings/backup/settings', 'Admin\BackupController::saveSettings');
    $routes->post('settings/backup/run-auto', 'Admin\BackupController::runAuto');
    $routes->post('settings/backup/restore', 'Admin\BackupController::restore');

    // Penalty & Payment Routes
    $routes->get('penalties', 'Admin\PenaltyController::index');
    $routes->get('penalties/all', 'Admin\PenaltyController::all');
    $routes->get('penalties/view/(:num)', 'Admin\PenaltyController::view/$1');
    $routes->get('penalties/pay/(:num)', 'Admin\PenaltyController::pay/$1');
    $routes->post('penalties/store', 'Admin\PenaltyController::store');
    $routes->post('penalties/cancel/(:num)', 'Admin\PenaltyController::cancel/$1');
    $routes->post('penalties/delete/(:num)', 'Admin\PenaltyController::delete/$1');
    $routes->get('penalties/history', 'Admin\PenaltyController::history');
    $routes->get('penalties/receipt/(:segment)', 'Admin\PenaltyController::receipt/$1');
    $routes->post('penalties/receipt/update/(:num)', 'Admin\PenaltyController::updateReceiptNumber/$1');
    $routes->post('penalties/reverse/(:num)', 'Admin\PenaltyController::reverse/$1');
    $routes->get('penalties/search', 'Admin\PenaltyController::search');
    $routes->get('penalties/violator-records', 'Officer\OfficerController::violatorRecordsApi');
    $routes->get('penalties/violator/(:num)', 'Admin\PenaltyController::violatorProfile/$1');

    // Violation Types Routes
    $routes->get('violation-types', 'Admin\ViolationTypeController::index');
    $routes->post('violation-types/store', 'Admin\ViolationTypeController::store');
    $routes->post('violation-types/update', 'Admin\ViolationTypeController::update');
    $routes->post('violation-types/delete/(:num)', 'Admin\ViolationTypeController::delete/$1');

    // Reports Routes
    $routes->get('reports', 'Admin\AdminController::reports');
    $routes->get('reports/violations', 'Admin\AdminController::violationsReport');
    $routes->get('reports/violations-export-csv', 'Admin\AdminController::exportViolationsCsv');
    // Violator reports: pick a person, then open their apprehension sheet
    $routes->get('reports/violators', 'Admin\ViolatorController::directory');
    // Full calendar year, all violators, month by month
    $routes->get('reports/violators/year', 'Admin\ViolatorController::yearReport');
    // One period at a time — weekly, monthly or a custom range — all violators
    $routes->get('reports/violators/period', 'Admin\ViolatorController::periodReport');
    // Old "all violators" address still sits in open tabs and bookmarks
    $routes->get('reports/violators/all', 'Admin\ViolatorController::yearReport');
    $routes->get('reports/export-csv', 'Admin\AdminController::exportReportCsv');

    // Notification inbox and the shell's background refresh endpoint
    $routes->get('notifications', 'Admin\NotificationController::index');
    $routes->get('notifications/feed', 'Admin\NotificationController::feed');
    // Opening the bell resolves the unread badge for the current feed
    $routes->post('notifications/seen', 'Admin\NotificationController::seen');
    // Header notification actions (dismiss or turn off/on one item)
    $routes->post('notifications/action', 'Admin\NotificationController::action');

    // Real-time API Routes (JSON)
    $routes->get('api/nature-summary', 'Admin\AdminController::natureSummaryJson');
    // Trend card data for the dashboard's in-place month switching
    $routes->get('api/dashboard-trend', 'Admin\AdminController::dashboardTrendJson');
    // Monthly chart data, polled so the current month updates in place
    $routes->get('api/monthly-breakdown', 'Admin\AdminController::monthlyBreakdownJson');
});

// Inspection Routes (Accessible by Admin and Officer)
$routes->group('inspections', ['filter' => 'officer'], function($routes) {
    $routes->get('/', 'InspectionController::index');
    $routes->get('create', 'InspectionController::create');
    $routes->post('store', 'InspectionController::store');
    $routes->get('edit/(:num)', 'InspectionController::edit/$1');
    $routes->post('update/(:num)', 'InspectionController::update/$1');
    $routes->post('delete/(:num)', 'InspectionController::delete/$1');
    $routes->get('print/(:num)', 'InspectionController::print/$1');
});
