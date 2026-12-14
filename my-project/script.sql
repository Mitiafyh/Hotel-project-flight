-- Active: 1796480965963@@127.0.0.1@3306
PRAGMA foreign_keys = ON;

DROP TABLE IF EXISTS order_lines;

DROP TABLE IF EXISTS orders;

DROP TABLE IF EXISTS reservation_ligne;

DROP TABLE IF EXISTS status_reservations;

DROP TABLE IF EXISTS reservations;

DROP TABLE IF EXISTS chambres_status;

DROP TABLE IF EXISTS clients;

DROP TABLE IF EXISTS chambres;

DROP TABLE IF EXISTS status_res;

DROP TABLE IF EXISTS status;

DROP TABLE IF EXISTS categories;

DROP TABLE IF EXISTS password_reset_tokens;

DROP TABLE IF EXISTS login_attempts;

DROP TABLE IF EXISTS users;

DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    id_role INTEGER DEFAULT 2,
    FOREIGN KEY (id_role) REFERENCES roles (id) ON DELETE RESTRICT
);

CREATE TABLE password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expires_at INTEGER NOT NULL,
    used_at INTEGER,
    created_at INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
);

CREATE INDEX idx_password_reset_tokens_lookup ON password_reset_tokens (token_hash, expires_at);

CREATE TABLE login_attempts (
    identifier_hash VARCHAR(64) PRIMARY KEY,
    attempt_count INTEGER NOT NULL,
    first_attempt_at INTEGER NOT NULL
);

CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL UNIQUE,
    telephone VARCHAR(15) NOT NULL,
    deleted_at TIMESTAMP,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE RESTRICT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL UNIQUE,
    deleted_at TIMESTAMP
);

CREATE TABLE chambres (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero VARCHAR(10) NOT NULL UNIQUE,
    id_categorie INTEGER NOT NULL,
    capacite INTEGER NOT NULL CHECK (capacite > 0),
    cuisine BOOLEAN NOT NULL DEFAULT 0,
    description TEXT,
    prix NUMERIC(10, 2) NOT NULL CHECK (prix > 0),
    photo VARCHAR(255),
    deleted_at TIMESTAMP,
    FOREIGN KEY (id_categorie) REFERENCES categories (id) ON DELETE RESTRICT
);

CREATE TABLE status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE chambres_status (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_chambre INTEGER NOT NULL,
    id_status INTEGER NOT NULL,
    date_debut TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_fin TIMESTAMP,
    CHECK (
        date_fin IS NULL
        OR date_fin > date_debut
    ),
    FOREIGN KEY (id_chambre) REFERENCES chambres (id) ON DELETE RESTRICT,
    FOREIGN KEY (id_status) REFERENCES status (id) ON DELETE RESTRICT
);

CREATE TABLE reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_client INTEGER NOT NULL,
    id_chambre INTEGER NOT NULL,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP NOT NULL,
    CHECK (date_fin > date_debut),
    FOREIGN KEY (id_client) REFERENCES clients (id) ON DELETE RESTRICT,
    FOREIGN KEY (id_chambre) REFERENCES chambres (id) ON DELETE RESTRICT
);

CREATE TABLE reservation_ligne (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    groupe_id VARCHAR(64) NOT NULL,
    id_client INTEGER NOT NULL,
    id_chambre INTEGER NOT NULL,
    date_debut TIMESTAMP NOT NULL,
    date_fin TIMESTAMP NOT NULL,
    prix_unitaire NUMERIC(10, 2) NOT NULL CHECK (prix_unitaire > 0),
    id_reservation INTEGER UNIQUE,
    CHECK (date_fin > date_debut),
    FOREIGN KEY (id_client) REFERENCES clients (id) ON DELETE RESTRICT,
    FOREIGN KEY (id_chambre) REFERENCES chambres (id) ON DELETE RESTRICT,
    FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE RESTRICT
);

CREATE INDEX idx_reservation_ligne_groupe ON reservation_ligne (groupe_id);
CREATE INDEX idx_reservation_ligne_client_draft ON reservation_ligne (id_client, id_reservation);

CREATE TABLE status_res (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE status_reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_reservation INTEGER NOT NULL,
    id_status_res INTEGER NOT NULL,
    date_debut TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_fin TIMESTAMP,
    CHECK (
        date_fin IS NULL
        OR date_fin > date_debut
    ),
    FOREIGN KEY (id_reservation) REFERENCES reservations (id) ON DELETE RESTRICT,
    FOREIGN KEY (id_status_res) REFERENCES status_res (id) ON DELETE RESTRICT
);


INSERT INTO
    roles (role)
VALUES ('admin'),
    ('client'),
    ('receptioniste'),
    ('visiteur');

INSERT INTO
    categories (nom)
VALUES ('simple'),
    ('familiale'),
    ('couple'),
    ('individuelle'),
    ('suite');

INSERT INTO
    status (nom)
VALUES ('disponible'),
    ('occupée'),
    ('non disponible'),
    ('en maintenance');

INSERT INTO
    status_res (nom)
VALUES ('en attente'),
    ('confirmée'),
    ('annulée');

INSERT INTO
    users (
        nom,
        prenom,
        email,
        password,
        id_role
    )
SELECT 'Mathieu', 'Noah', 'admin@gmail.com', '$2y$10$.8cICO7AduY7LNbcYYxuF.H1DXt/QpNLngNCkzGsdp72xBtPL/1xu', id
FROM roles
WHERE
    role = 'admin';
    INSERT INTO
    users (
        nom,
        prenom,
        email,
        password,
        id_role
    )
SELECT 'Alain', 'alah', 'recept@gmail.com', '$2y$12$IH3t9h/j6gwW4iS/Qp8WIeqj4H11gB3UW.Nnzd67xwMsjUEuy0JlG', id
FROM roles
WHERE
    role = 'receptioniste';

        INSERT INTO
    users (
        nom,
        prenom,
        email,
        password,
        id_role
    )
SELECT 'Boys', 'Jazz', 'client@gmail.com', '$2y$12$bXbM60El.fUbSHn6fTaD9.NzycYnQrg71fkV8h8DQwbBEHmeRSNUe', id
FROM roles
WHERE
    role = 'client';
-- CA

SELECT COALESCE(SUM(
    CASE
        WHEN (julianday(r.date_fin) - julianday(r.date_debut)) < 1 THEN 1
        ELSE (julianday(r.date_fin) - julianday(r.date_debut))
    END * ch.prix
), 0) AS chiffre_affaires
FROM reservations r
 JOIN chambres ch ON ch.id = r.id_chambre
 JOIN categories cat ON cat.id = ch.id_categorie
 JOIN clients c ON c.id = r.id_client
WHERE ch.deleted_at IS NULL
  AND cat.deleted_at IS NULL
  AND c.deleted_at IS NULL
  AND (
        :period = 'all'
        OR (:period = 'day'   AND date(r.date_debut) = date('now', 'localtime'))
        OR (:period = 'week'  AND date(r.date_debut) >= date('now', 'localtime', 'weekday 1', '-7 days')
                              AND date(r.date_debut) <  date('now', 'localtime', 'weekday 1'))
        OR (:period = 'month' AND strftime('%Y-%m', r.date_debut) = strftime('%Y-%m', 'now', 'localtime'))
      );

-- Commandes du jour
SELECT COUNT(*) AS commandes_du_jour
FROM reservations r
 JOIN chambres ch ON ch.id = r.id_chambre
 JOIN categories cat ON cat.id = ch.id_categorie
 JOIN clients c ON c.id = r.id_client
WHERE date(r.date_debut) = date('now', 'localtime')
  AND ch.deleted_at IS NULL
  AND cat.deleted_at IS NULL
  AND c.deleted_at IS NULL;

-- Alerte de stock bas : chambres réservables maintenant.
-- Remplacer :seuil_stock par la valeur d'alerte souhaitée (ex. 3).
SELECT COUNT(*) AS chambres_disponibles,
       CASE WHEN COUNT(*) <= :seuil_stock THEN 1 ELSE 0 END AS stock_bas
FROM chambres ch
WHERE ch.deleted_at IS NULL
  AND NOT EXISTS (
      SELECT 1
      FROM chambres_status cs
       JOIN status s ON s.id = cs.id_status
      WHERE cs.id_chambre = ch.id
        AND s.nom IN ('occupée', 'non disponible', 'en maintenance')
        AND cs.date_debut <= datetime('now', 'localtime')
        AND (cs.date_fin IS NULL OR cs.date_fin >= datetime('now', 'localtime'))
  );

-- commandes en attentes
SELECT COUNT(*) AS commandes_en_attente
FROM reservations r
 JOIN status_reservations sr ON sr.id_reservation = r.id AND sr.date_fin IS NULL
 JOIN status_res sres ON sres.id = sr.id_status_res
 JOIN chambres ch ON ch.id = r.id_chambre
 JOIN categories cat ON cat.id = ch.id_categorie
 JOIN clients c ON c.id = r.id_client
WHERE sres.nom = 'en attente'
  AND ch.deleted_at IS NULL
  AND cat.deleted_at IS NULL
  AND c.deleted_at IS NULL;


--   INSERT INTO users (nom, prenom, email, password, id_role) 
--   SELECT nom, prenom, email, password, id_role
--   FROM userss;



CREATE TABLE auditlog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INT NOT NULL,
    action varchar(255) NOT NULL,
    table_name TEXT,
    id_table INT,
    old_value varchar(255),
    new_value varchar(255), 
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
);
