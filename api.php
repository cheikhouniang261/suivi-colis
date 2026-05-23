<?php
// =========================================
// api.php — Fichier PHP qui gère les données
// =========================================
// Ce fichier fait deux choses :
//   1. Lire les colis depuis colis.json  (quand on demande la liste)
//   2. Ajouter un colis dans colis.json  (quand on envoie le formulaire)
// =========================================

// On dit au navigateur que la réponse est du texte JSON
header('Content-Type: application/json; charset=utf-8');

// Nom du fichier où on stocke les colis
$fichier = 'colis.json';

// ── Quelle action veut-on faire ? ─────────────────────────────
// L'URL contiendra ?action=liste  OU  ?action=ajouter
$action = $_GET['action'] ?? ''; // Si rien, chaîne vide

// =========================================
// ACTION 1 : Lire et retourner la liste
// =========================================
if ($action === 'liste') {

    // Si le fichier n'existe pas encore, on retourne un tableau vide
    if (!file_exists($fichier)) {
        echo json_encode([]);
        exit;
    }

    // On lit le contenu du fichier
    $contenu = file_get_contents($fichier);

    // On convertit le JSON en tableau PHP
    $liste = json_decode($contenu, true);

    // Si le fichier était vide ou cassé, on utilise un tableau vide
    if (!is_array($liste)) {
        $liste = [];
    }

    // ── Recherche par numéro ou téléphone ──
    // L'URL peut contenir ?q=ce-que-tape-l-utilisateur
    $recherche = trim($_GET['q'] ?? '');

    if ($recherche !== '') {
        // On garde seulement les colis qui correspondent
        $resultats = [];
        foreach ($liste as $colis) {
            $dansNumero    = stripos($colis['numero'],    $recherche) !== false;
            $dansTelephone = stripos($colis['telephone'], $recherche) !== false;
            if ($dansNumero || $dansTelephone) {
                $resultats[] = $colis;
            }
        }
        $liste = $resultats;
    }

    // On envoie la liste en JSON au navigateur
    echo json_encode($liste);
    exit;
}

// =========================================
// ACTION 2 : Ajouter un nouveau colis
// =========================================
if ($action === 'ajouter' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // On récupère les données envoyées par le formulaire (format JSON)
    $donnees_brutes = file_get_contents('php://input');
    $donnees = json_decode($donnees_brutes, true);

    // ── Vérification : tous les champs doivent être remplis ──
    $champs_requis = ['numero', 'client', 'telephone', 'description', 'statut'];
    foreach ($champs_requis as $champ) {
        if (empty(trim($donnees[$champ] ?? ''))) {
            // On envoie une erreur si un champ est vide
            echo json_encode(['succes' => false, 'message' => 'Le champ ' . $champ . ' est obligatoire.']);
            exit;
        }
    }

    // ── Vérification : le statut doit être valide ──
    $statuts_autorises = ['En attente', 'En cours', 'Livré'];
    if (!in_array($donnees['statut'], $statuts_autorises)) {
        echo json_encode(['succes' => false, 'message' => 'Statut non valide.']);
        exit;
    }

    // ── Lecture de la liste existante ──
    if (file_exists($fichier)) {
        $contenu = file_get_contents($fichier);
        $liste = json_decode($contenu, true);
        if (!is_array($liste)) {
            $liste = [];
        }
    } else {
        $liste = [];
    }

    // ── Vérification : le numéro de suivi ne doit pas déjà exister ──
    foreach ($liste as $colis) {
        if (strtoupper($colis['numero']) === strtoupper(trim($donnees['numero']))) {
            echo json_encode(['succes' => false, 'message' => 'Ce numéro de suivi existe déjà.']);
            exit;
        }
    }

    // ── Création du nouveau colis ──
    $nouveau_colis = [
        'numero'      => strtoupper(trim($donnees['numero'])),
        'client'      => trim($donnees['client']),
        'telephone'   => trim($donnees['telephone']),
        'description' => trim($donnees['description']),
        'statut'      => $donnees['statut'],
        'date'        => date('d/m/Y H:i'), // Date et heure actuelles
    ];

    // On ajoute le nouveau colis à la liste
    $liste[] = $nouveau_colis;

    // On sauvegarde la liste dans le fichier JSON
    // JSON_UNESCAPED_UNICODE = les accents s'affichent correctement
    file_put_contents($fichier, json_encode($liste, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    // On confirme que tout s'est bien passé
    echo json_encode(['succes' => true, 'message' => 'Colis ajouté avec succès !']);
    exit;
}

// ── Si aucune action reconnue, on retourne une erreur ──
echo json_encode(['succes' => false, 'message' => 'Action inconnue.']);
?>