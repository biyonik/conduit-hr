<?php

use Conduit\Routing\Router;

$router = app(Router::class);

// Public routes
$router->post('/api/auth/login', 'AuthController@login');

// Protected routes
$router->group(['prefix' => 'api', 'middleware' => 'auth'], function($router) {

    // Employees
    $router->get('/employees', 'EmployeeController@index');
    $router->post('/employees', 'EmployeeController@store');
    $router->get('/employees/{id}', 'EmployeeController@show');
    $router->put('/employees/{id}', 'EmployeeController@update');
    $router->delete('/employees/{id}', 'EmployeeController@destroy');

    // Leave Requests
    $router->get('/leaves', 'LeaveController@index');
    $router->post('/leaves', 'LeaveController@store');
    $router->put('/leaves/{id}/approve', 'LeaveController@approve');
    $router->put('/leaves/{id}/reject', 'LeaveController@reject');

    // Payroll
    $router->get('/payroll', 'PayrollController@index');
    $router->post('/payroll/calculate', 'PayrollController@calculateMonthly');
    $router->get('/payroll/{id}/payslip', 'PayrollController@getPayslip');

    // Documents
    $router->get('/documents', 'DocumentController@index');
    $router->post('/documents/upload', 'DocumentController@upload');
    $router->get('/documents/{id}', 'DocumentController@show');

    // Announcements
    $router->get('/announcements', 'AnnouncementController@index');
    $router->post('/announcements', 'AnnouncementController@store');
});
