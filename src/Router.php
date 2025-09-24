<?php
namespace App;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Router
{
    private array $routes = [
        'GET' => [
            'api/events'        => [EventController::class, 'list'],
            'api/events/#'      => [EventController::class, 'show'],
            'api/bookings'      => [BookingController::class, 'list'],
        ],
        'POST' => [
            'register'           => [AuthController::class, 'register'],
            'login'              => [AuthController::class, 'login'],
            'api/logout'         => [AuthController::class, 'logout'],
            'api/events/#/book'  => [BookingController::class, 'create'],
            'api/bookings/#/cancel'=> [BookingController::class, 'cancel'],
        ],
    ];

    public function handle(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path   = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

        /* ----------  AUTH middleware  ---------- */
        $openRoutes = ['register', 'login', 'api/events'];
        if (!in_array($path, $openRoutes, true) && !$this->authenticate()) {
            return;
        }

        /* ----------  routing  ---------- */
        foreach ($this->routes[$method] ?? [] as $pattern => $handler) {
            $regex = preg_replace('/#/', '(\d+)', $pattern);
            if (preg_match("#^$regex$#", $path, $matches)) {
                array_shift($matches);
                $controller = new $handler[0](new Database());
                call_user_func_array([$controller, $handler[1]], $matches);
                return;
            }
        }
        $this->send(404, ['error' => 'Endpoint not found']);
    }

    /* ----  JWT verify ---- */
    private function authenticate(): bool
    {
        $hdr = getallheaders()['Authorization'] ?? '';
        if (!preg_match('/Bearer\s+(.+)/', $hdr, $m)) {
            $this->send(401, ['error' => 'Missing or malformed Authorization header']);
            return false;
        }
        try {
            $decoded = JWT::decode($m[1], new Key($_ENV['JWT_SECRET'], 'HS256'));
            $_REQUEST['authUser'] = $decoded;
            return true;
        } catch (\Exception $e) {
            $this->send(401, ['error' => 'Invalid token']);
            return false;
        }
    }

    private function send(int $code, array $data): void
    {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }
}