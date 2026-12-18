# Journal de travail : ETU004983

- **Nom et prénom** : RADIFERA ANDRIAMISEZA Solo Mihaja
- **Numéro d'étudiant** : ETU 004983
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/mihajaradifera04-tech/cantine-s3-radifera-ramarokoto..git
- **Binôme** : RAMAROKOTO Nirina Anthonie (ETU004917)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | Implémentation de la réservation (R1-R7) et de l'annulation (R8), puis push du code | 97ee9c1 | N1-01, N1-02 et N1-03 : R1 observée comme attendu ; `php -l public/index.php` : réussi. Les autres cas restent à vérifier | Relecture croisée à faire avec l'étudiant B |
| 2026-12-18 | Préparation du dépôt : déplacer les fichiers du kit à la racine | 99b1033 | Vérification de l'arborescence et push de `main` réussi | Sans objet |

## Difficultés rencontrées

- La version PHP initialement utilisée par le terminal était 8.0.30 alors que le projet demande PHP 8.1 ou plus. PHP 8.3 a ensuite été installé et sélectionné pour le terminal.
- Composer a nécessité l'activation d'extensions PHP, notamment OpenSSL et ZIP, avant de pouvoir installer les dépendances.
- Le dépôt local a d'abord été créé dans un dossier vide puis le contenu du kit s'est retrouvé dans un sous-dossier. Les fichiers ont été déplacés à la racine. Le commit `97ee9c1` est maintenant poussé sur `main`, mais les autres tests, les journaux restants, la relecture croisée et les tags de livraison ne sont pas encore terminés.
- Une première URL distante incorrecte a empêché le push. Le dépôt ayant un point final dans son nom, l'URL HTTPS copiée depuis GitHub contient deux points avant `git`.

## Apprentissages

- Composer utilise la version de PHP accessible depuis le terminal et génère `vendor/autoload.php` pendant l'installation des dépendances.
- `git status` permet de vérifier les changements préparés avant un commit ; l'adresse `origin` doit correspondre exactement à l'URL HTTPS du dépôt distant.
- Dans `public/index.php`, les données sont validées côté serveur dans l'ordre R1, R2, R3 puis R4 : saisies et menu, dates et durée, délai de préparation, puis disponibilité.
- La disponibilité additionne uniquement les réservations confirmées pour chaque jour de la période. Le calcul du montant utilise des entiers en Ariary, applique les majorations/réductions prévues et arrondit au centaine supérieure.
- L'annulation conserve la réservation avec le statut `annulee` et calcule le remboursement selon le nombre de jours avant le début. Les tests fonctionnels au-delà de N1-01 à N1-03 restent à faire.
