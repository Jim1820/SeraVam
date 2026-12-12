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
    $pdo->exec($schema);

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
