<?php
declare(strict_types=1);

final class User extends Model
{
    public function findByUsername(string $username): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, username, password, role FROM users WHERE username = :username LIMIT 1'
        );
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function authenticate(string $username, string $password): ?array
    {
        $user = $this->findByUsername($username);
        if ($user === null || !password_verify($password, $user['password'])) {
            return null;
        }

        unset($user['password']);
        return $user;
    }

    public function securityQuestion(string $username): ?string
    {
        $statement = $this->db->prepare(
            'SELECT security_question FROM users WHERE username = :username LIMIT 1'
        );
        $statement->execute(['username' => $username]);
        $question = $statement->fetchColumn();

        return is_string($question) ? $question : null;
    }

    public function resetPassword(string $username, string $answer, string $newPassword): bool
    {
        $statement = $this->db->prepare(
            'SELECT id, security_answer FROM users WHERE username = :username LIMIT 1'
        );
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
        if (!$user || !password_verify(normalize_security_answer($answer), $user['security_answer'])) {
            return false;
        }

        $update = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        return $update->execute([
            'password' => password_hash($newPassword, PASSWORD_BCRYPT),
            'id' => (int) $user['id'],
        ]);
    }
}
