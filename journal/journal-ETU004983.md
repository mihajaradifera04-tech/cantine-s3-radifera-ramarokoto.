# Journal de travail : ETU004983

- **Nom et prénom** : RADIFERA ANDRIAMISEZA Solo Mihaja
- **Numéro d'étudiant** : ETU 004983
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/mihajaradifera04-tech/cantine-s3-radifera-ramarokoto..git
- **Binôme** : RAMAROKOTO Nirina Anthonie (ETU004917)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | Mise en route du projet et première vérification du niveau 1 | À renseigner après le commit du code | N1-01, N1-02 et N1-03 : R1 affichée comme attendu ; `php -l public/index.php` : aucune erreur de syntaxe | À faire avec l'étudiant B |
| 2026-12-18 | Préparation du dépôt : déplacer les fichiers du kit à la racine | 99b1033 | Vérification de l'arborescence et push de `main` réussi | Sans objet |

## Difficultés rencontrées

- La version PHP initialement utilisée par le terminal était 8.0.30 alors que le projet demande PHP 8.1 ou plus. PHP 8.3 a ensuite été installé et sélectionné pour le terminal.
- Composer a nécessité l'activation d'extensions PHP, notamment OpenSSL et ZIP, avant de pouvoir installer les dépendances.
- Le dépôt local a d'abord été créé dans un dossier vide puis le contenu du kit s'est retrouvé dans un sous-dossier. Les fichiers ont été déplacés à la racine et le dépôt de départ a été poussé sur GitHub. Les changements de code et les journaux restent à tester et à pousser.
- Une première URL distante incorrecte a empêché le push. Le dépôt ayant un point final dans son nom, l'URL HTTPS copiée depuis GitHub contient deux points avant `git`.

## Apprentissages

- Composer utilise la version de PHP accessible depuis le terminal et génère `vendor/autoload.php` pendant l'installation des dépendances.
- `git status` permet de vérifier les changements préparés avant un commit ; l'adresse `origin` doit correspondre exactement à l'URL HTTPS du dépôt distant.
- Le cas N1-01 confirme que le serveur refuse un nom client vide avec un message R1. Les autres cas du sujet restent à tester.
