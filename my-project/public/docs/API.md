# API Réservations

Base URL : `http://localhost:8000`.

## Questions 1 et 2 — Routes, curl et réponses

la liste des routes de chaque version (verbe, adresse, description, codes de retour) avec un exemple curl et sa réponse pour chaque route ;

| Version | Verbe et route | Description | Codes | Exemple curl | Réponse |
|---|---|---|---|---|---|
| v1 | `GET /api/v1/commandes` | Liste sans filtre | `200`, `404` | `curl -i http://localhost:8000/api/v1/commandes` | Observée `200` : `[ {"id":3,"id_chambre":12,"date_debut":"2026-12-15 14:00:00","date_fin":"2026-12-17 12:00:00","chambre_numero":"206","chambre_prix":100000,"groupe_id":"00e9961bb355cf9833222686e7df1c3d","categorie_nom":"individuelle","client_id":6,"client_nom":"Mialy","client_prenom":"Kely","statut":"confirmée","nuits":1,"montant_total":100000} ]`. |
| v1 | `GET /api/v1/commandes/{id}` | `{id}` est traité comme `id_client`; réponse en liste | `200`, `404` | `curl -i http://localhost:8000/api/v1/commandes/99999` | Observée `404` : `{"erreur":"Cette identifiant n existe pas"}`. |
| v1 | `POST /api/v1/commandes` | Crée une réservation | `201`, `400`, `422` | `curl -i -X POST http://localhost:8000/api/v1/commandes -H 'Content-Type: application/json' -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-02-10"}'` | Observée `201` : `Location: /api/v1/commandes/6`. Corps non consigné. |
| v1 | `PUT /api/v1/commandes/{id}` | Modifie une réservation | `204`, `400`, `422` | `curl -i -X PUT http://localhost:8000/api/v1/commandes/6 -H 'Content-Type: application/json' -d '{"id_chambre":10,"id_client":4,"date_debut":"2027-01-01","date_fin":"2027-02-10"}'` | Observée `204 No Content`. |
| v1 | `DELETE /api/v1/commandes/{id}` | Annule une réservation | `204` | `curl -i -X DELETE http://localhost:8000/api/v1/commandes/6` | Observée `204 No Content`. |
| v1 | `PUT /api/v1/commandes/5` invalide | Validation champ manquant | `422` | `curl -i -X PUT http://localhost:8000/api/v1/commandes/5 -H 'Content-Type: application/json' -d '{"id_client":6,"date_debut":"2026-12-16 14:00:00","date_fin":"2027-02-01"}'` | Observée `422` : `{"id_chambre":"Chambre obligatoire"}`. |
| v2 | `GET /api/v2/commandes?page=1&limite=5&statut=confirmée` | Liste filtrée et paginée | `200`, `404` | `curl -s 'http://localhost:8000/api/v2/commandes?page=1&limite=5&statut=confirm%C3%A9e'` | Observée `200` : `{"data":[{"id":1,"client":{"id":4,"nom":"Jazz Boys"},"montant":{"valeur":6600000,"devise":"MGA"},"statut":"confirmée","date_commande":"2026-12-30"},{"id":3,"client":{"id":6,"nom":"Kely Mialy"},"montant":{"valeur":100000,"devise":"MGA"},"statut":"confirmée","date_commande":"2026-12-15 14:00:00"}],"meta":{"page":1,"limite":5,"total":2}}`. |
| v2 | `GET /api/v2/commandes/{id}` | Le code traite `{id}` comme un `id_client`; renvoie une liste | `200`, `404` | `curl -i http://localhost:8000/api/v2/commandes/4` | Exemple : `200`, `{ "data": [...] }`. Liste vide : `404`. |
| v2 | `POST /api/v2/commandes` | Crée une réservation | `201`, `400` | `curl -i -X POST http://localhost:8000/api/v2/commandes -H 'Content-Type: application/json' -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-01-02"}'` | Exemple : `201`, `{ "data": { "id": 12 } }`, en-tête `Location`. |
| v2 | `PUT /api/v2/commandes/{id}` | Modifie une réservation | `200`, `400` | `curl -i -X PUT http://localhost:8000/api/v2/commandes/12 -H 'Content-Type: application/json' -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-01-03"}'` | Exemple : `200`, `{ "data": { "id": 12, "modifie": true } }`. |
| v2 | `DELETE /api/v2/commandes/{id}` | Annule une réservation | `204` | `curl -i -X DELETE http://localhost:8000/api/v2/commandes/12` | Exemple : `204 No Content`, sans corps. |

Autre route : `GET /api/v1/inconnu` → `404`, `{"erreur":"Route introuvable"}`.

## Question 3 — Différences v1/v2

| Changement | v1 | v2 |
|---|---|---|
| Enveloppe | Tableau JSON | `{ "data": [...], "meta": {...} }` |
| Date | `date_debut` actuellement (`date_cmd` dans le cahier) | `date_commande` |
| Montant | Nombre | `{ "valeur": 15000, "devise": "MGA" }` |
| Pagination | Aucune | `page`, `limite`, `meta` |
| Filtre | Aucun | `?statut=confirmée` |
| Erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |

## Question 4 — Calendrier

- Dépréciation observée :  (`Deprecation: true`).
- Retrait (`Sunset`) : **Wed, 30 Jun 2027 23:59:59 GMT**.

## Question 5 — Migration

1. Remplacer `/api/v1` par `/api/v2`.
2. Lire les résultats dans `data` et la pagination dans `meta`.
3. Adapter `date_debut` en `date_commande`.
4. Lire `montant.valeur` et `montant.devise`.
5. Gérer les erreurs via `erreur.code`, `erreur.message` et `erreur.champs`.
