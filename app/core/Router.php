<?php
namespace App\Core;

class Router {
    private $routes = [];

    public function get($pattern, $callback) { 
        $this->add('GET', $pattern, $callback); 
    }

    public function post($pattern, $callback) { 
        $this->add('POST', $pattern, $callback); 
    }

    private function add($method, $pattern, $callback) {
        // Chuyển {param} thành regex để match
        $pattern = preg_replace('#\{([^/]+)\}#', '([^/]+)', $pattern);
        $this->routes[] = [$method, '#^' . $pattern . '$#', $callback];
    }

    public function dispatch($method, $uri) {
        $uri = parse_url($uri, PHP_URL_PATH);

        // Xử lý base path (/public)
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        if ($base && strpos($uri, $base) === 0) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . ltrim($uri, '/');

        foreach ($this->routes as [$m, $regex, $cb]) {
            if ($m === $method && preg_match($regex, $uri, $matches)) {
                array_shift($matches);
                return call_user_func_array($cb, $matches);
            }
        }

        http_response_code(404);
        echo '404 Not Found';
    }
}
