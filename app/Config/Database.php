<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            // TODO: mover a .env en el futuro
            $host = 'localhost';
            $dbname = 'presupuestos_of';
            $username = 'root';
            $password = '';

            $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

            try {
                $pdo = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);

                self::$connection = $pdo;
            } catch (PDOException $e) {
                error_log('DB Error: ' . $e->getMessage());
                http_response_code(500);
                exit('Error interno de base de datos');
            }
        }

        return self::$connection;
    }
}
