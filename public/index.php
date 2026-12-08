<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/config.php';
require_once ROOT_PATH . '/app/core/helpers.php';

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $publicRoot = realpath(ROOT_PATH . '/public');
    $requestedFile = $documentRoot !== false && is_string($requestPath)
        ? realpath($documentRoot . DIRECTORY_SEPARATOR . ltrim($requestPath, '/\\'))
        : false;
    if ($requestedFile !== false && is_file($requestedFile)
        && $publicRoot !== false
        && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

date_default_timezone_set('Asia/Jakarta');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => BASE_URL === '' ? '/' : BASE_URL . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

spl_autoload_register(static function (string $class): void {
    foreach (['core', 'models', 'controllers'] as $directory) {
        $file = ROOT_PATH . '/app/' . $directory . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[POS] %s in %s:%d',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));
    http_response_code(500);
    if (str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), url('pos/'))) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => APP_DEBUG ? $exception->getMessage() : 'Terjadi kesalahan server. Silakan coba lagi.']);
        return;
    }
    echo APP_DEBUG
        ? '<pre>' . e($exception->__toString()) . '</pre>'
        : 'Terjadi kesalahan server. Silakan coba lagi.';
});

(new App())->dispatch();
