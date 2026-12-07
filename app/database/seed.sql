-- SQLite : sqlite3 database/app.sqlite < database/seed.sql
-- ============ DONNÉES DE BASE ============

INSERT OR IGNORE INTO role (libelle) VALUES ('admin'), ('gestionnaire'), ('vendeur');
INSERT OR IGNORE INTO type_service (libelle) VALUES ('location'), ('vente');
INSERT OR IGNORE INTO status (libelle) VALUES ('disponible'), ('loue'), ('vendu'), ('maintenance');