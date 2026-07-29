<?php
namespace App\Core;

/**
 * Base Controller
 * All controllers extend this for view rendering, redirect, and JSON responses.
 */
class Controller
{
    /**
     * Render a view file with data
     */
    protected function view(string $viewName, array $data = [], string $layout = 'app'): void
    {
        // Make data available as variables in the view
        extract($data);

        // Also provide global helpers
        $auth = Auth::user();
        $flashSuccess = Session::flash('success');
        $flashError = Session::flash('error');
        $flashInfo = Session::flash('info');
        $csrfToken = CSRF::token();
        $currentUrl = $_GET['url'] ?? '';

        // Build the content from the view file
        $viewPath = APP_PATH . '/Views/' . str_replace('.', '/', $viewName) . '.php';
        if (!file_exists($viewPath)) {
            http_response_code(500);
            die("View not found: {$viewName}");
        }

        // Capture the view output
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // Wrap in layout
        $layoutPath = APP_PATH . '/Views/layouts/' . $layout . '.php';
        if (file_exists($layoutPath)) {
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    /**
     * Render a view without layout (for login pages, etc.)
     */
    protected function viewOnly(string $viewName, array $data = []): void
    {
        extract($data);
        $flashSuccess = Session::flash('success');
        $flashError = Session::flash('error');
        $flashInfo = Session::flash('info');
        $csrfToken = CSRF::token();

        $viewPath = APP_PATH . '/Views/' . str_replace('.', '/', $viewName) . '.php';
        if (!file_exists($viewPath)) {
            http_response_code(500);
            die("View not found: {$viewName}");
        }
        require $viewPath;
    }

    /**
     * Redirect to a URL
     */
    protected function redirect(string $path, array $flash = []): void
    {
        foreach ($flash as $key => $value) {
            Session::set("_flash_{$key}", $value);
        }
        header('Location: ' . Router::url($path));
        exit;
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Require authentication — redirect to login if not authenticated
     */
    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            $this->redirect('login', ['error' => 'Please log in to continue.']);
        }
    }

    /**
     * Require super admin role
     */
    protected function requireSuperAdmin(): void
    {
        $this->requireAuth();
        if (!Auth::isSuperAdmin()) {
            http_response_code(403);
            Session::set('_flash_error', 'Access denied. Super Admin privileges required.');
            $this->redirect('dashboard');
        }
    }

    /**
     * Get current society_id (scoped for society admins)
     */
    protected function getSocietyId(): ?int
    {
        $user = Auth::user();
        if (!$user) return null;
        return $user['society_id'] ?? null;
    }

    /**
     * Get sanitized POST input
     */
    protected function input(string $key, $default = null)
    {
        return Request::input($key, $default);
    }

    /**
     * Get sanitized GET parameter
     */
    protected function query(string $key, $default = null)
    {
        return Request::query($key, $default);
    }

    /**
     * Validate CSRF token on POST requests
     */
    protected function validateCSRF(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_csrf_token'] ?? '';
            if (!CSRF::validate($token)) {
                Session::set('_flash_error', 'Security validation failed. Please try again.');
                $referer = $_SERVER['HTTP_REFERER'] ?? Router::url('dashboard');
                header('Location: ' . $referer);
                exit;
            }
        }
    }
}
