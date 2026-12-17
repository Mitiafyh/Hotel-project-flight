#!/bin/bash

BASE="http://localhost:8000/api/v1"

tester() {
    nom=$1
    shift

    code=$(curl -sS -o "/tmp/${nom}.json" \
        -w "%{http_code}" "$@")

    echo "$code" > "/tmp/${nom}.status"

    echo "$nom : HTTP $code"
}

tester v1_liste "$BASE/commandes"

tester v1_une "$BASE/commandes/1"

tester v1_inexistante "$BASE/commandes/999"

tester v1_inconnue "$BASE/inconnu"

tester v1_creation -X POST "$BASE/commandes" \
    -H "Content-Type: application/json" \
    -d '{"id_chambre":10,"id_client":4,"date_debut":"2027-06-12","date_fin":"2027-06-26"}'

tester v1_modification -X PUT "$BASE/commandes/1" \
    -H "Content-Type: application/json" \
    -d '{"id_chambre":10,"id_client":4,"date_debut":"2026-12-30","date_fin":"2027-02-12"}'

tester v1_suppression -X DELETE "$BASE/commandes/1"

tester v1_creation_invalide -X POST "$BASE/commandes" \
    -H "Content-Type: application/json" \
    -d '{"id_client":6,"date_debut":"2026-12-16 14:00:00","date_fin":"2027-02-01"}'