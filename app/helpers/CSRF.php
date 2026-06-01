<?php

class CSRF
{
    // Generate CSRF token
    // Called during login
    public static function generateToken()
    {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Generate random token
        $token = bin2hex(random_bytes(32));

        // Store in session
        $_SESSION['csrf_token'] = $token;

        return $token;
    }

    // Verify CSRF token
    // Called on every protected request
    public static function verifyToken()
    {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Get token from request header
        // Frontend sends it as X-CSRF-Token
        $headers   = getallheaders();
        $csrfToken = $headers['X-CSRF-Token'] ?? '';

        // Check if token exists in header
        if (empty($csrfToken)) {
            Response::error('CSRF token missing', 403);
        }

        // Check if session token exists
        if (empty($_SESSION['csrf_token'])) {
            Response::error('CSRF session expired', 403);
        }

        // Compare tokens using hash_equals
        // hash_equals prevents timing attacks ✅
        if (!hash_equals($_SESSION['csrf_token'], $csrfToken)) {
            Response::error('Invalid CSRF token', 403);
        }

        // Token valid! ✅
        return true;
    }
}