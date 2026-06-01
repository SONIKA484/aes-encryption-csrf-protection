<?php

class AES
{
    private static $key;
    private static $cipher = 'AES-256-CBC';

    // Load key from config
    public static function init()
    {
        $config      = require dirname(__DIR__, 2) . '/config/config.php';
        self::$key   = $config['encryption_key'];
    }

    // Encrypt data
    // Plain text → Cipher text
    public static function encrypt($data)
    {
        self::init();

        // Step 1: Generate random IV (16 bytes)
        $iv = random_bytes(openssl_cipher_iv_length(self::$cipher));

        // Step 2: Encrypt data using AES-256-CBC
        $encrypted = openssl_encrypt(
            $data,          // plain text
            self::$cipher,  // algorithm
            self::$key,     // secret key
            0,              // options
            $iv             // random IV
        );

        // Step 3: Combine IV + Cipher text
        // IV needed for decryption later!
        $combined = $iv . $encrypted;

        // Step 4: Base64 encode for safe storage
        // Binary data not safe in JSON or DB
        return base64_encode($combined);
    }

    // Decrypt data
    // Cipher text → Plain text
    public static function decrypt($encryptedData)
    {
        self::init();

        // Step 1: Base64 decode
        $combined = base64_decode($encryptedData);

        // Step 2: Extract IV (first 16 bytes)
        $ivLength  = openssl_cipher_iv_length(self::$cipher);
        $iv        = substr($combined, 0, $ivLength);

        // Step 3: Extract cipher text (remaining bytes)
        $encrypted = substr($combined, $ivLength);

        // Step 4: Decrypt using same key and IV
        return openssl_decrypt(
            $encrypted,     // cipher text
            self::$cipher,  // algorithm
            self::$key,     // same secret key
            0,              // options
            $iv             // same IV
        );
    }
}