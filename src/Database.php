<?php
namespace App;
use PDO;

class Database
{
    private PDO $pdo;
    public function __construct()
    {
        $this->pdo = new PDO(
            'mysql:host='.$_ENV['DB_HOST'].';dbname='.$_ENV['DB_NAME'].';charset=utf8mb4',
            $_ENV['DB_USER'],
            $_ENV['DB_PASS'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    public function pdo(): PDO { return $this->pdo; }
}