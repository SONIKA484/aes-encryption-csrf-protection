<?php

// Set the default timezone to Indian Standard Time (IST)
date_default_timezone_set('Asia/Kolkata');

// Load .env file
$envFile = dirname(__DIR__) . '/.env';

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') === false || strpos($line, '#') === 0) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// All config in one place
return [
    'db' => [
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'name' => $_ENV['DB_NAME'] ?? '',
        'user' => $_ENV['DB_USER'] ?? 'root',
        'pass' => $_ENV['DB_PASS'] ?? ''
    ],
    'jwt' => [
        'secret' => $_ENV['JWT_SECRET'] ?? '',
        'expiry' => isset($_ENV['JWT_EXPIRY']) ? intval($_ENV['JWT_EXPIRY']) : 900 // Cast to integer for safety
    ],
    'refresh_token_expiry' => isset($_ENV['REFRESH_TOKEN_EXPIRY']) ? intval($_ENV['REFRESH_TOKEN_EXPIRY']) : 172800,

    // AES encryption key
    'encryption_key' => $_ENV['ENCRYPTION_KEY'] ?? ''
];

?>