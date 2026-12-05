### CRUD chambre

### Login
#### Pour générer le hash du mot de passe en PHP

Choisissez votre mot de passe (par exemple admin) et exécutez :
Bash

php -r "echo password_hash('admin', PASSWORD_DEFAULT), PHP_EOL;"

2. Script SQL (seed_admin.sql)

Remplacez HASH_GENERE par la chaîne obtenue ci-dessus :
SQL

PRAGMA foreign_keys = ON;

INSERT OR IGNORE INTO roles (role) VALUES ('admin');

INSERT INTO users (nom, prenom, email, password, id_role)
SELECT
    'Mathieu',
    'Noah',
    'admin@gmail.com',
    'HASH_GENERE',
    id
FROM roles
WHERE role = 'admin';

#### gestion utilisateurs
