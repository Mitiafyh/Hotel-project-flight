#!/bin/bash
BASE=http://localhost:8000/api/v1

curl -s "$BASE/commandes" > /tmp/v1_liste.json
curl -s "$BASE/commandes/1" > /tmp/v1_une.json
curl -s "$BASE/commandes/999" > /tmp/v1_inexistante.json
curl -s "$BASE/inconnu" > /tmp/v1_inconnue.json

curl -s -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-02-10"}' \
  > /tmp/v1_creation.json

curl -s -X PUT "$BASE/commandes/1" \
  -H "Content-Type: application/json" \
  -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-02-12"}' \
  > /tmp/v1_modification.json

curl -s -X DELETE "$BASE/commandes/1" > /tmp/v1_suppression.json

curl -s -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"id_client":6,"date_debut":"2026-12-16 14:00:00","date_fin":"2027-02-01"}' \
  > /tmp/v1_creation_invalide.json