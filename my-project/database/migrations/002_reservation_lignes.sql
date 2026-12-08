CREATE TABLE IF NOT EXISTS reservation_ligne (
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

CREATE INDEX IF NOT EXISTS idx_reservation_ligne_groupe ON reservation_ligne (groupe_id);
CREATE INDEX IF NOT EXISTS idx_reservation_ligne_client_draft ON reservation_ligne (id_client, id_reservation);

INSERT INTO reservation_ligne (
    groupe_id, id_client, id_chambre, date_debut, date_fin, prix_unitaire, id_reservation
)
SELECT
    'order-' || o.id, o.id_client, ol.id_chambre, ol.date_debut, ol.date_fin, ol.unit_price, ol.id_reservation
FROM order_lines ol
JOIN orders o ON o.id = ol.order_id
WHERE NOT EXISTS (
    SELECT 1 FROM reservation_ligne rl
    WHERE (ol.id_reservation IS NOT NULL AND rl.id_reservation = ol.id_reservation)
       OR (rl.groupe_id = 'order-' || o.id
           AND rl.id_chambre = ol.id_chambre
           AND rl.date_debut = ol.date_debut
           AND rl.date_fin = ol.date_fin)
);

DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;