<?php

class Router
{
    // Store all routes
    private $routes = [];

    // Register a route
    public function add($method, $path, $callback)
    {
        $this->routes[] = [
            'method'   => strtoupper($method),
            'path'     => $path,
            'callback' => $callback
        ];
    }

    // Match and dispatch request
    public function dispatch($requestMethod, $requestUrl)
    {
        foreach ($this->routes as $route) {

            // Convert {id} to number pattern
            $pattern = preg_replace('/\{id\}/', '([0-9]+)', $route['path']);
            $pattern = "#^" . $pattern . "$#";

            // Check method and URL match
            if (
                $route['method'] === strtoupper($requestMethod) &&
                preg_match($pattern, $requestUrl, $matches)
            ) {
                // Remove full match, keep only ID
                array_shift($matches);

                // Call the route callback
                call_user_func_array($route['callback'], $matches);
                return;
            }
        }

        // No route matched → 404
        http_response_code(404);
        echo json_encode([
            'status'  => 'error',
            'message' => 'Route not found'
        ]);
    }
}