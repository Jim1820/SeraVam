-- Données de test : sqlite3 database/app.sqlite ".read database/seed.sql"
-- À exécuter APRÈS database/migrate.php (qui applique schema.sql).
-- Rejouable sans doublons (INSERT OR IGNORE, ids fixes).
-- Mot de passe de tous les comptes de test : Admin1234!

PRAGMA foreign_keys = ON;
BEGIN;

-- ============ UTILISATEURS ============
-- 1 = admin, 2 = gestionnaire, 3 = vendeur (ordre d'insertion dans schema.sql)
INSERT OR IGNORE INTO users (id, nom, prenom, email, telephone, password_hash, id_role, email_verified_at, created_at, is_active) VALUES
  (1, 'Rakoto',     'Jimmy', 'admin@example.com',        '034 00 000 01', '$2y$10$QZIuIJS1Qo0a5alXxiVsle1YesH9QN9onsHdo.WLcwnwkS9FOD6vG', (SELECT id_role FROM role WHERE libelle = 'admin'),        '2026-10-01 08:00:00', '2026-10-01 08:00:00', 1),
  (2, 'Randria',    'Hery',  'gestionnaire@example.com', '034 00 000 02', '$2y$10$QZIuIJS1Qo0a5alXxiVsle1YesH9QN9onsHdo.WLcwnwkS9FOD6vG', (SELECT id_role FROM role WHERE libelle = 'gestionnaire'), '2026-10-01 08:05:00', '2026-10-01 08:05:00', 1),
  (3, 'Rasoanaivo', 'Mialy', 'vendeur@example.com',       '034 00 000 03', '$2y$10$QZIuIJS1Qo0a5alXxiVsle1YesH9QN9onsHdo.WLcwnwkS9FOD6vG', (SELECT id_role FROM role WHERE libelle = 'vendeur'),      '2026-10-01 08:10:00', '2026-10-01 08:10:00', 1);

-- ============ MARQUES ============
INSERT OR IGNORE INTO marque (id_marque, nom) VALUES
  (1, 'Toyota'), (2, 'Peugeot'), (3, 'Renault'), (4, 'Hyundai'), (5, 'Nissan'), (6, 'Kia');

-- ============ VOITURES (prix de vente en Ariary) ============
INSERT OR IGNORE INTO voiture (id, detail, id_marque, modele, prix, matricule, image, created_at) VALUES
  (1,  'Essence, 5 portes, boîte manuelle, 2022',            1, 'Yaris',        35000000, '1234 TBA', 'Yaris.png',        '2026-10-01 09:00:00'),
  (2,  'Diesel, 4x4, double cabine, 2021',                   1, 'Hilux',       120000000, '2345 TBB', 'Hilux.png',        '2026-10-01 09:05:00'),
  (3,  'Essence, 5 portes, boîte automatique, 2023',         2, '208',          48000000, '3456 TBC', '208.jpeg',          '2026-10-01 09:10:00'),
  (4,  'Diesel, 5 portes, boîte manuelle, 2020',             3, 'Clio',         45000000, '4567 TBD', 'Clio.png',         '2026-10-01 09:15:00'),
  (5,  'Diesel, SUV, 4x4, 2022',                             3, 'Duster',       78000000, '5678 TBE', 'Duster.jpeg',       '2026-10-02 09:00:00'),
  (6,  'Essence, SUV, boîte automatique, 2023',              4, 'Tucson',       98000000, '6789 TBF', 'Tucson.png',       '2026-10-02 09:05:00'),
  (7,  'Essence, SUV compact, 2021',                         5, 'Qashqai',      72000000, '7890 TBG', 'Qashqai.png',      '2026-10-02 09:10:00'),
  (8,  'Diesel, SUV, boîte automatique, 2022',               6, 'Sportage',     95000000, '8901 TBH', 'Sportage.png',     '2026-10-02 09:15:00'),
  (9,  'Diesel, 4x4, 7 places, 2020',                        1, 'Land Cruiser', 210000000, '9012 TBI', 'Land Cruiser.png', '2026-10-03 09:00:00'),
  (10, 'Diesel, SUV, boîte automatique, 2023',               2, '3008',         89000000, '0123 TBJ', '3008.jpeg',         '2026-10-03 09:05:00');

sqlite3 app.sqlite "UPDATE voiture SET image='208.jpeg' WHERE id=3;"
sqlite3 app.sqlite "UPDATE voiture SET image='Duster.jpeg' WHERE id=5;"
sqlite3 app.sqlite "UPDATE voiture SET image='3008.jpeg' WHERE id=10;"

-- ============ CLIENTS ============
INSERT OR IGNORE INTO client (id, nom, prenom, telephone, email, adresse) VALUES
  (1, 'Andrianina', 'Tiana',  '032 11 111 11', 'tiana.andrianina@example.com', 'Analakely, Antananarivo'),
  (2, 'Rabe',       'Faly',   '033 22 222 22', 'faly.rabe@example.com',        'Ivandry, Antananarivo'),
  (3, 'Ravelo',     'Soa',    '034 33 333 33', 'soa.ravelo@example.com',       'Ankorondrano, Antananarivo'),
  (4, 'Razafy',     'Toky',   '032 44 444 44', 'toky.razafy@example.com',      'Ambohimanarina, Antananarivo'),
  (5, 'Rakotomalala','Lalaina','033 55 555 55', 'lalaina.rakoto@example.com',   'Tanjombato, Antananarivo'),
  (6, 'Ratsimba',   'Njaka',  '034 66 666 66', 'njaka.ratsimba@example.com',   'Mahamasina, Antananarivo');

-- ============ MOUVEMENTS ============
-- type_service : 1 = location, 2 = vente
INSERT OR IGNORE INTO mouvement_vehicule (id, id_voiture, id_type_service, date_mouvement) VALUES
  (1, 4, (SELECT id_type_service FROM type_service WHERE libelle = 'vente'),    '2026-10-15 10:00:00'),
  (2, 1, (SELECT id_type_service FROM type_service WHERE libelle = 'location'), '2026-11-02 09:00:00'),
  (3, 3, (SELECT id_type_service FROM type_service WHERE libelle = 'location'), '2026-11-10 09:30:00'),
  (4, 8, (SELECT id_type_service FROM type_service WHERE libelle = 'vente'),    '2026-11-20 15:00:00'),
  (5, 2, (SELECT id_type_service FROM type_service WHERE libelle = 'location'), '2026-12-05 08:30:00'),
  (6, 9, (SELECT id_type_service FROM type_service WHERE libelle = 'location'), '2026-12-06 09:00:00');

-- ============ LOCATIONS (montant = jours x prix_jour) ============
INSERT OR IGNORE INTO location (id, id_mouvement, id_voiture, id_client, id_user, date_debut, date_fin, prix_jour, montant_total) VALUES
  (1, 2, 1, 1, 3, '2026-11-02', '2026-11-05', 120000,  360000),   -- terminée (3 j)
  (2, 3, 3, 2, 3, '2026-11-10', '2026-11-17', 130000,  910000),   -- terminée (7 j)
  (3, 5, 2, 3, 2, '2026-12-05', '2026-12-12', 250000, 1750000),   -- en cours (7 j)
  (4, 6, 9, 4, 2, '2026-12-06', '2026-12-20', 400000, 5600000);   -- en cours (14 j)

-- ============ VENTES ============
INSERT OR IGNORE INTO vente (id, id_mouvement, id_voiture, id_client, id_user, date_vente, prix_vente) VALUES
  (1, 1, 4, 5, 3, '2026-10-15 10:00:00', 42000000),
  (2, 4, 8, 6, 3, '2026-11-20 15:00:00', 95000000);

-- ============ HISTORIQUE DES STATUTS ============
-- Toutes les voitures démarrent « disponible » à leur création, puis évoluent.
INSERT INTO status_vehicule (id_vehicule, id_status, date)
SELECT v.id, (SELECT id_status FROM status WHERE libelle = 'disponible'), v.created_at
FROM voiture v
WHERE NOT EXISTS (SELECT 1 FROM status_vehicule sv WHERE sv.id_vehicule = v.id);

INSERT OR IGNORE INTO status_vehicule (id, id_vehicule, id_status, date)
SELECT 100 + n, vehicule, (SELECT id_status FROM status WHERE libelle = statut), date_evt FROM (
  SELECT 1 AS n, 4 AS vehicule, 'vendu'       AS statut, '2026-10-15 10:00:00' AS date_evt UNION ALL
  SELECT 2,      1,             'loue',                    '2026-11-02 09:00:00'            UNION ALL
  SELECT 3,      1,             'disponible',              '2026-11-05 17:00:00'            UNION ALL
  SELECT 4,      3,             'loue',                    '2026-11-10 09:30:00'            UNION ALL
  SELECT 5,      3,             'disponible',              '2026-11-17 17:00:00'            UNION ALL
  SELECT 6,      8,             'vendu',                   '2026-11-20 15:00:00'            UNION ALL
  SELECT 7,      6,             'maintenance',             '2026-12-01 08:00:00'            UNION ALL
  SELECT 8,      2,             'loue',                    '2026-12-05 08:30:00'            UNION ALL
  SELECT 9,      9,             'loue',                    '2026-12-06 09:00:00'
);

COMMIT;

-- ============ VÉRIFICATIONS (à lancer à la main) ============
-- Statut actuel de chaque voiture :
-- SELECT v.id, m.nom AS marque, v.modele, v.matricule, s.libelle AS statut
-- FROM voiture v
-- JOIN marque m ON m.id_marque = v.id_marque
-- JOIN status_vehicule sv ON sv.id = (SELECT id FROM status_vehicule WHERE id_vehicule = v.id ORDER BY date DESC, id DESC LIMIT 1)
-- JOIN status s ON s.id_status = sv.id_status;