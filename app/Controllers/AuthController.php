<?php

class AuthController
{
    private $userModel;
    private $config;

    public function __construct(User $user)
    {
        $this->userModel = $user;
        // Load the config array once so we can safely use config timing settings
        $this->config = require dirname(__DIR__, 2) . '/config/config.php';
    }

    // ─────────────────────────────────────────
    // REGISTER
    // POST /api/register
    // ─────────────────────────────────────────
    public function register($request)
    {
        $body = $request['body'];

        // Validate fields
        $errors = [];
        if (empty($body['name'] ?? ''))     $errors['name']     = 'Name is required';
        if (empty($body['email'] ?? ''))    $errors['email']    = 'Email is required';
        if (empty($body['password'] ?? '')) $errors['password'] = 'Password is required';

        if (!empty($errors)) Response::validationError($errors);

        if (!filter_var($body['email'], FILTER_VALIDATE_EMAIL)) {
            Response::validationError(['email' => 'Invalid email format']);
        }

        if (strlen($body['password']) < 6) {
            Response::validationError(['password' => 'Password must be at least 6 characters']);
        }

        $result = $this->userModel->create(
            $body['name'],
            $body['email'],
            $body['password']
        );

        if (!$result['success']) Response::error($result['message'], 400);

        Response::success('User registered successfully', [
            'user_id' => $result['user_id']
        ], 201);
    }

    // ─────────────────────────────────────────
    // LOGIN
    // POST /api/login
    // Returns: access_token + csrf_token
    // Sets: refresh_token cookie
    // ─────────────────────────────────────────
    public function login($request)
    {
        $body = $request['body'];

        // Validate fields
        $errors = [];
        if (empty($body['email'] ?? ''))    $errors['email']    = 'Email is required';
        if (empty($body['password'] ?? '')) $errors['password'] = 'Password is required';

        if (!empty($errors)) Response::validationError($errors);

        // Find user
        $user = $this->userModel->findByEmail($body['email']);
        if (!$user) Response::error('Invalid email or password', 401);

        // Verify password
        if (!$this->userModel->verifyPassword($body['password'], $user['password'])) {
            Response::error('Invalid email or password', 401);
        }

        // Generate Access Token (15 min)
        $accessToken = JWT::generateAccessToken($user['id'], $user['email']);

        // Generate Refresh Token (2 days)
        $refreshToken = JWT::generateRefreshToken();

        // Save refresh token to DB
        $this->userModel->saveRefreshToken($user['id'], $refreshToken);

        // Generate CSRF Token
        $csrfToken = CSRF::generateToken();

        // Set refresh token as HttpOnly cookie using configuration array values
        $refreshExpiry = (int)$this->config['refresh_token_expiry'];
        setcookie('refresh_token', $refreshToken, [
            'expires'  => time() + $refreshExpiry,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        // Send access token + csrf token in response
        Response::success('Login successful', [
            'access_token' => $accessToken,
            'csrf_token'   => $csrfToken,   
            'expires_in'   => (int)$this->config['jwt']['expiry'], // Fixed: Safe integer read ✅
            'user'         => [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email']
            ]
        ]);
    }

    // ─────────────────────────────────────────
    // REFRESH TOKEN
    // POST /api/token/refresh
    // ─────────────────────────────────────────
    public function refresh($request)
    {
        // Get refresh token from cookie
        $refreshToken = $_COOKIE['refresh_token'] ?? '';

        if (empty($refreshToken)) {
            Response::unauthorized('Refresh token not found. Please login again.');
        }

        // Find user by refresh token
        $user = $this->userModel->findByRefreshToken($refreshToken);

        if (!$user) {
            Response::unauthorized('Refresh token expired. Please login again.');
        }

        // Generate NEW access token
        $newAccessToken = JWT::generateAccessToken($user['id'], $user['email']);

        // Generate NEW refresh token (rotation)
        $newRefreshToken = JWT::generateRefreshToken();

        // Save new refresh token to DB
        $this->userModel->saveRefreshToken($user['id'], $newRefreshToken);

        // Set new refresh token cookie
        $refreshExpiry = (int)$this->config['refresh_token_expiry'];
        setcookie('refresh_token', $newRefreshToken, [
            'expires'  => time() + $refreshExpiry,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        Response::success('Token refreshed successfully', [
            'access_token' => $newAccessToken,
            'expires_in'   => (int)$this->config['jwt']['expiry'] // Fixed: Safe integer read ✅
        ]);
    }

    // ─────────────────────────────────────────
    // LOGOUT
    // POST /api/logout
    // ─────────────────────────────────────────
    public function logout($request)
    {
        $userId = $request['user']['user_id'];

        // Clear refresh token from DB
        $this->userModel->clearRefreshToken($userId);

        // Clear refresh token cookie
        setcookie('refresh_token', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        // Clear CSRF session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['csrf_token']);

        Response::success('Logged out successfully');
    }
}