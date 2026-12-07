<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            // Identifiants : variables d'environnement, avec valeurs par défaut pour le développement local
            $host = getenv('DB_HOST') ?: '127.0.0.1';
            $port = getenv('DB_PORT') ?: '5432';
            $name = getenv('DB_NAME') ?: 'tp_validation';
            $user = getenv('DB_USER') ?: 'postgres';
            $pass = getenv('DB_PASS') ?: '';

            try {
                self::$pdo = new PDO(
                    "pgsql:host=$host;port=$port;dbname=$name",
                    $user,
                    $pass,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );
                // Même fuseau que PHP (voir bootstrap.php) : les expirations de jetons restent cohérentes
                self::$pdo->exec("SET TIME ZONE 'UTC'");
                self::$pdo->exec("SET client_encoding TO 'UTF8'");
            } catch (PDOException $e) {
                error_log('Connexion DB impossible : ' . $e->getMessage());
                http_response_code(500);
                die('Erreur de connexion à la base de données.');
            }
        }

        return self::$pdo;
    }
}

