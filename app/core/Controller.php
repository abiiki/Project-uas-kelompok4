<?php
declare(strict_types=1);

abstract class Controller
{
    protected function view(string $name, array $data = [], bool $layout = true): void
    {
        $viewFile = ROOT_PATH . '/app/views/' . $name . '.php';
        if (!is_file($viewFile)) {
            throw new RuntimeException('View tidak ditemukan: ' . $name);
        }

        extract($data, EXTR_SKIP);
        if ($layout) {
            require ROOT_PATH . '/app/views/layouts/header.php';
        }
        require $viewFile;
        if ($layout) {
            require ROOT_PATH . '/app/views/layouts/footer.php';
        }
    }

    protected function model(string $name): Model
    {
        if (!class_exists($name)) {
            throw new RuntimeException('Model tidak ditemukan: ' . $name);
        }

        return new $name();
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }

    protected function requireLogin(): void
    {
        if (empty($_SESSION['user']['id'])) {
            $this->redirect('auth/login');
        }
    }

    protected function requireAdmin(): void
    {
        $this->requireLogin();
        if (($_SESSION['user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            exit('Akses ditolak.');
        }
    }
}
