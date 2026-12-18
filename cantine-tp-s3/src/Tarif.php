<?php

namespace App;

class Tarif {

    public function calculerMontant(int $couverts, string $dateDebut, string $dateFin, string $dateJour, int $prixMenu): int {
        $debut = new \DateTime($dateDebut);
        $fin = new \DateTime($dateFin);

        $jours = $debut->diff($fin)->days + 1;

        $repas = $couverts * $jours;

        $montant = $repas * $prixMenu;

        $aujourdHui = new \DateTime($dateJour);
        $ecart = $aujourdHui->diff($debut)->days;

        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        if ($montant % 100 !== 0) {
            $montant = (intdiv($montant, 100) + 1) * 100;
        }

        return $montant;
    }
}