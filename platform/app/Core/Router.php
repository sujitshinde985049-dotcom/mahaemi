<?php
namespace App\Core;

/**
 * URL Router — maps URL patterns to Controller@method
 */
class Router
{
    private array $routes = [];

    public function get(string $pattern, string $controller, string $method): void
    {
        $this->addRoute('GET', $pattern, $controller, $method);
    }

    public function post(string $pattern, string $controller, string $method): void
    {
        $this->addRoute('POST', $pattern, $controller, $method);
    }

    private function addRoute(string $httpMethod, string $pattern, string $controller, string $method): void
    {
        $this->routes[] = [
            'http_method' => $httpMethod,
            'pattern'     => $pattern,
            'controller'  => $controller,
            'method'      => $method,
        ];
    }

    /**
     * Dispatch the current request to the correct controller
     */
    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $url = $this->getUrl();

        foreach ($this->routes as $route) {
            if ($route['http_method'] !== $requestMethod) continue;

            $params = $this->matchRoute($route['pattern'], $url);
            if ($params !== false) {
                $this->callController($route['controller'], $route['method'], $params);
                return;
            }
        }

        // No matching route
        http_response_code(404);
        if (Session::get('admin_id')) {
            $controller = new Controller();
            $controller->view('errors/404');
        } else {
            header('Location: ' . $this->url('login'));
            exit;
        }
    }

    /**
     * Extract clean URL from request
     */
    private function getUrl(): string
    {
        $url = $_GET['url'] ?? '';
        $url = rtrim($url, '/');
        $url = filter_var($url, FILTER_SANITIZE_URL);
        return $url;
    }

    /**
     * Match a route pattern against a URL, extracting {params}
     * Returns array of params on match, false on no match.
     */
    private function matchRoute(string $pattern, string $url): array|false
    {
        // Convert {id} placeholders to regex named groups
        $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[a-zA-Z0-9_-]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $url, $matches)) {
            // Extract only named parameters
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }
            return $params;
        }

        return false;
    }

    /**
     * Instantiate controller and call the method
     */
    private function callController(string $controllerName, string $method, array $params): void
    {
        $className = "App\\Controllers\\{$controllerName}";

        if (!class_exists($className)) {
            http_response_code(500);
            die("Controller not found: {$controllerName}");
        }

        $controller = new $className();

        if (!method_exists($controller, $method)) {
            http_response_code(500);
            die("Method not found: {$controllerName}@{$method}");
        }

        // Pass parameters to the method
        call_user_func_array([$controller, $method], $params);
    }

    /**
     * Generate URL for a given path
     */
    public static function url(string $path = ''): string
    {
        $base = rtrim(App::env('APP_URL', ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}
