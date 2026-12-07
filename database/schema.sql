-- SQLite : sqlite3 database/app.sqlite < database/schema.sql
PRAGMA foreign_keys = ON;

-- ============ AUTHENTIFICATION ============

CREATE TABLE IF NOT EXISTS role (
  id_role  INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle  TEXT NOT NULL UNIQUE          -- ex. 'admin', 'vendeur', 'gestionnaire'
);

CREATE TABLE IF NOT EXISTS users (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  nom               TEXT NOT NULL,
  prenom            TEXT NOT NULL,
  email             TEXT NOT NULL UNIQUE,
  telephone         TEXT,
  password_hash     TEXT NOT NULL,
  id_role           INTEGER NOT NULL REFERENCES role(id_role),
  email_verified_at TEXT,                                   -- ISO 8601
  created_at        TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_users_role ON users (id_role);

-- Jetons à usage unique (on ne stocke que le hash SHA-256)
CREATE TABLE IF NOT EXISTS auth_tokens (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  type        TEXT NOT NULL CHECK (type IN ('verify_email', 'reset_password')),
  token_hash  TEXT NOT NULL UNIQUE,
  expires_at  TEXT NOT NULL,
  used_at     TEXT,
  created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_user_type ON auth_tokens (user_id, type);

CREATE TABLE IF NOT EXISTS login_attempts (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  action       TEXT NOT NULL,
  identifier   TEXT NOT NULL,
  ip           TEXT NOT NULL,
  attempted_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_attempts_lookup ON login_attempts (action, identifier, attempted_at);
CREATE INDEX IF NOT EXISTS idx_attempts_ip     ON login_attempts (action, ip, attempted_at);

-- ============ PARC AUTOMOBILE ============

CREATE TABLE IF NOT EXISTS marque (
  id_marque  INTEGER PRIMARY KEY AUTOINCREMENT,
  nom        TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS voiture (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  detail      TEXT,
  id_marque   INTEGER NOT NULL REFERENCES marque(id_marque),
  modele      TEXT NOT NULL,
  prix        REAL NOT NULL CHECK (prix >= 0),      -- prix de vente
  matricule   TEXT NOT NULL UNIQUE,
  created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_voiture_marque ON voiture (id_marque);

-- Statuts possibles d'un véhicule : disponible, loué, vendu, en maintenance...
CREATE TABLE IF NOT EXISTS status (
  id_status  INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle    TEXT NOT NULL UNIQUE
);

-- Historique des statuts (le statut actuel = la ligne la plus récente)
CREATE TABLE IF NOT EXISTS status_vehicule (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  id_vehicule  INTEGER NOT NULL REFERENCES voiture(id) ON DELETE CASCADE,
  id_status    INTEGER NOT NULL REFERENCES status(id_status),
  date         TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_sv_vehicule ON status_vehicule (id_vehicule, date);

-- ============ SERVICES : LOCATION / VENTE ============

CREATE TABLE IF NOT EXISTS type_service (
  id_type_service  INTEGER PRIMARY KEY AUTOINCREMENT,
  libelle          TEXT NOT NULL UNIQUE          -- 'location', 'vente'
);

-- Mouvements du véhicule (sortie en location, retour, vente...)
CREATE TABLE IF NOT EXISTS mouvement_vehicule (
  id               INTEGER PRIMARY KEY AUTOINCREMENT,
  id_voiture       INTEGER NOT NULL REFERENCES voiture(id) ON DELETE CASCADE,
  id_type_service  INTEGER NOT NULL REFERENCES type_service(id_type_service),
  date_mouvement   TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_mv_voiture ON mouvement_vehicule (id_voiture);

CREATE TABLE IF NOT EXISTS client (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  nom        TEXT NOT NULL,
  prenom     TEXT,
  telephone  TEXT,
  email      TEXT,
  adresse    TEXT
);

CREATE TABLE IF NOT EXISTS location (
  id                INTEGER PRIMARY KEY AUTOINCREMENT,
  id_mouvement      INTEGER UNIQUE REFERENCES mouvement_vehicule(id),
  id_voiture        INTEGER NOT NULL REFERENCES voiture(id),
  id_client         INTEGER NOT NULL REFERENCES client(id),
  id_user           INTEGER REFERENCES users(id),     -- employé qui a enregistré
  date_debut        TEXT NOT NULL,
  date_fin          TEXT NOT NULL,
  prix_jour         REAL NOT NULL CHECK (prix_jour >= 0),
  montant_total     REAL NOT NULL CHECK (montant_total >= 0),
  CHECK (date_fin >= date_debut)
);
CREATE INDEX IF NOT EXISTS idx_location_voiture ON location (id_voiture, date_debut, date_fin);

CREATE TABLE IF NOT EXISTS vente (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  id_mouvement   INTEGER UNIQUE REFERENCES mouvement_vehicule(id),
  id_voiture     INTEGER NOT NULL REFERENCES voiture(id),
  id_client      INTEGER NOT NULL REFERENCES client(id),
  id_user        INTEGER REFERENCES users(id),
  date_vente     TEXT NOT NULL DEFAULT (datetime('now')),
  prix_vente     REAL NOT NULL CHECK (prix_vente >= 0)
);

-- ============ DONNÉES DE BASE ============

INSERT OR IGNORE INTO role (libelle) VALUES ('admin'), ('gestionnaire'), ('vendeur');
INSERT OR IGNORE INTO type_service (libelle) VALUES ('location'), ('vente');
INSERT OR IGNORE INTO status (libelle) VALUES ('disponible'), ('loue'), ('vendu'), ('maintenance');