<?php
declare(strict_types=1);

final class PosController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $this->view('pos/index', [
            'title' => 'Kasir',
            'user' => $_SESSION['user'],
        ]);
    }

    public function search(): never
    {
        $this->requireLogin();
        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query === '' || strlen($query) > 100) {
            $this->json(['products' => []]);
        }
        $query = preg_replace('/[\x00-\x1F\x7F]/', '', $query) ?? '';
        $this->json(['products' => $this->model('Product')->search($query)]);
    }

    public function checkout(): never
    {
        $this->requireLogin();
        $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!Csrf::valid(is_string($csrfToken) ? $csrfToken : null)) {
            $this->json(['message' => 'Sesi formulir kedaluwarsa. Muat ulang halaman.'], 419);
        }

        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload) || !is_array($payload['cart'] ?? null) || !is_string($payload['payment'] ?? null)) {
            $this->json(['message' => 'Data transaksi tidak valid.'], 422);
        }

        try {
            $transaction = $this->model('Transaction')->create(
                (int) $_SESSION['user']['id'],
                $payload['cart'],
                $payload['payment']
            );
        } catch (InvalidArgumentException|DomainException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }

        $this->json(['transaction' => $transaction], 201);
    }

    public function receipt(int $id): void
    {
        $this->requireLogin();
        $transaction = $this->model('Transaction')->receipt($id);
        if ($transaction === null
            || (($_SESSION['user']['role'] ?? '') !== 'admin'
                && (int) $transaction['user_id'] !== (int) $_SESSION['user']['id'])) {
            http_response_code(404);
            require ROOT_PATH . '/app/views/errors/404.php';
            return;
        }

        $this->view('pos/receipt', ['transaction' => $transaction], false);
    }
}
