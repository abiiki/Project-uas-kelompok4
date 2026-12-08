<?php
declare(strict_types=1);

final class App
{
    private const ROUTES = [
        'GET /' => ['HomeController', 'index'],
        'GET /auth/login' => ['AuthController', 'login'],
        'POST /auth/login' => ['AuthController', 'authenticate'],
        'POST /auth/logout' => ['AuthController', 'logout'],
        'GET /auth/forgot' => ['AuthController', 'forgot'],
        'GET /auth/security-question' => ['AuthController', 'securityQuestion'],
        'POST /auth/reset-password' => ['AuthController', 'resetPassword'],
        'GET /pos' => ['PosController', 'index'],
        'GET /pos/search' => ['PosController', 'search'],
        'POST /pos/checkout' => ['PosController', 'checkout'],
        'GET /transactions/(?P<id>[0-9]+)/receipt' => ['PosController', 'receipt'],
        'GET /reports' => ['ReportsController', 'index'],
    ];

    public function dispatch(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $path = $this->requestPath();

        foreach (self::ROUTES as $route => $handler) {
            [$routeMethod, $pattern] = explode(' ', $route, 2);
            if ($routeMethod !== $method) {
                continue;
            }

            if (preg_match('#^' . $pattern . '$#D', $path, $matches) !== 1) {
                continue;
            }

            [$controllerName, $action] = $handler;
            $controller = new $controllerName();
            $arguments = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $arguments[] = (int) $value;
                }
            }
            $controller->{$action}(...$arguments);
            return;
        }

        http_response_code(404);
        require ROOT_PATH . '/app/views/errors/404.php';
    }

    private function requestPath(): string
    {
        $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($uriPath) ? $uriPath : '/';
        $basePath = BASE_URL;
        if ($basePath !== '' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }
        $path = '/' . trim(rawurldecode($path), '/');

        return $path === '//' ? '/' : $path;
    }
}
