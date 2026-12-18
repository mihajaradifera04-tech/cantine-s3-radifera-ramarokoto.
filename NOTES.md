# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | RADIFERA ANDRIAMISEZA Solo Mihaja | ETU 004983 | mihajaradifera04-tech |
| Étudiant B | RAMAROKOTO Nirina Anthonie| ETU004917 | |

Adresse du dépôt public : https://github.com/mihajaradifera04-tech/cantine-s3-radifera-ramarokoto..git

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

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les champs du formulaire sont en texte libre. Pourquoi ne pas compter seulement sur les contrôles du navigateur (champ « nombre », champ « date ») ?

   **Réponse :** Les contrôles du navigateur peuvent être contournés ou ne pas être exécutés si la requête est envoyée autrement. Le serveur doit donc vérifier lui-même toutes les valeurs reçues avant de les enregistrer.

2. Une réservation annulée ne doit jamais compter dans la disponibilité. Dans votre code, à quel endroit cette règle est-elle appliquée ? Que verrait Mme Hanta si on l'oubliait ?

   **Réponse :** La règle est appliquée dans la requête de disponibilité : seules les réservations dont le statut est `confirmee` sont comptées. Si les réservations annulées étaient incluses, elles occuperaient artificiellement des places et la cantine pourrait refuser des demandes alors que ces places sont libres.

3. Pourquoi vérifier les règles dans un ordre fixe ? Donnez un exemple de saisie qui viole deux règles à la fois, et indiquez laquelle s'affiche.

   **Réponse :** Un ordre fixe garantit que le même problème produit toujours le même premier message d'erreur. Par exemple, si le nom est vide et la date invalide, R1 doit être affichée avant R2, car les saisies sont contrôlées avant les dates.

### Niveau 2

1. Pourquoi garde-t-on l'argent en entiers (Ariary) plutôt qu'en nombres à virgule ? Cherchez dans PHP le résultat de `0.1 + 0.2 == 0.3` et expliquez.

   **Réponse :** En PHP, `0.1 + 0.2 == 0.3` donne `false`, car les nombres à virgule ne représentent pas toujours exactement les décimales en mémoire. Garder les montants en Ariary entiers évite ces erreurs d'arrondi et permet des calculs prévisibles.

2. Pourquoi marquer la réservation « annulée » plutôt que de supprimer la ligne ? Citez deux informations qu'on perdrait avec une suppression.

   **Réponse :** Garder la ligne conserve l'historique de la réservation. La supprimer ferait notamment perdre le montant initial ainsi que les informations d'annulation, comme la date et le remboursement.

3. Pourquoi passer la date du jour en paramètre plutôt que de lire l'horloge du serveur ? Donnez deux avantages pour les tests.

   **Réponse :** Cela rend les tests reproductibles quelle que soit la date réelle de l'ordinateur et permet de choisir une date précise pour tester les limites des règles sans attendre le jour correspondant.
