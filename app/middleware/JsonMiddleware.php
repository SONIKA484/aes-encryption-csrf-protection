<?php

class JsonMiddleware
{
    // Handle JSON request
    // Returns $request array with body
    public static function handle()
    {
        // Set response as JSON
        header('Content-Type: application/json');

        $method = $_SERVER['REQUEST_METHOD'];

        // Initialize request array
        $request = [
            'body' => [],
            'user' => null
        ];

        // For POST, PUT, PATCH → parse JSON body
        if (in_array($method, ['POST', 'PUT', 'PATCH'])) {

            // Check Content-Type header
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (strpos($contentType, 'application/json') === false) {
                Response::error('Content-Type must be application/json', 415);
            }

            // Read raw JSON body
            $input = file_get_contents('php://input');

            // Only parse if body EXISTS
            // Don't error if empty! ✅
            // logout and refresh don't need body
            if (!empty($input)) {

                // Decode JSON
                $decoded = json_decode($input, true);
                if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
                    Response::error('Invalid JSON: ' . json_last_error_msg(), 400);
                }

                // Store in request body
                $request['body'] = $decoded;
            }
            // If body empty → $request['body'] = [] ✅
        }

        return $request;
    }
}