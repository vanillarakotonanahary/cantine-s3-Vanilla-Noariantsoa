<?php

namespace App;
use PDO;

class Validation {
    public function validerR1(PDO $pdo, string $client, string $couverts, string $menu): ?string {
        $client = trim($client);

        if ($client == "" || strlen($client) > 40) {
            return "R1 : Client invalide";
        }

        if (!ctype_digit($couverts) || $couverts < 1 || $couverts > 50) {
            return "R1 : Nombre de couverts invalide";
        }

        $req = $pdo->prepare("SELECT code FROM menus WHERE code = ?");
        $req->execute([$menu]);

        if (!$req->fetch()) {
            return "R1 : Menu inexistant";
        }

        return null;
        }


        public function validerR2(string $dateDebut, string $dateFin): ?string
        {
            // Vérifier le format et la validité des dates
            $debut = \DateTime::createFromFormat('!Y-m-d', $dateDebut);
            $fin = \DateTime::createFromFormat('!Y-m-d', $dateFin);

            if (!$debut || $debut->format('Y-m-d') != $dateDebut) {
                return "R2 : Date de début invalide";
            }

            if (!$fin || $fin->format('Y-m-d') != $dateFin) {
                return "R2 : Date de fin invalide";
            }

            // Vérifier que la date de fin n'est pas avant la date de début
            if ($fin < $debut) {
                return "R2 : La date de fin doit être après la date de début";
            }

            // Calculer le nombre de jours inclusifs
            $jours = $debut->diff($fin)->days + 1;

            if ($jours > 5) {
                return "R2 : La réservation ne peut pas dépasser 5 jours.";
            }

            return null;
        }

    }
