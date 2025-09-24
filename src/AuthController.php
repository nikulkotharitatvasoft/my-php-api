<?php
namespace App;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthController
{
    private Database $db;
    public function __construct(Database $db) { $this->db = $db; }

    public function register(): void
    {
        $in = json_decode(file_get_contents('php://input'), true);
        $name  = trim($in['name']  ?? '');
        $email = trim($in['email'] ?? '');
        $pass  = $in['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->send(400, ['error' => 'Invalid name or e-mail']);
            return;
        }
        if (strlen($pass) < 6) {
            $this->send(400, ['error' => 'Password must be ≥ 6 characters']);
            return;
        }

        $pdo = $this->db->pdo();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $this->send(400, ['error' => 'Email already exists']);
            return;
        }

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)')
            ->execute([$name, $email, $hash]);

        $this->send(201, ['message' => 'User created']);
    }

    public function login(): void
    {
        $in = json_decode(file_get_contents('php://input'), true);
        $email = trim($in['email'] ?? '');
        $pass  = $in['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
            $this->send(400, ['error' => 'Invalid e-mail or password']);
            return;
        }

        $stmt = $this->db->pdo()->prepare('SELECT id, name, password FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($pass, $user['password'])) {
            $this->send(401, ['error' => 'Invalid credentials']);
            return;
        }

        $payload = [
            'uid'   => $user['id'],
            'name'  => $user['name'],
            'email' => $email,
            'iat'   => time(),
            'exp'   => time() + 3600 * 24
        ];
        $token = JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');

        $this->send(200, [
            'token' => $token,
            'user'  => ['id' => $user['id'], 'name' => $user['name'], 'email' => $email]
        ]);
    }

    public function logout(): void
    {
        $this->send(200, ['message' => 'Logged out']);
    }

    private function send(int $code, array $data): void
    {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }
}