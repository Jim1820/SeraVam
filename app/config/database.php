
<?php

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            try {
                // Chemin vers la base SQLite
                $dbPath = __DIR__ . '/writable/tp_validation.sqlite';

                // Vérifier l'existence du dossier writable
                if (!is_dir(dirname($dbPath))) {
                    mkdir(dirname($dbPath), 0775, true);
                }

                // Connexion SQLite
                $dsn = "sqlite:" . $dbPath;

                self::$pdo = new PDO(
                    $dsn,
                    null,
                    null,
                    [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES   => false,
                    ]
                );

            } catch (PDOException $e) {
                die("Erreur de connexion à la base de données : " . $e->getMessage());
            }
        }

        return self::$pdo;
    }
}
