<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', function() {
    helper('auth');
    if (isLoggedIn()) {
        return redirect()->to(base_url('dashboard'));
    } else {
        return redirect()->to(base_url('auth/login'));
    }
});

// Authentication Routes
$routes->get('auth/login', 'Auth::login');
$routes->post('auth/processLogin', 'Auth::processLogin', ['filter' => 'auth-form-csrf']);
$routes->post('auth/logout', 'Auth::logout', ['filter' => ['auth', 'csrf']]);
$routes->get('auth/forgot-password', 'Auth::forgotPassword');
$routes->post('auth/processForgotPassword', 'Auth::processForgotPassword', ['filter' => 'auth-form-csrf:forgot-password']);

// Google OAuth Routes
$routes->get('auth/google', 'Auth::googleLogin');
$routes->get('auth/google/callback', 'Auth::callback');

// Keep existing photo links behind the login filter.
$routes->get('photos/serve/(:any)', 'Photos::serve/$1', ['filter' => 'auth']);

$routes->group('dashboard', ['filter' => ['auth', 'csrf']], function($routes) {
    $routes->get('/', 'Dashboard::index');

    // Dashboard Quick Actions
    $routes->post('quick-dispatch/(:num)', 'Dashboard::quickDispatch/$1');
    $routes->post('quick-refer/(:num)', 'Dashboard::quickRefer/$1');
    $routes->get('api/stats', 'Dashboard::apiStats');

    // Users/Customers Routes
    $routes->get('users', 'Dashboard::users');
    $routes->get('users/create', 'Dashboard::createUser');
    $routes->post('users/store', 'Dashboard::storeUser');
    $routes->get('users/edit/(:num)', 'Dashboard::editUser/$1');
    $routes->post('users/update/(:num)', 'Dashboard::updateUser/$1');
    $routes->post('users/delete/(:num)', 'Dashboard::deleteUser/$1');



    // Jobs Routes
    $routes->get('jobs', 'Jobs::index');
    $routes->get('jobs/create', 'Jobs::create');
    $routes->post('jobs/store', 'Jobs::store');
    $routes->post('jobs/customer-lookup', 'Jobs::lookupWalkInCustomer');
    $routes->post('jobs/device-brands', 'Jobs::storeDeviceBrand');
    $routes->get('jobs/view/(:num)', 'Jobs::view/$1');
    $routes->get('jobs/edit/(:num)', 'Jobs::edit/$1');
    $routes->post('jobs/update/(:num)', 'Jobs::update/$1');
    $routes->post('jobs/delete/(:num)', 'Jobs::delete/$1');
    $routes->post('jobs/updateStatus/(:num)', 'Jobs::updateStatus/$1');
    $routes->post('jobs/refer-to-service-center/(:num)', 'Jobs::referToServiceCenter/$1');

    // Reports Routes
    $routes->get('reports', 'Reports::index');
    $routes->get('reports/export', 'Reports::export');

    // Activity Logs Routes
    $routes->get('activity-logs', 'ActivityLogs::index');
    $routes->get('activity-logs/view/(:num)', 'ActivityLogs::view/$1');

    // Photos Routes
    $routes->get('photos', 'Photos::index');
    $routes->get('photos/upload', 'Photos::upload');
    $routes->post('photos/store', 'Photos::store');
    $routes->get('photos/view/(:num)', 'Photos::view/$1');
    $routes->get('photos/serve/(:any)', 'Photos::serve/$1');
    $routes->post('photos/delete/(:num)', 'Photos::delete/$1');
    $routes->get('photos/job/(:num)', 'Photos::byJob/$1');
    $routes->get('photos/referred/(:num)', 'Photos::byReferred/$1');

    // Referred (Dispatch) Routes
    $routes->get('referred', 'Referred::index');
    $routes->get('referred/create', 'Referred::create');
    $routes->post('referred/store', 'Referred::store');
    $routes->get('referred/view/(:num)', 'Referred::view/$1');
    $routes->get('referred/edit/(:num)', 'Referred::edit/$1');
    $routes->post('referred/update/(:num)', 'Referred::update/$1');
    $routes->post('referred/delete/(:num)', 'Referred::delete/$1');
    $routes->post('referred/updateStatus/(:num)', 'Referred::updateStatus/$1');

    // Enhanced dispatch routes (accessible by both admin and user)
    $routes->post('referred/quick-dispatch/(:num)', 'Referred::quickDispatch/$1');
    $routes->post('referred/mark-ready/(:num)', 'Referred::markReadyForDispatch/$1');
    $routes->get('referred/stats', 'Referred::getDispatchStats');

    // Service Centers Routes
    $routes->get('service-centers', 'ServiceCenters::index');
    $routes->get('service-centers/create', 'ServiceCenters::create');
    $routes->post('service-centers/store', 'ServiceCenters::store');
    $routes->get('service-centers/edit/(:num)', 'ServiceCenters::edit/$1');
    $routes->post('service-centers/update/(:num)', 'ServiceCenters::update/$1');
    $routes->post('service-centers/delete/(:num)', 'ServiceCenters::delete/$1');
    $routes->get('service-centers/search', 'ServiceCenters::search');

    // Technicians Routes (View Only - Create/Edit via User Management)
    $routes->get('technicians', 'Technicians::index');
    $routes->get('technicians/view/(:num)', 'Technicians::view/$1');

    // User Management Routes
    $routes->get('user-management', 'UserManagement::index');
    $routes->get('user-management/create', 'UserManagement::create');
    $routes->post('user-management/store', 'UserManagement::store');
    $routes->get('user-management/view/(:num)', 'UserManagement::view/$1');
    $routes->get('user-management/edit/(:num)', 'UserManagement::edit/$1');
    $routes->post('user-management/update/(:num)', 'UserManagement::update/$1');
    $routes->post('user-management/delete/(:num)', 'UserManagement::delete/$1');
    $routes->post('user-management/updateStatus/(:num)', 'UserManagement::updateStatus/$1');

    // SMS Routes (Dedicated SMS Controller)
    $routes->post('sms/bulk', 'Sms::sendBulkSms');
    $routes->post('sms/user/(:num)', 'Sms::sendSmsToUser/$1');

    // Bug Reports Routes (Admin Only)
    $routes->get('bug-reports', 'BugReports::index');
    $routes->get('bug-reports/create', 'BugReports::create');
    $routes->post('bug-reports/store', 'BugReports::store');
    $routes->get('bug-reports/view/(:num)', 'BugReports::view/$1');
    $routes->get('bug-reports/edit/(:num)', 'BugReports::edit/$1');
    $routes->post('bug-reports/update/(:num)', 'BugReports::update/$1');
    $routes->post('bug-reports/delete/(:num)', 'BugReports::delete/$1');
    $routes->get('bug-reports/serve/(:any)', 'BugReports::serve/$1');

    // Profile Route
    $routes->get('profile', 'Dashboard::profile');

});
