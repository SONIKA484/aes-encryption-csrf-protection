<?php

class Response
{
    /**
     * Send Success Response
     */
    public static function success($message, $data = null, $statusCode = 200)
    {
        http_response_code($statusCode);
        echo json_encode([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send Error Response
     */
    public static function error($message, $statusCode = 400, $data = null)
    {
        http_response_code($statusCode);
        echo json_encode([
            'status' => 'error',
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send Validation Error
     */
    public static function validationError($errors)
    {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }

    /**
     * Send Unauthorized Response
     */
    public static function unauthorized($message = 'Unauthorized')
    {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ]);
        exit;
    }

    /**
     * Send Not Found Response
     */
    public static function notFound($message = 'Resource not found')
    {
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => $message
        ]);
        exit;
    }
}