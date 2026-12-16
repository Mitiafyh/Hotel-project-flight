<?php

namespace app\api\v2;
// api/v2/ReservationPresenterV2.php
class ReservationPresenterV2
{
   public static function presenter(array $r): array
    {
        $nomComplet = trim(($r['client_prenom'] ?? '') . ' ' . ($r['client_nom'] ?? ''));
        $montantTotal = $r['montant_total'] ?? $r['montant'] ?? 0;
        $dateCmd = $r['date_debut'] ?? $r['date_cmd'] ?? '';

        return [
            'id'            => (int) ($r['id'] ?? 0),
            'client'        => [
                'id'  => isset($r['client_id']) && $r['client_id'] !== null ? (int) $r['client_id'] : null,
                'nom' => $nomComplet !== '' ? $nomComplet : 'Client supprimé',
            ],
            'montant'       => [
                'valeur' => (int) round((float) $montantTotal),
                'devise' => 'MGA',
            ],
            'statut'        => (string) ($r['statut'] ?? ''),
            'date_commande' => (string) $dateCmd,
        ];
    }
}
