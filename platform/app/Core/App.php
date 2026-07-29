<?php
namespace App\Core;

require_once __DIR__ . '/helpers.php';

/**
 * Application Bootstrap
 * Loads .env, connects DB, starts session, sets up autoloading.
 */
class App
{
    private static ?App $instance = null;
    private static ?\PDO $db = null;
    private Router $router;
    private array $config = [];

    public function __construct()
    {
        self::$instance = $this;
    }

    public static function getInstance(): self
    {
        return self::$instance;
    }

    /**
     * Boot the application
     */
    public function boot(): void
    {
        // 1. Register autoloader
        spl_autoload_register([$this, 'autoload']);

        // 2. Load environment variables
        $this->loadEnv();

        // 3. Set timezone
        date_default_timezone_set($this->env('APP_TIMEZONE', 'Asia/Kolkata'));

        // 4. Configure error handling
        if ($this->env('APP_DEBUG', 'false') === 'true') {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
            error_reporting(0);
        }

        // 5. Connect database
        $this->connectDatabase();

        // 6. Start session
        Session::start();

        // Apply tenant global scope isolation if logged in
        if (Session::has('society_id')) {
            $societyId = Session::get('society_id');
            if ($societyId !== null) {
                Model::setGlobalScope('society_id', (int)$societyId);
            }
        }

        // 7. Initialize router
        $this->router = new Router();
        $this->registerRoutes();
    }

    /**
     * PSR-4 style autoloader
     */
    private function autoload(string $class): void
    {
        // Convert namespace to file path: App\Core\Router -> app/Core/Router.php
        $prefix = 'App\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }

        $relativeClass = substr($class, strlen($prefix));
        $file = APP_PATH . '/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (file_exists($file)) {
            require_once $file;
        }
    }

    /**
     * Load .env file into $_ENV
     */
    private function loadEnv(): void
    {
        $envFile = BASE_PATH . '/.env';
        if (!file_exists($envFile)) {
            die('Error: .env file not found. Copy .env.example to .env');
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;

            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) continue;

            $key = trim($parts[0]);
            $value = trim($parts[1]);

            // Remove surrounding quotes
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }

    /**
     * Get environment variable
     */
    public static function env(string $key, string $default = ''): string
    {
        return $_ENV[$key] ?? getenv($key) ?: $default;
    }

    /**
     * Connect to MySQL via PDO
     */
    private function connectDatabase(): void
    {
        $host = self::env('DB_HOST', 'localhost');
        $port = self::env('DB_PORT', '3306');
        $db   = self::env('DB_DATABASE');
        $user = self::env('DB_USERNAME');
        $pass = self::env('DB_PASSWORD');
        $charset = self::env('DB_CHARSET', 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

        try {
            self::$db = new \PDO($dsn, $user, $pass, [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES  => false,
                \PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset}",
            ]);
        } catch (\PDOException $e) {
            if (self::env('APP_DEBUG') === 'true') {
                die('Database connection failed: ' . $e->getMessage());
            }
            die('Database connection failed. Please check your configuration.');
        }
    }

    /**
     * Get PDO instance
     */
    public static function db(): \PDO
    {
        return self::$db;
    }

    /**
     * Get the router
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Register all application routes
     */
    private function registerRoutes(): void
    {
        $r = $this->router;

        // --- Auth (public) ---
        $r->get('login', 'AuthController', 'showLogin');
        $r->post('login', 'AuthController', 'login');
        $r->post('logout', 'AuthController', 'logout');
        $r->get('forgot-password', 'AuthController', 'showForgotPassword');
        $r->post('forgot-password', 'AuthController', 'sendResetLink');

        // --- Dashboard ---
        $r->get('', 'DashboardController', 'index');
        $r->get('dashboard', 'DashboardController', 'index');

        // --- Societies (super admin) ---
        $r->get('societies', 'SocietyController', 'index');
        $r->get('societies/create', 'SocietyController', 'create');
        $r->post('societies', 'SocietyController', 'store');
        $r->get('societies/{id}', 'SocietyController', 'show');
        $r->get('societies/{id}/edit', 'SocietyController', 'edit');
        $r->post('societies/{id}', 'SocietyController', 'update');
        $r->post('societies/{id}/toggle-status', 'SocietyController', 'toggleStatus');

        // --- Borrowers ---
        $r->get('borrowers', 'BorrowerController', 'index');
        $r->get('borrowers/create', 'BorrowerController', 'create');
        $r->post('borrowers', 'BorrowerController', 'store');
        $r->get('borrowers/import', 'BorrowerController', 'showImport');
        $r->post('borrowers/import', 'BorrowerController', 'processImport');
        $r->get('borrowers/{id}', 'BorrowerController', 'show');
        $r->get('borrowers/{id}/edit', 'BorrowerController', 'edit');
        $r->post('borrowers/{id}', 'BorrowerController', 'update');

        // --- Loans ---
        $r->get('loans', 'LoanController', 'index');
        $r->get('loans/create', 'LoanController', 'create');
        $r->post('loans', 'LoanController', 'store');
        $r->get('loans/{id}', 'LoanController', 'show');
        $r->get('loans/{id}/edit', 'LoanController', 'edit');
        $r->post('loans/{id}', 'LoanController', 'update');
        $r->get('loans/{id}/emi-schedule', 'LoanController', 'emiSchedule');

        // --- Mandates ---
        $r->get('mandates', 'MandateController', 'index');
        $r->get('mandates/create', 'MandateController', 'create');
        $r->post('mandates', 'MandateController', 'store');
        $r->get('mandates/{id}', 'MandateController', 'show');
        $r->post('mandates/{id}/refresh-status', 'MandateController', 'refreshStatus');
        $r->post('mandates/{id}/cancel', 'MandateController', 'cancel');

        // --- Collections ---
        $r->get('collections', 'CollectionController', 'index');
        $r->get('collections/today', 'CollectionController', 'today');
        $r->get('collections/failed', 'CollectionController', 'failed');
        $r->post('collections/{id}/retry', 'CollectionController', 'retry');
        $r->post('collections/{id}/mark-paid', 'CollectionController', 'markPaidManually');
        $r->post('collections/{id}/refund', 'CollectionController', 'refund');

        // --- Reports ---
        $r->get('reports/daily', 'ReportController', 'daily');
        $r->get('reports/monthly', 'ReportController', 'monthly');
        $r->get('reports/borrower', 'ReportController', 'borrower');
        $r->get('reports/mandate', 'ReportController', 'mandate');
        $r->get('reports/overdue', 'ReportController', 'overdue');
        $r->get('reports/settlement', 'ReportController', 'settlement');
        $r->get('reports/export/{type}', 'ReportController', 'export');

        // --- Settings ---
        $r->get('settings', 'SettingsController', 'index');
        $r->post('settings', 'SettingsController', 'update');
        $r->get('settings/profile', 'SettingsController', 'profile');
        $r->post('settings/profile', 'SettingsController', 'updateProfile');

        // --- Webhooks (external, no auth) ---
        $r->post('webhook/phonepe', 'WebhookController', 'handlePhonePe');
        $r->get('webhook/phonepe/redirect', 'WebhookController', 'mandateRedirect');
        $r->get('webhook/phonepe/status', 'WebhookController', 'checkSetupStatus');

        // --- Logs (super admin) ---
        $r->get('logs/audit', 'AuditController', 'audit');
        $r->get('logs/webhook', 'AuditController', 'webhook');
        $r->get('logs/api', 'AuditController', 'api');
    }
}
