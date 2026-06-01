<?php
class CsrfMiddleware
{
    // Verify CSRF token on every protected request
    // Returns true if valid

    public static function handle()
    {
        return CSRF::verifyToken();
    }
}
?>