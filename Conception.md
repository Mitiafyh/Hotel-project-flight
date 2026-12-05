# Hotel-project-flight
Application de gestion d'un hôtel
Rôles :
- Administrateur
- Réceptionniste
- Client

1. Gestion des chambres
Chaque chambre possède les informations suivantes :
Numéro	CH001
Type	Simple, Double, Familiale, Suite,
Description	Chambre avec vue sur le jardin
Capacité	2 personnes
Prix par nuit	100 000 Ar
Équipements	Wi-Fi, TV, Climatisation
Photo	Image de la chambre
Statut	Disponible, Occupée, Maintenance

2. Types de chambres
Tu peux proposer :
- Chambre simple : pour une personne.
- Chambre double : pour deux personnes.
- Chambre twin : deux lits séparés.
- Chambre familiale : pour plusieurs personnes.
- Suite : chambre plus spacieuse avec des équipements supplémentaires.

3. Droits par rôle
Administrateur
- Dashboard et statistiques.
- CRUD des utilisateurs.
- CRUD des chambres.
- Gestion des types de chambres.
- Consultation de toutes les réservations.
- Consultation des paiements.
- Rapports sur les revenus et les réservations.
Réceptionniste
- Dashboard des réservations.
- CRUD des clients.
- Consulter les chambres disponibles.
- Créer une réservation.
- Modifier ou annuler une réservation.
- Confirmer une réservation.
Client
- Créer un compte et se connecter.
- Consulter les chambres.
- Rechercher une chambre disponible.
- Consulter les détails et les tarifs.
- Effectuer une réservation.
- Consulter ses réservations.
- Annuler une réservation selon les conditions.
- Consulter ses reservations.



## run:
php -S localhost:8000 -t public

## migrations sqlite:
sqlite3 database/hotel.db < script.sql

## config base:
app/config/config.php
app/config/services.php

## test config base
php -l app/config/services.php
php -r "require 'vendor/autoload.php'; \$ds = DIRECTORY_SEPARATOR; \$config = require 'app/config/config.php'; \$app = Flight::app(); require 'app/config/services.php'; var_dump(Flight::db()->query('SELECT count(*) FROM categories')->fetchColumn());"

<!-- Si la base database/hotel.db est déjà initialisée avec votre script SQL, cette commande affichera 5 (le nombre de catégories insérées). -->
