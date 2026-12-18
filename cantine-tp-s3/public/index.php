<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;
use App\Tarif;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function(){
    $request = Flight::request();
    $donnees = $request->data->getData(); //acces aux donnees envoye par le formulaire

    $pdo = Database::connexion();

    $validation = new Validation();

    $erreur = $validation->validerR1($pdo,$donnees['client'],$donnees['couverts'],$donnees['menu']);

    if ($erreur != null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour']
        ]);
        return;
    }

    $erreur = $validation->validerR2($donnees['date_debut'],$donnees['date_fin']);

    if ($erreur != null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour']
        ]);
        return;
    }

    // Vérification R3
    $erreur = $validation->validerR3(
        $donnees['date_debut'],
        $donnees['date_jour']
    );

    if ($erreur != null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour']
        ]);
        return;
    }

    // Vérification R4
    $erreur = $validation->validerR4(
        $pdo,
        $donnees['date_debut'],
        $donnees['date_fin'],
        $donnees['couverts']
    );

    if ($erreur != null) {
        Flight::render('accueil', [
            'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
            'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
            'message' => $erreur,
            'type' => 'erreur',
            'saisie' => $donnees,
            'dateJour' => $donnees['date_jour']
        ]);
        return;
    }


    // Récupération du prix du menu depuis la base de données
    $stmtPrix = $pdo->prepare("SELECT prix FROM menus WHERE code = ?");
    $stmtPrix->execute([$donnees['menu']]);

    $prixMenu = (int) $stmtPrix->fetchColumn();

    $tarif = new Tarif();

    $montant = $tarif->calculerMontant((int) $donnees['couverts'],$donnees['date_debut'],$donnees['date_fin'],$donnees['date_jour'],$prixMenu);

    $sql = "INSERT INTO reservations
    (client, menu, couverts, date_debut, date_fin, montant, date_reservation)
    VALUES (?, ?, ?, ?, ?, ?, ?)"; //montant = 0

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $donnees['client'],
        $donnees['menu'],
        $donnees['couverts'],
        $donnees['date_debut'],
        $donnees['date_fin'],
        $montant,
        $donnees['date_jour']
    ]);

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => 'Réservation enregistrée avec succès ! Montant : ' . number_format($montant, 0, '', ' ') . ' Ar',
        'type' => 'succes',
        'saisie' => [],
        'dateJour' => $donnees['date_jour']
    ]); //update de la page apres insertion nouvelle base

});

Flight::route('POST /annuler/@id', function($id) {

    $request = Flight::request();
    $donnees = $request->data->getData();

    $pdo = Database::connexion();

    $validation = new Validation();

    $message = $validation->annulerR8(
        $pdo,
        (int) $id,
        $donnees['date_jour']
    );

    $type = 'erreur';

    if (strpos($message, 'annulée') !== false) {
        $type = 'succes';
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => [],
        'dateJour' => $donnees['date_jour']
    ]);

});

Flight::start();
