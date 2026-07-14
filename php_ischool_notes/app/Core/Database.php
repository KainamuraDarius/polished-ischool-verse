<?php

declare(strict_types=1);

namespace ISchoolNotes\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        if (! in_array('pgsql', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException(
                'The pdo_pgsql PHP extension is not installed. On Debian, run: sudo apt install php-pgsql'
            );
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;options=--client_encoding=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );

        try {
            self::$pdo = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('Could not connect to PostgreSQL: ' . $exception->getMessage(), 0, $exception);
        }

        return self::$pdo;
    }
}
