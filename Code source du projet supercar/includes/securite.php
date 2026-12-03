<?php
// ============================================================
//  includes/securite.php
//  Les fonctions utilitaires utilisées partout dans le site :
//    - e()            : prépare une valeur avant de l'afficher dans la page
//    - upload_image() : enregistre une image envoyée par un formulaire
// ============================================================

// e() = "échapper". On l'utilise pour afficher toute donnée qui vient
// de la base ou de l'utilisateur. htmlspecialchars transforme les
// caractères spéciaux (< > " ') en texte : la page s'affiche correctement
// même si une donnée contient un guillemet ou un chevron.
function e($valeur)
{
    return htmlspecialchars($valeur, ENT_QUOTES);
}

// upload_image() enregistre une image envoyée via un <input type="file">.
//   $fichier = la case de $_FILES (exemple : $_FILES['image'])
//   $dossier = où ranger l'image (exemple : 'Images-Index/')
// Renvoie le chemin à stocker en base, ou null si aucun fichier n'a été envoyé.
function upload_image($fichier, $dossier)
{
    // Aucun fichier envoyé
    if (empty($fichier['name'])) {
        return null;
    }

    // On récupère l'extension du fichier (jpg, png...).
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

    // On invente un nom unique pour ne pas écraser une image existante.
    $nom = uniqid() . '.' . $ext;

    // Chemin réel où enregistrer le fichier. Ce fichier est dans includes/,
    // et les images sont servies depuis le dossier public (supercar/).
    $chemin = __DIR__ . '/../supercar/' . $dossier . $nom;

    // PHP dépose d'abord le fichier envoyé dans un dossier TEMPORAIRE, qui est
    // vidé à la fin de la requête. move_uploaded_file() le déplace vers sa
    // destination définitive : sans elle, l'image serait perdue.
    move_uploaded_file($fichier['tmp_name'], $chemin);

    // On renvoie le chemin relatif (celui qu'on met en base et dans le src).
    return $dossier . $nom;
}
