PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

CREATE TABLE IF NOT EXISTS reservation_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    user_id INTEGER,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_reservation_status_history_reservation_date
    ON reservation_status_history (reservation_id, changed_at, id);

-- Reconstitue l’historique connu avant l’ajout du suivi des utilisateurs.
INSERT INTO reservation_status_history (reservation_id, old_status, new_status, user_id, changed_at)
SELECT
    current_status.id_reservation,
    (
        SELECT previous_status.nom
        FROM status_reservations previous
        JOIN status_res previous_status ON previous_status.id = previous.id_status_res
        WHERE previous.id_reservation = current_status.id_reservation
          AND (
              previous.date_debut < current_status.date_debut
              OR (previous.date_debut = current_status.date_debut AND previous.id < current_status.id)
          )
        ORDER BY previous.date_debut DESC, previous.id DESC
        LIMIT 1
    ),
    current_name.nom,
    NULL,
    current_status.date_debut
FROM status_reservations current_status
JOIN status_res current_name ON current_name.id = current_status.id_status_res
WHERE NOT EXISTS (
    SELECT 1
    FROM reservation_status_history existing
    WHERE existing.reservation_id = current_status.id_reservation
      AND existing.changed_at = current_status.date_debut
      AND existing.new_status = current_name.nom
);

COMMIT;
