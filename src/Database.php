<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'leasein_contactos';
        $username = getenv('DB_USERNAME') ?: 'leasein';
        $password = getenv('DB_PASSWORD') ?: 'leasein_secret';

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ];

        $sslCa = getenv('DB_SSL_CA') ?: '';
        if ($sslCa !== '') {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
            $sslVerify = strtolower((string) (getenv('DB_SSL_VERIFY') ?: 'true'));
            if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $sslVerify === 'true';
            }
        }

        $pdo = new PDO($dsn, $username, $password, $options);

        $autoMigrate = strtolower((string) (getenv('DB_AUTO_MIGRATE') ?: 'true'));
        if ($autoMigrate === 'true') {
            self::ensureSchema($pdo);
        }

        self::$connection = $pdo;

        return self::$connection;
    }

    private static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS contactos (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                email VARCHAR(180) NOT NULL,
                mensaje TEXT NOT NULL,
                fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }
}
