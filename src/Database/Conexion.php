<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

/** Fabrica de conexiones PDO. Unica fuente de acceso a la base de datos. */
final class Conexion
{
    private static ?PDO $instance = null;

    /** @param array{db:array<string,mixed>,timezone:string} $config */
    public static function crear(array $config): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $db = $config['db'];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['database'],
            $db['charset'],
        );

        try {
            $pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Alinear MySQL con la zona horaria de la aplicacion (America/Lima = -05:00).
            $pdo->exec("SET time_zone = '-05:00'");
        } catch (PDOException) {
            // Nunca exponer mensajes SQL al cliente.
            throw new RuntimeException('No fue posible conectar con la base de datos.', 500);
        }

        date_default_timezone_set($config['timezone']);
        self::$instance = $pdo;

        return $pdo;
    }
}
