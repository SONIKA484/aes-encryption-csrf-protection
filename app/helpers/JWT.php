<?php

class JWT
{
    private static $secret;
    private static $expiry;

    // Load config values
    public static function init()
    {
        $config       = require dirname(__DIR__, 2) . '/config/config.php';
        self::$secret    = $config['jwt']['secret'];
        
        // Force conversion to a clean integer
        self::$expiry    = isset($config['jwt']['expiry']) ? (int)$config['jwt']['expiry'] : 900;
    }

    // Generate Access Token (short life)
    // Generate Access Token (short life)
    public static function generateAccessToken($userId, $email)
    {
        self::init();

        // Part 1 - Header
        $header = self::base64UrlEncode(json_encode([
            'alg' => 'HS256',
            'typ' => 'JWT'
        ]));

        // Clear any configuration string type bugs completely
        $expiry_seconds = (self::$expiry > 0) ? self::$expiry : 900;

        // FORCE PHP to use a brand new fresh local time variable right now
        $currentTime = time(); 
        $expirationTime = $currentTime + $expiry_seconds;

        // Part 2 - Payload
        $payload = self::base64UrlEncode(json_encode([
            'user_id' => $userId,
            'email'   => $email,
            'iat'     => $currentTime,
            'exp'     => $expirationTime  // Force absolute clean future addition
        ]));

        // Part 3 - Signature
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", self::$secret, true)
        );

        return "$header.$payload.$signature";
    }

    // Validate Access Token
    public static function validateToken($token)
    {
        self::init();

        // Split into 3 parts
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }

        [$header, $payload, $signatureProvided] = $parts;

        // Recreate signature
        $signatureCalculated = self::base64UrlEncode(
            hash_hmac('sha256', "$header.$payload", self::$secret, true)
        );

        // Compare signatures securely
        if (!hash_equals($signatureCalculated, $signatureProvided)) {
            return false;
        }

        // Decode payload
        $decoded = json_decode(self::base64UrlDecode($payload), true);

        // Safety check if decoding failed or exp isn't set
        if (!$decoded || !isset($decoded['exp'])) {
            return false;
        }

        // Check expiry explicitly against the current server timestamp
        if ((int)$decoded['exp'] < time()) {
            return false;
        }

        return $decoded;
    }

    // Generate Refresh Token (random string - long life 2 days)
    public static function generateRefreshToken()
    {
        return bin2hex(random_bytes(40));
    }

    // Base64 URL Encode
    private static function base64UrlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    // Base64 URL Decode
    private static function base64UrlDecode($data)
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}