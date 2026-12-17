<?php
$databasePath = __DIR__ . DIRECTORY_SEPARATOR . 'app.sqlite';
$schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'schema.sql';
$schema = file_get_contents($schemaPath);

if ($schema === false) {
    throw new RuntimeException('Unable to read database/schema.sql.');
}

$pdo = new PDO('sqlite:' . $databasePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('PRAGMA foreign_keys = ON');

$columnsByTable = [
    'users' => [
        'is_active' => 'INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1))',
    ],
    'voiture' => [
        'archived_at' => 'TEXT',
    ],
    'location' => [
        'statut' => "TEXT NOT NULL DEFAULT 'confirmee' CHECK (statut IN ('en_attente', 'confirmee', 'en_cours', 'terminee', 'annulee'))",
        'montant_remise' => 'REAL NOT NULL DEFAULT 0 CHECK (montant_remise >= 0)',
        'id_offre' => 'INTEGER REFERENCES offre(id)',
        'annulee_le' => 'TEXT',
        'motif_annulation' => 'TEXT',
    ],
    'vente' => [
        'statut' => "TEXT NOT NULL DEFAULT 'confirmee' CHECK (statut IN ('en_attente', 'confirmee', 'annulee'))",
        'montant_remise' => 'REAL NOT NULL DEFAULT 0 CHECK (montant_remise >= 0)',
        'id_offre' => 'INTEGER REFERENCES offre(id)',
        'annulee_le' => 'TEXT',
        'motif_annulation' => 'TEXT',
    ],
];

$pdo->beginTransaction();
try {
    foreach (preg_split('/;\s*/', $schema) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (Throwable $error) {
            throw new RuntimeException(
                'Schema statement failed: ' . substr($statement, 0, 180),
                0,
                $error
            );
        }
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS operation_status_history (
          id INTEGER PRIMARY KEY AUTOINCREMENT,
          operation_type TEXT NOT NULL CHECK (operation_type IN ('vente', 'location')),
          operation_id INTEGER NOT NULL,
          old_status TEXT,
          new_status TEXT NOT NULL,
          id_user INTEGER REFERENCES users(id),
          created_at TEXT NOT NULL DEFAULT (datetime('now'))
        )"
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_status_history_operation
         ON operation_status_history (operation_type, operation_id, created_at)'
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_preferences (
          id_user INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
          language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
          notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
          updated_at TEXT NOT NULL DEFAULT (datetime('now'))
        )"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS idempotency_keys (
          request_id TEXT PRIMARY KEY,
          id_user INTEGER NOT NULL REFERENCES users(id),
          route TEXT NOT NULL,
          created_at TEXT NOT NULL DEFAULT (datetime('now'))
        )"
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS idx_idempotency_user
         ON idempotency_keys (id_user, created_at)'
    );

    foreach ($columnsByTable as $table => $columns) {
        $existing = [];
        foreach ($pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(PDO::FETCH_ASSOC) as $column) {
            $existing[$column['name']] = true;
        }

        foreach ($columns as $name => $definition) {
            if (!isset($existing[$name])) {
                $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$name} {$definition}");
            }
        }
    }

    $pdo->exec("INSERT OR IGNORE INTO status (libelle) VALUES
        ('disponible'), ('reserve'), ('loue'), ('vendu'), ('maintenance'), ('indisponible')");
    $pdo->exec(
        "INSERT INTO tarif (id_type_service, libelle, prix, date_debut)
         SELECT id_type_service, 'Tarif journalier standard', 100000, '2020-01-01'
         FROM type_service
         WHERE libelle = 'location'
           AND NOT EXISTS (
             SELECT 1 FROM tarif t
             WHERE t.id_type_service = type_service.id_type_service
               AND t.libelle = 'Tarif journalier standard'
               AND t.date_debut = '2020-01-01'
           )"
    );
    $pdo->commit();
    echo "Database migration completed.\n";
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $error;
}
