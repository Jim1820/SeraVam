
<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $dbPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database'
                . DIRECTORY_SEPARATOR . 'app.sqlite';

            if (!is_file($dbPath)) {
                throw new RuntimeException('SQLite database file not found: ' . $dbPath);
            }

            self::$pdo = new PDO('sqlite:' . $dbPath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        }

        return self::$pdo;
    }
}
