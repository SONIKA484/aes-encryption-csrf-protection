<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers/Response.php';
require_once __DIR__ . '/../app/helpers/JWT.php';
require_once __DIR__ . '/../app/helpers/EncryptionHelper.php';
require_once __DIR__ . '/../app/helpers/Csrf.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Router.php';
require_once __DIR__ . '/../app/models/User.php';
require_once __DIR__ . '/../app/models/Patient.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/PatientController.php';
require_once __DIR__ . '/../app/middleware/JsonMiddleware.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/middleware/CsrfMiddleware.php';

// ─────────────────────────────────────────
// Run JSON Middleware
// ─────────────────────────────────────────
$request = JsonMiddleware::handle();

// ─────────────────────────────────────────
// Create Router
// ─────────────────────────────────────────
$router = new Router();

// ─────────────────────────────────────────
// Create Controllers
// ─────────────────────────────────────────
$authController    = new AuthController(new User(new Database()));
$patientController = new PatientController(new Patient(new Database()));

// ─────────────────────────────────────────
// Get URL and Method
// ─────────────────────────────────────────
$url    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$url    = str_replace('/aes_csrf', '', $url);
$method = $_SERVER['REQUEST_METHOD'];

// ─────────────────────────────────────────
// PUBLIC ROUTES
// No token required
// ─────────────────────────────────────────

// Register
$router->add('POST', '/api/register', function() use ($authController, $request) {
    $authController->register($request);
});

// Login → returns access_token + csrf_token
//       → sets refresh_token cookie
$router->add('POST', '/api/login', function() use ($authController, $request) {
    $authController->login($request);
});

// Refresh → get new access token
$router->add('POST', '/api/token/refresh', function() use ($authController, $request) {
    $authController->refresh($request);
});

// ─────────────────────────────────────────
// PROTECTED ROUTES
// Requires: JWT token + CSRF token
// ─────────────────────────────────────────

// Logout
$router->add('POST', '/api/logout', function() use ($authController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $authController->logout($request);
});

// Get all patients
$router->add('GET', '/api/patients', function() use ($patientController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $patientController->getAll($request);
});

// Get patient by ID
$router->add('GET', '/api/patients/{id}', function($id) use ($patientController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $patientController->getById($request, $id);
});

// Create patient
$router->add('POST', '/api/patients', function() use ($patientController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $patientController->create($request);
});

// Update patient
$router->add('PUT', '/api/patients/{id}', function($id) use ($patientController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $patientController->update($request, $id);
});

// Delete patient
$router->add('DELETE', '/api/patients/{id}', function($id) use ($patientController, $request) {
    $request['user'] = AuthMiddleware::handle();
    CsrfMiddleware::handle();
    $patientController->delete($request, $id);
});

// ─────────────────────────────────────────
// Dispatch Request
// ─────────────────────────────────────────
$router->dispatch($method, $url);

?>