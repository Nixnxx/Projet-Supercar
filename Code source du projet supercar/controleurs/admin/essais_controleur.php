<?php
// ============================================================
//  controleurs/admin/essais_controleur.php  —  CONTRÔLEUR : demandes d'essai
//  Garde admin en premier. Appelé par ADMIN/admin_essais.php.
// ============================================================

require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/garde_admin.php';
require_once __DIR__ . '/menu_controleur.php';   // compteurs des pastilles du menu
require_once __DIR__ . '/../../modeles/admin/essai_modele.php';

$action = $_GET['action'] ?? '';
$id = intval($_GET['id'] ?? 0);
$succes = $_GET['succes'] ?? '';

// Pour afficher le statut en toutes lettres et avec la bonne couleur.
// Statut 1 (Confirmé) = voiture réservée → indisponible côté client.
// Statut 3 (Terminé)  = essai réalisé   → la voiture redevient disponible.
$statuts_labels = ['en_attente' => 'En attente', 'confirme' => 'Confirmé', 'refuse' => 'Refusé', 'termine' => 'Terminé'];
$statuts_class = ['en_attente' => 'badge-wait', 'confirme' => 'badge-ok', 'refuse' => 'badge-no', 'termine' => 'badge-done'];

// ---- Changement de statut (formulaire envoyé) ----
if (isset($_POST['set_statut'])) {
    $nid = intval($_POST['id_demande']);
    $stat = $_POST['statut'];
    $com = trim($_POST['commentaire']);
    // Le statut doit être l'un des 4 mots connus (en_attente, confirme, refuse, termine).
    if (isset($statuts_labels[$stat])) {
        maj_statut_essai($lienbd, $nid, $stat, $com);
    }
    header('Location: admin_essais.php?succes=update');
    exit();
}

// ---- Suppression (formulaire envoyé) ----
if (isset($_POST['supprimer'])) {
    $id_suppr = intval($_POST['id_suppr']);
    if ($id_suppr > 0) {
        supprimer_essai($lienbd, $id_suppr);
    }
    header('Location: admin_essais.php?succes=supprime');
    exit();
}

// ---- Données pour l'affichage ----
$filtre = $_GET['filtre'] ?? '';   // '' = toutes les demandes
$essais = get_essais_admin($lienbd, $filtre);

$detail = ($action === 'detail' && $id > 0) ? get_essai_detail($lienbd, $id) : null;

$titre_page = 'Admin — Essais';

require __DIR__ . '/../../vues/admin/essais_vue.php';
