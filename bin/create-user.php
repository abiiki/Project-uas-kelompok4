<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/config.php';
require_once ROOT_PATH . '/app/core/Database.php';

$read = static function (string $label): string {
    fwrite(STDOUT, $label);
    $value = fgets(STDIN);
    return trim($value === false ? '' : $value);
};

$name = $read('Nama lengkap: ');
$username = $read('Username: ');
$role = $read('Role (admin/cashier): ');
$question = $read('Pertanyaan keamanan: ');
$answer = $read('Jawaban keamanan: ');
$password = $read('Password (minimal 8 karakter): ');
$confirmation = $read('Ulangi password: ');

if ($name === '' || $username === '' || $question === '' || $answer === ''
    || strlen($name) > 120 || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/D', $username)
    || strlen($question) > 255 || strlen($answer) > 72
    || !in_array($role, ['admin', 'cashier'], true)
    || strlen($password) < 8 || strlen($password) > 72
    || !hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Input tidak valid. Password harus 8–72 karakter; jawaban keamanan maksimal 72 byte.\n");
    exit(1);
}

$normalize = static function (string $value): string {
    $value = trim($value);
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
};

$statement = Database::connection()->prepare(
    'INSERT INTO users (name, username, password, role, security_question, security_answer)
     VALUES (:name, :username, :password, :role, :security_question, :security_answer)'
);
$statement->execute([
    'name' => $name,
    'username' => $username,
    'password' => password_hash($password, PASSWORD_BCRYPT),
    'role' => $role,
    'security_question' => $question,
    'security_answer' => password_hash($normalize($answer), PASSWORD_BCRYPT),
]);

fwrite(STDOUT, "User {$username} berhasil dibuat sebagai {$role}.\n");
