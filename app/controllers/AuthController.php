<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    public function login(): void
    {
        if (!empty($_SESSION['user']['id'])) {
            $this->redirect('pos');
        }

        $this->view('auth/login', ['title' => 'Masuk']);
    }

    public function authenticate(): void
    {
        if (!Csrf::valid($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            $this->view('auth/login', ['title' => 'Masuk', 'error' => 'Sesi formulir kedaluwarsa. Muat ulang halaman.']);
            return;
        }

        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $user = $this->model('User')->authenticate($username, $password);
        if ($user === null) {
            $this->view('auth/login', [
                'title' => 'Masuk',
                'error' => 'Username atau password tidak sesuai.',
                'username' => $username,
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        $this->redirect('pos');
    }

    public function logout(): never
    {
        if (!Csrf::valid($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Muat ulang halaman.');
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $parameters['path'], $parameters['domain'], $parameters['secure'], $parameters['httponly']);
        }
        session_destroy();
        $this->redirect('auth/login');
    }

    public function forgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Lupa Password']);
    }

    public function securityQuestion(): never
    {
        $usernameInput = $_GET['username'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $question = $username === '' ? null : $this->model('User')->securityQuestion($username);
        if ($question === null) {
            $this->json(['message' => 'Akun tidak ditemukan atau belum memiliki pertanyaan keamanan.'], 404);
        }

        $this->json(['question' => $question]);
    }

    public function resetPassword(): void
    {
        if (!Csrf::valid($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            $this->view('auth/forgot', ['title' => 'Lupa Password', 'error' => 'Sesi formulir kedaluwarsa. Muat ulang halaman.']);
            return;
        }

        $usernameInput = $_POST['username'] ?? '';
        $answerInput = $_POST['security_answer'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $answer = is_string($answerInput) ? trim($answerInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        if ($username === '' || strlen($username) > 60 || $answer === '' || strlen($answer) > 72
            || strlen($password) < 8 || strlen($password) > 72) {
            $this->view('auth/forgot', [
                'title' => 'Lupa Password',
                'error' => 'Lengkapi semua kolom. Password baru harus 8 sampai 72 byte.',
                'username' => $username,
            ]);
            return;
        }

        if (!$this->model('User')->resetPassword($username, $answer, $password)) {
            $this->view('auth/forgot', [
                'title' => 'Lupa Password',
                'error' => 'Jawaban keamanan tidak sesuai.',
                'username' => $username,
            ]);
            return;
        }

        $this->view('auth/login', ['title' => 'Masuk', 'notice' => 'Password berhasil diubah. Silakan masuk.']);
    }
}
