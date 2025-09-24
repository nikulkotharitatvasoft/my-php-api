<?php
require __DIR__.'/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__.'/..');
$dotenv->load();

/* ----------  CORS  ---------- */

header('Access-Control-Allow-Origin: *');   // React domain
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, ngrok-skip-browser-warning');
header('Access-Control-Expose-Headers: Content-Length, X-JSON');
header('Vary: Origin');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* ----------  CORS Test Endpoint  ---------- */
if ($_SERVER['REQUEST_URI'] === '/cors-test') {
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'CORS is working!',
        'origin' => $_SERVER['HTTP_ORIGIN'] ?? 'No Origin',
        'method' => $_SERVER['REQUEST_METHOD'],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

/* ----------  route ---------- */
$router = new App\Router();
$router->handle();