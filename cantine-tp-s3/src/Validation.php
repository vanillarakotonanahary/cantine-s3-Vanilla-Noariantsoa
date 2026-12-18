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

       
        public function validerR3(string $dateDebut, string $dateJour): ?string
        {
            $dateMinimum = date('Y-m-d', strtotime($dateJour . ' +2 days'));
        
            if ($dateDebut < $dateMinimum) {
                return "R3 : Le premier jour doit être au moins 2 jours après la date du jour";
            }
        
            return null;
        }

        public function validerR4(PDO $pdo, string $dateDebut, string $dateFin, string $couverts): ?string
        {
            $date = $dateDebut;
        
            while ($date <= $dateFin) {
        
                $req = $pdo->prepare("
                    SELECT COALESCE(SUM(couverts), 0)
                    FROM reservations
                    WHERE statut = 'confirmee'
                    AND date_debut <= ?
                    AND date_fin >= ?
                ");
        
                $req->execute([$date, $date]);
        
                $total = $req->fetchColumn();
        
                if ($total + $couverts > 120) {
                    return "R4 : Capacité maximale de 120 couverts dépassée le " . $date;
                }
        
                $date = date('Y-m-d', strtotime($date . ' +1 day'));
            }
        
            return null;
        }  
        
        public function annulerR8(PDO $pdo, int $id, string $dateJour): ?string
        {
            $req = $pdo->prepare("SELECT * FROM reservations WHERE id = ?");
            $req->execute([$id]);
            $reservation = $req->fetch();
        
            if (!$reservation) {
                return "Réservation inconnue";
            } elseif ($reservation['statut'] === 'annulee') {
                return "Cette réservation est déjà annulée.";
            }
        
            $ecart = (strtotime($reservation['date_debut']) - strtotime($dateJour)) / 86400;
        
            if ($ecart < 0) {
                return "Annulation refusée : la réservation a déjà commencé.";
            }
        
            if ($ecart >= 7) {
                $pourcentage = 100;
            } elseif ($ecart >= 3) {
                $pourcentage = 50;
            } else {
                $pourcentage = 0;
            }
        
            $remboursement = (int) ($reservation['montant'] * $pourcentage / 100);
        
            $req = $pdo->prepare("
                UPDATE reservations
                SET statut = 'annulee',
                    date_annulation = ?,
                    remboursement = ?
                WHERE id = ?
            ");
        
            $req->execute([$dateJour, $remboursement, $id]);
        
            return "Réservation annulée. Remboursement : " . $remboursement . " Ar.";
        }
    }
