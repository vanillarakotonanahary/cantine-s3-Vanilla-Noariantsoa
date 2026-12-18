# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |RAKOTONANAHARY Herinirina Vanilla | ETU004655 |vanillarakotonanahary |
| Étudiant B |ANDRIANKIRIJA Zo Noariantsoa | ETU004705 |ETU004705 |

Adresse du dépôt public : 
https://github.com/vanillarakotonanahary/cantine-s3-Vanilla-Noariantsoa
---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

tous les regles sont dans src/Validation.php car il est plus facile de stocker toutes ces fonctions dans une meme source puis la meme route dans index.php
---

## Réponses aux questions de réflexion

### Niveau 1

1. Parce que les controles du navigateur peuvent etre contournes. Il faut donc ausso verifier les donnees cote serveur pour garantir leur validite
2. Dans la requete SQL de R4, avec WHERE statut = 'confirmee'. Si on oubliait cette condition, les reservation annulees seraient encore comptabilise et Mme Hanta pourrait croire que la capacite est depassee
3. Pour afficher un message d'erreur clair et coherent. Par exemple, si le nombre de couverts est invalide et que la date est trop proche, R1 s'affiche en premier car elle est verifiee avant R3.

### Niveau 2

1. Parce que les nombres avec virgule peut provoquer des erreurs de precision. En PHP, 0,1 + 0,2 == 0,3 retourne false. Utiliser des entiers en Ariary evite ces probleme de calcul
2. Pour conserver l'historique. Une suppression fait perdre la date de reservation et le montant initial paye
3. Cela permet de tester facilement different dates sans modifier l'horloge du serveur. On peut aussi reproduire le meme test a tout moment et obtenir les memes resultats.
