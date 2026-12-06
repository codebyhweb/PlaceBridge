<?php

// Serve static assets when running under the PHP built-in server.
// Apache/Nginx handle these directly via .htaccess, but `php -S` routes
// every request through this file, so binaries must be streamed here.
if (PHP_SAPI === 'cli-server') {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    $file = __DIR__ . $uri;
    $real = realpath($file);
    $base = realpath(__DIR__);

    if ($real && $base && str_starts_with($real, $base . DIRECTORY_SEPARATOR)
        && is_file($real) && $uri !== '/index.php') {
        $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
        $types = [
            'css' => 'text/css', 'js' => 'application/javascript',
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif', 'svg' => 'image/svg+xml', 'webp' => 'image/webp',
            'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2',
            'json' => 'application/json', 'pdf' => 'application/pdf',
        ];
        header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($real));
        readfile($real);
        return true;
    }
}

// Check for Composer autoloader
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

require_once __DIR__ . '/core/utils.php';
require_once __DIR__ . '/core/Pager.php';

// Simple autoloader if composer is not used
spl_autoload_register(function ($class) {
    if (class_exists($class, false)) {
        return;
    }

    $root = __DIR__;
    $file = $root . '/' . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

// Show a readable page instead of a blank 500 if anything below dies.
// (display_errors is off on the production host, which otherwise renders nothing.)
if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', __DIR__);
}
require_once __DIR__ . '/core/fatal-handler.php';

// Initialize DotEnv
$dotenv = new \core\DotEnv(__DIR__ . '/.env');
$dotenv->load();

// Log the file:line for every request that fails on the way in. Storage may be
// read-only in some hosts, which is exactly when this matters most.
if (acu_fatal_is_debug()) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

$config = require_once __DIR__ . '/config.php';
$app = new \core\Application(__DIR__, $config);

// Define Routes
/** @var \core\Router $router */
$router = $app->router;
require_once __DIR__ . '/routes/web.php';

$app->run();
