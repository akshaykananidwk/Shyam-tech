<?php
/**
 * Application bootstrap. Wires together config, database, session, routing and
 * error handling. Called from public/index.php.
 */

declare(strict_types=1);

namespace App\Core;

final class App
{
    private string $basePath;
    private array $config;
    private Router $router;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function boot(): void
    {
        // 1. Environment + config.
        Env::load($this->basePath . '/.env');
        $configFile = $this->basePath . '/config/config.php';
        if (!is_file($configFile)) {
            // Not installed yet -> send visitor to the installer.
            if (!str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/install')) {
                header('Location: ' . $this->guessBaseUrl() . '/install/');
                exit;
            }
            $this->config = [];
        } else {
            $this->config = require $configFile;
        }
        $GLOBALS['__config'] = $this->config;

        // 2. Error handling.
        $this->configureErrors();

        // 3. Views.
        View::setBasePath($this->basePath . '/app/Views');

        // 4. Database.
        if (!empty($this->config['db'])) {
            Database::init($this->config['db']);
        }

        // 5. Session.
        Session::start();

        // 6. Maintenance mode (bypassed for admins and the update process).
        $this->checkMaintenance();

        // 7. Router.
        $this->router = new Router();
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function run(): void
    {
        $request = new Request();

        // Global CSRF verification for unsafe methods.
        Csrf::check($request);

        // Make flash + auth available to all views.
        View::share('flash', Session::pullFlash());
        View::share('request', $request);

        try {
            $output = $this->router->dispatch($request);
            if ($output === null) {
                Response::abort(404, 'Page not found.');
            }
            echo $output;
        } catch (\Throwable $e) {
            $this->handleException($e);
        }
    }

    private function checkMaintenance(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        if (str_starts_with($uri, '/admin') || str_starts_with($uri, '/install')) {
            return;
        }
        // Maintenance flag file is written by the update process.
        $flag = $this->basePath . '/storage/maintenance.flag';
        if (is_file($flag)) {
            http_response_code(503);
            header('Retry-After: 120');
            $view = $this->basePath . '/app/Views/errors/maintenance.php';
            if (is_file($view)) {
                include $view;
            } else {
                echo '<h1>We will be back shortly</h1><p>The site is being updated.</p>';
            }
            exit;
        }
    }

    private function configureErrors(): void
    {
        $debug = (string) Env::get('APP_DEBUG', '0') === '1';
        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $this->basePath . '/storage/logs/php-error.log');
    }

    private function handleException(\Throwable $e): void
    {
        logger($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine(), 'error');
        $debug = (string) Env::get('APP_DEBUG', '0') === '1';
        http_response_code(500);
        if ($debug) {
            echo '<h1>Application Error</h1>';
            echo '<pre>' . Security::e($e->getMessage()) . "\n" . Security::e($e->getTraceAsString()) . '</pre>';
        } else {
            $view = $this->basePath . '/app/Views/errors/500.php';
            if (is_file($view)) {
                include $view;
            } else {
                echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
            }
        }
    }

    private function guessBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }
}
