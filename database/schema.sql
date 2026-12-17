-- SQLite : sqlite3 database/app.sqlite ".read database/schema.sql"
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
  created_at        TEXT NOT NULL DEFAULT (datetime('now')),
  is_active         INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0, 1))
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
  image       TEXT,                                 -- nom du fichier, ex. 'Yaris.png'
  created_at  TEXT NOT NULL DEFAULT (datetime('now')),
  archived_at TEXT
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

CREATE TABLE IF NOT EXISTS tarif (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  id_type_service INTEGER NOT NULL REFERENCES type_service(id_type_service),
  libelle         TEXT NOT NULL,
  prix            REAL NOT NULL CHECK (prix >= 0),
  date_debut      TEXT NOT NULL,
  date_fin        TEXT,
  is_active       INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
  UNIQUE (id_type_service, libelle, date_debut),
  CHECK (date_fin IS NULL OR date_fin >= date_debut)
);

CREATE TABLE IF NOT EXISTS offre (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  id_type_service INTEGER REFERENCES type_service(id_type_service),
  libelle         TEXT NOT NULL,
  description     TEXT,
  type_remise     TEXT NOT NULL CHECK (type_remise IN ('pourcentage', 'montant')),
  valeur_remise   REAL NOT NULL CHECK (valeur_remise > 0),
  date_debut      TEXT NOT NULL,
  date_fin        TEXT NOT NULL,
  is_active       INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
  CHECK (date_fin >= date_debut),
  CHECK (type_remise != 'pourcentage' OR valeur_remise <= 100)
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
  statut            TEXT NOT NULL DEFAULT 'confirmee'
                    CHECK (statut IN ('en_attente', 'confirmee', 'en_cours', 'terminee', 'annulee')),
  montant_remise    REAL NOT NULL DEFAULT 0 CHECK (montant_remise >= 0),
  id_offre          INTEGER REFERENCES offre(id),
  annulee_le        TEXT,
  motif_annulation  TEXT,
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
  prix_vente     REAL NOT NULL CHECK (prix_vente >= 0),
  statut         TEXT NOT NULL DEFAULT 'confirmee'
                 CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
  montant_remise REAL NOT NULL DEFAULT 0 CHECK (montant_remise >= 0),
  id_offre       INTEGER REFERENCES offre(id),
  annulee_le     TEXT,
  motif_annulation TEXT
);

CREATE TABLE IF NOT EXISTS paiement (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  id_vente      INTEGER REFERENCES vente(id),
  id_location   INTEGER REFERENCES location(id),
  montant       REAL NOT NULL CHECK (montant > 0),
  moyen         TEXT NOT NULL CHECK (moyen IN ('especes', 'virement', 'mobile_money', 'carte', 'autre')),
  statut        TEXT NOT NULL DEFAULT 'en_attente'
                CHECK (statut IN ('en_attente', 'paye', 'echoue', 'rembourse')),
  date_paiement TEXT,
  reference     TEXT,
  note          TEXT,
  id_user       INTEGER REFERENCES users(id),
  created_at    TEXT NOT NULL DEFAULT (datetime('now')),
  CHECK ((id_vente IS NOT NULL AND id_location IS NULL)
      OR (id_vente IS NULL AND id_location IS NOT NULL))
);
CREATE INDEX IF NOT EXISTS idx_paiement_vente ON paiement (id_vente);
CREATE INDEX IF NOT EXISTS idx_paiement_location ON paiement (id_location);

CREATE TABLE IF NOT EXISTS journal_actions (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  id_user      INTEGER REFERENCES users(id),
  action       TEXT NOT NULL,
  entite       TEXT NOT NULL,
  entite_id    INTEGER,
  details      TEXT,
  created_at   TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_journal_created ON journal_actions (created_at);
CREATE INDEX IF NOT EXISTS idx_journal_entity ON journal_actions (entite, entite_id);

-- Historique dédié des changements de statut des ventes et locations
CREATE TABLE IF NOT EXISTS operation_status_history (
  id             INTEGER PRIMARY KEY AUTOINCREMENT,
  operation_type TEXT NOT NULL CHECK (operation_type IN ('vente', 'location')),
  operation_id   INTEGER NOT NULL,
  old_status     TEXT,
  new_status     TEXT NOT NULL,
  id_user        INTEGER REFERENCES users(id),
  created_at     TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_status_history_operation
  ON operation_status_history (operation_type, operation_id, created_at);

-- Préférences persistantes de l'utilisateur
CREATE TABLE IF NOT EXISTS user_preferences (
  id_user              INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  language             TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'mg')),
  notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
  updated_at           TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Clés d'idempotence pour éviter un doublon après une nouvelle tentative réseau
CREATE TABLE IF NOT EXISTS idempotency_keys (
  request_id  TEXT PRIMARY KEY,
  id_user     INTEGER NOT NULL REFERENCES users(id),
  route       TEXT NOT NULL,
  created_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_idempotency_user ON idempotency_keys (id_user, created_at);

-- ============ DONNÉES DE BASE ============

INSERT OR IGNORE INTO role (libelle) VALUES ('admin'), ('gestionnaire'), ('vendeur');
INSERT OR IGNORE INTO type_service (libelle) VALUES ('location'), ('vente');
INSERT OR IGNORE INTO status (libelle) VALUES
  ('disponible'), ('reserve'), ('loue'), ('vendu'), ('maintenance'), ('indisponible');
INSERT INTO tarif (id_type_service, libelle, prix, date_debut)
SELECT id_type_service, 'Tarif journalier standard', 100000, '2020-01-01'
FROM type_service
WHERE libelle = 'location'
  AND NOT EXISTS (
    SELECT 1 FROM tarif t
    WHERE t.id_type_service = type_service.id_type_service
      AND t.libelle = 'Tarif journalier standard'
      AND t.date_debut = '2020-01-01'
  );

CREATE TABLE IF NOT EXISTS idempotency_keys (
  request_id TEXT NOT NULL,
  id_user    INTEGER NOT NULL,
  route      TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  PRIMARY KEY (request_id, id_user, route)
);