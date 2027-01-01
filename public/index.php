<?php
/**
 * Front controller: the ONLY entry point of the website.
 * Every URL goes through this file, then the Router picks Controller@action.
 */
session_start();

require_once __DIR__ . '/../config/config.php';
require_once ROOT . '/core/helpers.php';

// Autoload: "new StudentController()" loads app/Controllers/StudentController.php
spl_autoload_register(function (string $class): void {
    foreach (['/app/Controllers/', '/app/Models/', '/core/'] as $folder) {
        $file = ROOT . $folder . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

$router = new Router();

// ---- Auth ----
$router->get('/login', 'AuthController@login');
$router->post('/login', 'AuthController@login');
$router->post('/logout', 'AuthController@logout');

// ---- Dashboard ----
$router->get('/', 'HomeController@index');

// ---- Students (sample CRUD, Long) ----
$router->get('/students', 'StudentController@index');
$router->get('/students/create', 'StudentController@create');
$router->post('/students/create', 'StudentController@create');
$router->get('/students/edit', 'StudentController@edit');
$router->post('/students/edit', 'StudentController@edit');
$router->post('/students/delete', 'StudentController@delete');

// ---- Add the routes of your own tables below, same pattern ----

// ---- Users (accounts, Long) ----
$router->get('/users', 'UserController@index');
$router->get('/users/create', 'UserController@create');
$router->post('/users/create', 'UserController@create');
$router->get('/users/edit', 'UserController@edit');
$router->post('/users/edit', 'UserController@edit');
$router->post('/users/delete', 'UserController@delete');

// ---- Student documents (Long) ----
$router->get('/documents', 'StudentDocumentController@index');
$router->get('/documents/create', 'StudentDocumentController@create');
$router->post('/documents/create', 'StudentDocumentController@create');
$router->get('/documents/edit', 'StudentDocumentController@edit');
$router->post('/documents/edit', 'StudentDocumentController@edit');
$router->post('/documents/delete', 'StudentDocumentController@delete');
$router->post('/documents/approve', 'StudentDocumentController@approve');
$router->post('/documents/reject', 'StudentDocumentController@reject');

// ---- Roles and faculties (Long) ----
$router->get('/roles', 'RoleController@index');
$router->get('/roles/create', 'RoleController@create');
$router->post('/roles/create', 'RoleController@create');
$router->get('/roles/edit', 'RoleController@edit');
$router->post('/roles/edit', 'RoleController@edit');
$router->post('/roles/delete', 'RoleController@delete');

$router->get('/faculties', 'FacultyController@index');
$router->get('/faculties/create', 'FacultyController@create');
$router->post('/faculties/create', 'FacultyController@create');
$router->get('/faculties/edit', 'FacultyController@edit');
$router->post('/faculties/edit', 'FacultyController@edit');
$router->post('/faculties/delete', 'FacultyController@delete');

// ---- Student self-service (Long) ----
$router->get('/my/documents', 'MyDocumentController@index');
$router->post('/my/documents/create', 'MyDocumentController@create');
$router->post('/my/documents/delete', 'MyDocumentController@delete');
// ---- Module 3: Registration & Contracts (Viet) ----
$router->get('/registration-periods', 'RegistrationPeriodController@index');
$router->get('/registration-periods/create', 'RegistrationPeriodController@create');
$router->post('/registration-periods/create', 'RegistrationPeriodController@create');
$router->get('/registration-periods/edit', 'RegistrationPeriodController@edit');
$router->post('/registration-periods/edit', 'RegistrationPeriodController@edit');
$router->post('/registration-periods/delete', 'RegistrationPeriodController@delete');

$router->get('/priority-criteria', 'PriorityCriteriaController@index');
$router->get('/priority-criteria/create', 'PriorityCriteriaController@create');
$router->post('/priority-criteria/create', 'PriorityCriteriaController@create');
$router->get('/priority-criteria/edit', 'PriorityCriteriaController@edit');
$router->post('/priority-criteria/edit', 'PriorityCriteriaController@edit');
$router->post('/priority-criteria/delete', 'PriorityCriteriaController@delete');

$router->get('/contracts', 'ContractController@index');
$router->get('/contracts/create', 'ContractController@create');
$router->post('/contracts/create', 'ContractController@create');
$router->get('/contracts/edit', 'ContractController@edit');
$router->post('/contracts/edit', 'ContractController@edit');
$router->post('/contracts/delete', 'ContractController@delete');
$router->get('/contracts/export', 'ContractController@export');
$router->get('/contracts/print', 'ContractController@printContract');

$router->get('/check-records', 'CheckRecordController@index');
$router->get('/check-records/create', 'CheckRecordController@create');
$router->post('/check-records/create', 'CheckRecordController@create');
$router->get('/check-records/edit', 'CheckRecordController@edit');
$router->post('/check-records/edit', 'CheckRecordController@edit');
$router->post('/check-records/delete', 'CheckRecordController@delete');

$router->get('/room-applications', 'RoomApplicationController@index');
$router->get('/room-applications/create', 'RoomApplicationController@create');
$router->post('/room-applications/create', 'RoomApplicationController@create');
$router->get('/room-applications/edit', 'RoomApplicationController@edit');
$router->post('/room-applications/edit', 'RoomApplicationController@edit');
$router->post('/room-applications/delete', 'RoomApplicationController@delete');
$router->get('/room-applications/approve', 'RoomApplicationController@approve');
$router->post('/room-applications/approve', 'RoomApplicationController@approve');
$router->post('/room-applications/reject', 'RoomApplicationController@reject');
$router->get('/room-applications/auto-assign', 'RoomApplicationController@autoAssign');
$router->post('/room-applications/auto-assign', 'RoomApplicationController@autoAssign');
// Meter Reading routes
$router->get('/meter-readings', 'MeterReadingController@index');
$router->get('/meter-readings/create', 'MeterReadingController@create');
$router->post('/meter-readings/create', 'MeterReadingController@create');
$router->get('/meter-readings/edit', 'MeterReadingController@edit');
$router->post('/meter-readings/edit', 'MeterReadingController@edit');
$router->post('/meter-readings/delete', 'MeterReadingController@delete');

// Invoice routes
$router->get('/invoices', 'InvoiceController@index');
$router->get('/invoices/create', 'InvoiceController@create');
$router->post('/invoices/create', 'InvoiceController@create');
$router->get('/invoices/edit', 'InvoiceController@edit');
$router->post('/invoices/edit', 'InvoiceController@edit');
$router->post('/invoices/delete', 'InvoiceController@delete');
$router->post('/invoices/generate', 'InvoiceController@generate');

// Payment routes
$router->get('/payments', 'PaymentController@index');
$router->get('/payments/create', 'PaymentController@create');
$router->post('/payments/create', 'PaymentController@create');
$router->get('/payments/edit', 'PaymentController@edit');
$router->post('/payments/edit', 'PaymentController@edit');
$router->post('/payments/delete', 'PaymentController@delete');

// Violation Type routes
$router->get('/violation-types', 'ViolationTypeController@index');
$router->get('/violation-types/create', 'ViolationTypeController@create');
$router->post('/violation-types/create', 'ViolationTypeController@create');
$router->get('/violation-types/edit', 'ViolationTypeController@edit');
$router->post('/violation-types/edit', 'ViolationTypeController@edit');
$router->post('/violation-types/toggle', 'ViolationTypeController@toggle');
$router->post('/violation-types/delete', 'ViolationTypeController@delete');

// Violation Record routes
$router->get('/violation-records', 'ViolationRecordController@index');
$router->get('/violation-records/create', 'ViolationRecordController@create');
$router->post('/violation-records/create', 'ViolationRecordController@create');
$router->get('/violation-records/edit', 'ViolationRecordController@edit');
$router->post('/violation-records/edit', 'ViolationRecordController@edit');
$router->post('/violation-records/delete', 'ViolationRecordController@delete');

try {
    $router->dispatch();
} catch (Throwable $e) {
    // Never show the real error to the user (it can leak SQL or paths).
    // Write it to the PHP error log instead and show a friendly 500 page.
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    require ROOT . '/app/Views/errors/500.php';
}
