<?php
// ============================================================
//  modeles/admin/essai_modele.php  —  MODÈLE ADMIN : demandes d'essai
//  Réservé au back-office : lister, filtrer, consulter le détail,
//  changer le statut et supprimer les demandes.
//
//  Règles d'écriture : voir l'en-tête de modeles/voiture_modele.php.
// ============================================================

// Liste des demandes (avec infos client et voiture).
// $filtre = '' : toutes ; sinon on filtre sur le statut.
function get_essais_admin($lienbd, $filtre = '') {
    if ($filtre !== '') {
        $sql = "SELECT d.*, v.model, c.nom, c.prenom, c.email, c.telephone
                FROM demandeessai d
                JOIN voiture v ON v.id_voiture = d.id_voiture
                JOIN client  c ON c.id_client  = d.id_client
                WHERE d.statut = ?
                ORDER BY d.id_demande DESC";
        $stmt = mysqli_prepare($lienbd, $sql);
        mysqli_stmt_bind_param($stmt, "s", $filtre);
    } else {
        $sql = "SELECT d.*, v.model, c.nom, c.prenom, c.email, c.telephone
                FROM demandeessai d
                JOIN voiture v ON v.id_voiture = d.id_voiture
                JOIN client  c ON c.id_client  = d.id_client
                ORDER BY d.id_demande DESC";
        $stmt = mysqli_prepare($lienbd, $sql);
    }
    mysqli_stmt_execute($stmt);
    $liste = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    return $liste ?: [];
}

// Les dernières demandes (tableau de bord).
function get_derniers_essais($lienbd, $limite = 5) {
    $sql = "SELECT d.*, v.model, c.nom, c.prenom
            FROM demandeessai d
            JOIN voiture v ON v.id_voiture = d.id_voiture
            JOIN client  c ON c.id_client  = d.id_client
            ORDER BY d.id_demande DESC LIMIT ?";
    $stmt = mysqli_prepare($lienbd, $sql);
    mysqli_stmt_bind_param($stmt, "i", $limite);
    mysqli_stmt_execute($stmt);
    $liste = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    return $liste ?: [];
}

// Détail d'une demande.
function get_essai_detail($lienbd, $id) {
    $sql = "SELECT d.*, v.model, c.nom, c.prenom, c.email, c.telephone
            FROM demandeessai d
            JOIN voiture v ON v.id_voiture = d.id_voiture
            JOIN client  c ON c.id_client  = d.id_client
            WHERE d.id_demande = ?";
    $stmt = mysqli_prepare($lienbd, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    return $ligne ?: null;
}

// Statistiques : total et nombre en attente.
function get_stats_essais($lienbd) {
    $sql = "SELECT COUNT(*) total, SUM(statut = 'en_attente') en_attente FROM demandeessai";
    $res = mysqli_query($lienbd, $sql);
    return mysqli_fetch_assoc($res);
}

// Change le statut et le commentaire d'une demande.
// La procédure stockée maj_statut_essai met aussi à jour voiture.disponible.
function maj_statut_essai($lienbd, $id, $statut, $commentaire) {
    $stmt = mysqli_prepare($lienbd, "CALL maj_statut_essai(?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $id, $statut, $commentaire);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Supprime une demande d'essai.
// Une fois la demande supprimée, la voiture redevient disponible s'il ne
// reste plus AUCUN essai confirmé pour elle (sinon elle resterait bloquée
// indéfiniment). On se base sur ce qui reste en base, pas sur le statut de
// la demande supprimée.
function supprimer_essai($lienbd, $id) {
    // On note la voiture concernée AVANT de supprimer la demande.
    $sql = "SELECT id_voiture FROM demandeessai WHERE id_demande = ?";
    $stmt = mysqli_prepare($lienbd, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $demande = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    $sql = "DELETE FROM demandeessai WHERE id_demande = ?";
    $stmt = mysqli_prepare($lienbd, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    if ($demande) {
        // Combien d'essais confirmés reste-t-il pour cette voiture ?
        $sql = "SELECT COUNT(*) AS nb FROM demandeessai WHERE id_voiture = ? AND statut = 'confirme'";
        $stmt = mysqli_prepare($lienbd, $sql);
        mysqli_stmt_bind_param($stmt, "i", $demande['id_voiture']);
        mysqli_stmt_execute($stmt);
        $ligne = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // Aucun : la voiture est de nouveau disponible.
        if ((int) $ligne['nb'] === 0) {
            $sql = "UPDATE voiture SET disponible = 1 WHERE id_voiture = ?";
            $stmt = mysqli_prepare($lienbd, $sql);
            mysqli_stmt_bind_param($stmt, "i", $demande['id_voiture']);
            mysqli_stmt_execute($stmt);
        }
    }
}