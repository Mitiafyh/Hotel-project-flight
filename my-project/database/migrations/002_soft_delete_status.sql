
ALTER TABLE clients
ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'actif';

ALTER TABLE categories
ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'actif';

ALTER TABLE chambres
ADD COLUMN statut VARCHAR(20) NOT NULL DEFAULT 'actif';

UPDATE clients
SET
    statut = 'actif'
WHERE
    statut IS NULL
    OR TRIM(statut) = '';

UPDATE categories
SET
    statut = 'actif'
WHERE
    statut IS NULL
    OR TRIM(statut) = '';

UPDATE chambres
SET
    statut = 'actif'
WHERE
    statut IS NULL
    OR TRIM(statut) = '';