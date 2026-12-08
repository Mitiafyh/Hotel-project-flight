-- Soft delete migration using deleted_at for existing databases.
-- Run once on databases created before this migration.

ALTER TABLE clients ADD COLUMN deleted_at TIMESTAMP;

ALTER TABLE categories ADD COLUMN deleted_at TIMESTAMP;

ALTER TABLE chambres ADD COLUMN deleted_at TIMESTAMP;

-- If old statut-based soft delete exists, map it to deleted_at.
UPDATE clients
SET
    deleted_at = COALESCE(deleted_at, CURRENT_TIMESTAMP)
WHERE
    statut = 'supprime';

UPDATE categories
SET
    deleted_at = COALESCE(deleted_at, CURRENT_TIMESTAMP)
WHERE
    statut = 'supprime';

UPDATE chambres
SET
    deleted_at = COALESCE(deleted_at, CURRENT_TIMESTAMP)
WHERE
    statut = 'supprime';