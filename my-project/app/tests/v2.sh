#!/bin/bash

BASE="http://localhost:8000/api/v2"

tester() {
    nom=$1
    shift

    code=$(curl -sS -o "/tmp/${nom}.json" \
        -w "%{http_code}" "$@")

    echo "$code" > "/tmp/${nom}.status"

    echo "$nom : HTTP $code"
}

tester v2_liste "$BASE/commandes?page=1&limite=5&statut=confirm%C3%A9e"

tester v2_une "$BASE/commandes/1"

tester v2_inexistante "$BASE/commandes/99999"

tester v2_inconnue "$BASE/inconnu"

tester v2_creation -X POST "$BASE/commandes" \
    -H "Content-Type: application/json" \
    -d '{"id_chambre":11,"id_client":4,"date_debut":"2027-11-30","date_fin":"2027-12-10"}'

tester v2_modification -X PUT "$BASE/commandes/1" \
    -H "Content-Type: application/json" \
    -d '{"id_chambre":10,"id_client":4,"date_debut":"2027-01-01","date_fin":"2027-02-10"}'

tester v2_suppression -X DELETE "$BASE/commandes/1"

tester v2_creation_invalide -X POST "$BASE/commandes" \
    -H "Content-Type: application/json" \
    -d '{"id_client":6,"date_debut":"2026-12-16 14:00:00","date_fin":"2027-02-01"}'