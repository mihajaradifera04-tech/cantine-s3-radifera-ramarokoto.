<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function texteFormulaire(array $donnees, string $champ): string
{
    $valeur = $donnees[$champ] ?? '';

    return is_scalar($valeur) ? trim((string) $valeur) : '';
}

function dateIso(string $texte): ?DateTimeImmutable
{
    if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $texte) !== 1) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
    $erreurs = DateTimeImmutable::getLastErrors();

    if (
        $date === false
        || ($erreurs !== false && ($erreurs['warning_count'] > 0 || $erreurs['error_count'] > 0))
        || $date->format('Y-m-d') !== $texte
    ) {
        return null;
    }

    return $date;
}

function afficherAccueil(
    ?string $message = null,
    string $type = 'succes',
    array $saisie = [],
    string $dateJour = '2026-03-02'
): void {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

function calculerMontant(
    int $couverts,
    int $nombreJours,
    int $prixCouvert,
    int $ecart
): int {
    $repas = $couverts * $nombreJours;
    $montant = $repas * $prixCouvert;

    if ($ecart >= 2 && $ecart <= 4) {
        $montant += intdiv($montant * 10, 100);
    }

    if ($repas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    return intdiv($montant + 99, 100) * 100;
}

Flight::route('GET /', function () {
    afficherAccueil();
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $donnees = is_array($donnees) ? $donnees : [];

    $client = texteFormulaire($donnees, 'client');
    $menu = texteFormulaire($donnees, 'menu');
    $couvertsTexte = texteFormulaire($donnees, 'couverts');
    $dateDebutTexte = texteFormulaire($donnees, 'date_debut');
    $dateFinTexte = texteFormulaire($donnees, 'date_fin');
    $dateJourTexte = texteFormulaire($donnees, 'date_jour');
    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couvertsTexte,
        'date_debut' => $dateDebutTexte,
        'date_fin' => $dateFinTexte,
    ];

    if ($client === '' || mb_strlen($client, 'UTF-8') > 40) {
        afficherAccueil('R1 : Le nom du client doit contenir de 1 à 40 caractères.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    if (preg_match('/\A[0-9]+\z/', $couvertsTexte) !== 1) {
        afficherAccueil('R1 : Le nombre de couverts doit être un entier de 1 à 50.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $couverts = (int) $couvertsTexte;
    if ($couverts < 1 || $couverts > 50) {
        afficherAccueil('R1 : Le nombre de couverts doit être un entier de 1 à 50.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $pdo = Database::connexion();
    $requeteMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $requeteMenu->execute([':code' => $menu]);
    $prixCouvert = $requeteMenu->fetchColumn();

    if ($prixCouvert === false) {
        afficherAccueil('R1 : Le menu sélectionné n’existe pas.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $dateDebut = dateIso($dateDebutTexte);
    $dateFin = dateIso($dateFinTexte);
    $dateJour = dateIso($dateJourTexte);

    if ($dateDebut === null || $dateFin === null || $dateJour === null) {
        afficherAccueil('R2 : Les dates doivent exister et être au format AAAA-MM-JJ.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    if ($dateFin < $dateDebut) {
        afficherAccueil('R2 : La date de fin ne peut pas précéder la date de début.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $nombreJours = (int) $dateDebut->diff($dateFin)->format('%a') + 1;
    if ($nombreJours > 5) {
        afficherAccueil('R2 : Une réservation ne peut pas dépasser 5 jours.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $ecart = (int) $dateJour->diff($dateDebut)->format('%r%a');
    if ($ecart < 2) {
        afficherAccueil('R3 : La réservation doit commencer au moins 2 jours après la date du jour.', 'erreur', $saisie, $dateJourTexte);
        return;
    }

    $requeteDisponibilite = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0)
         FROM reservations
         WHERE statut = 'confirmee'
           AND date_debut <= :jour
           AND date_fin >= :jour"
    );

    for ($jour = $dateDebut; $jour <= $dateFin; $jour = $jour->modify('+1 day')) {
        $jourTexte = $jour->format('Y-m-d');
        $requeteDisponibilite->execute([':jour' => $jourTexte]);
        $dejaReserves = (int) $requeteDisponibilite->fetchColumn();

        if ($dejaReserves + $couverts > 120) {
            afficherAccueil(
                "R4 : Il ne reste pas assez de places le $jourTexte (maximum 120 couverts par jour).",
                'erreur',
                $saisie,
                $dateJourTexte
            );
            return;
        }
    }

    $montant = calculerMontant($couverts, $nombreJours, (int) $prixCouvert, $ecart);
    $insertion = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, date_annulation, remboursement)
         VALUES
            (:client, :menu, :couverts, :date_debut, :date_fin, :montant, 'confirmee', :date_reservation, NULL, 0)"
    );
    $insertion->execute([
        ':client' => $client,
        ':menu' => $menu,
        ':couverts' => $couverts,
        ':date_debut' => $dateDebut->format('Y-m-d'),
        ':date_fin' => $dateFin->format('Y-m-d'),
        ':montant' => $montant,
        ':date_reservation' => $dateJour->format('Y-m-d'),
    ]);

    $montantFormate = number_format($montant, 0, ',', ' ');
    afficherAccueil("Réservation confirmée. Montant : $montantFormate Ar.", 'succes', [], $dateJourTexte);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $donnees = is_array($donnees) ? $donnees : [];
    $dateJourTexte = texteFormulaire($donnees, 'date_jour');

    if (preg_match('/\A[1-9][0-9]*\z/', $id) !== 1) {
        afficherAccueil('R8 : Le numéro de réservation est inconnu.', 'erreur', [], $dateJourTexte);
        return;
    }

    $pdo = Database::connexion();
    $requeteReservation = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $requeteReservation->execute([':id' => $id]);
    $reservation = $requeteReservation->fetch();

    if ($reservation === false) {
        afficherAccueil('R8 : Le numéro de réservation est inconnu.', 'erreur', [], $dateJourTexte);
        return;
    }

    if ($reservation['statut'] === 'annulee') {
        afficherAccueil('R8 : Cette réservation est déjà annulée.', 'erreur', [], $dateJourTexte);
        return;
    }

    $dateJour = dateIso($dateJourTexte);
    $dateDebut = dateIso((string) $reservation['date_debut']);
    if ($dateJour === null || $dateDebut === null) {
        afficherAccueil('R8 : La date du jour doit être au format AAAA-MM-JJ.', 'erreur', [], $dateJourTexte);
        return;
    }

    $ecart = (int) $dateJour->diff($dateDebut)->format('%r%a');
    if ($ecart < 0) {
        afficherAccueil('R8 : Cette réservation a déjà commencé et ne peut plus être annulée.', 'erreur', [], $dateJourTexte);
        return;
    }

    $pourcentage = $ecart >= 7 ? 100 : ($ecart >= 3 ? 50 : 0);
    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

    $miseAJour = $pdo->prepare(
        "UPDATE reservations
         SET statut = 'annulee', date_annulation = :date_annulation, remboursement = :remboursement
         WHERE id = :id AND statut = 'confirmee'"
    );
    $miseAJour->execute([
        ':date_annulation' => $dateJour->format('Y-m-d'),
        ':remboursement' => $remboursement,
        ':id' => $id,
    ]);

    if ($miseAJour->rowCount() !== 1) {
        afficherAccueil('R8 : Cette réservation n’est plus confirmée.', 'erreur', [], $dateJourTexte);
        return;
    }

    $remboursementFormate = number_format($remboursement, 0, ',', ' ');
    afficherAccueil("Annulation acceptée. Remboursement : $remboursementFormate Ar.", 'succes', [], $dateJourTexte);
});

Flight::start();
