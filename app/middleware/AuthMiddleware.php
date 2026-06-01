<?php

class AuthMiddleware
{
    // Validate Access Token
    // Returns decoded user data
    public static function handle()
    {
        // Force load configuration so that the timezone ('Asia/Kolkata') 
        // is active before any token timing math runs.
        require_once dirname(__DIR__, 2) . '/config/config.php';

        // Fix: Apache strips Authorization header on some local server setups
        if (!isset($_SERVER['HTTP_AUTHORIZATION'])) {
            if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
                $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
            } elseif (function_exists('apache_request_headers')) {
                $headers = apache_request_headers();
                foreach ($headers as $key => $value) {
                    if (strtolower($key) === 'authorization') {
                        $_SERVER['HTTP_AUTHORIZATION'] = $value;
                        break;
                    }
                }
            }
        }

        // Get Authorization header
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        // Check header exists
        if (empty($authHeader)) {
            Response::unauthorized('Missing authorization header');
        }

        // Extract Bearer token string
        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            Response::unauthorized('Invalid format. Use: Bearer <token>');
        }

        // Clean any accidental spaces from the copied token
        $token = trim($matches[1]);

        // 💡 IF IT STILL FAILS: Uncomment the block below to print out the exact math to Postman
        // $parts = explode('.', $token);
        // if (count($parts) === 3) {
        //     $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        //     echo json_encode([
        //         'Current_Server_Time' => time(),
        //         'Token_Expiry_Time'   => $payload['exp'] ?? 'Not Found',
        //         'Seconds_Remaining'   => isset($payload['exp']) ? ($payload['exp'] - time()) : 'N/A',
        //         'Is_Expired_By_Math'  => isset($payload['exp']) ? ($payload['exp'] < time() ? 'YES' : 'NO') : 'N/A'
        //     ]);
        //     exit;
        // }

        // Validate access token signature and timestamp
        $decoded = JWT::validateToken($token);

        // Token invalid or expired
        if ($decoded === false) {
            // Return 401 so frontend knows to trigger interceptor or call /refresh
            Response::unauthorized('Access token expired. Please refresh token.');
        }

        // Return decoded user data payload to the router/controller
        return $decoded;
    }
}