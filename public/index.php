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

// ---- Rooms (Module 2, Van) ----
$router->get('/rooms', 'RoomController@index');
$router->get('/rooms/create', 'RoomController@create');
$router->post('/rooms/create', 'RoomController@create');
$router->get('/rooms/edit', 'RoomController@edit');
$router->post('/rooms/edit', 'RoomController@edit');
$router->post('/rooms/delete', 'RoomController@delete');

// ---- Beds (Module 2, Van) ----
$router->get('/beds', 'BedController@index');
$router->get('/beds/create', 'BedController@create');
$router->post('/beds/create', 'BedController@create');
$router->get('/beds/edit', 'BedController@edit');
$router->post('/beds/edit', 'BedController@edit');
$router->post('/beds/delete', 'BedController@delete');

$router->post('/beds/occupy', 'BedController@occupy');
$router->post('/beds/release', 'BedController@release');

// ---- Maintenance requests (Module 2, Van) ----
$router->get('/maintenance-requests', 'MaintenanceRequestController@index');
$router->get('/maintenance-requests/create', 'MaintenanceRequestController@create');
$router->post('/maintenance-requests/create', 'MaintenanceRequestController@create');
$router->get('/maintenance-requests/edit', 'MaintenanceRequestController@edit');
$router->post('/maintenance-requests/edit', 'MaintenanceRequestController@edit');
$router->post('/maintenance-requests/delete', 'MaintenanceRequestController@delete');

// ---- Buildings (Module 2, Van) ----
$router->get('/buildings', 'BuildingController@index');
$router->get('/buildings/create', 'BuildingController@create');
$router->post('/buildings/create', 'BuildingController@create');
$router->get('/buildings/edit', 'BuildingController@edit');
$router->post('/buildings/edit', 'BuildingController@edit');
$router->post('/buildings/delete', 'BuildingController@delete');

// ---- Room types (Module 2, Van) ----
$router->get('/room-types', 'RoomTypeController@index');
$router->get('/room-types/create', 'RoomTypeController@create');
$router->post('/room-types/create', 'RoomTypeController@create');
$router->get('/room-types/edit', 'RoomTypeController@edit');
$router->post('/room-types/edit', 'RoomTypeController@edit');
$router->post('/room-types/delete', 'RoomTypeController@delete');

try {
    $router->dispatch();
} catch (Throwable $e) {
    // Never show the real error to the user (it can leak SQL or paths).
    // Write it to the PHP error log instead and show a friendly 500 page.
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    require ROOT . '/app/Views/errors/500.php';
}
