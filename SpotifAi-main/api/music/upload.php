<?php

/**
 * Point d'entrée de l'API Upload (Music)
 *
 * Gestionnaire d'upload de fichiers multimédia qui :
 *  - gère l'upload de fichiers audio (mp3, wav, ogg)
 *  - gère l'upload de covers/images (jpg, jpeg, png, gif)
 *  - valide les formats et extensions de fichiers
 *  - génère des noms uniques pour éviter les conflits
 *  - stocke les fichiers dans les répertoires appropriés
 *  - crée automatiquement les dossiers si nécessaire
 *
 * Fonctions disponibles :
 *  - uploadCover() - Upload d'images de couverture
 *  - uploadAudio() - Upload de fichiers audio
 *
 * Utilisé pour l'ajout de contenu musical par les utilisateurs.
 */

session_start();
require_once __DIR__ . '/../../includes/db.php';
$pdo = get_db_connection();

// Fonction utilitaire pour uploader une cover
function uploadCover($fileInputName = 'cover')
{
    $targetDir = __DIR__ . '/../../uploads/covers/';
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($ext, $allowedExts)) {
        return null;
    }
    $newName = uniqid('cover_', true) . '.' . $ext;
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetDir . $newName);
    return 'uploads/covers/' . $newName;
}

// Fonction utilitaire pour uploader un fichier audio
function uploadAudio($fileInputName = 'audio_file')
{
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $allowedExts = ['mp3', 'wav', 'ogg'];
    if (!in_array($ext, $allowedExts)) {
        return null;
    }
    $newName = uniqid('audio_', true) . '.' . $ext;
    $targetDir = __DIR__ . '/../../uploads/music/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
    move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetDir . $newName);
    return 'uploads/music/' . $newName;
}

// Headers JSON pour API
header('Content-Type: application/json; charset=UTF-8');

// Récupération des champs
$type        = $_POST['type'] ?? 'musique';
$title       = $_POST['title'] ?? null;
$artistName  = $_POST['artist_name'] ?? null;
$genre       = $_POST['genre'] ?? null;
$description = $_POST['description'] ?? null;

$coverPath = uploadCover('cover');
$filePath  = uploadAudio('audio_file');

if (!$title) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le titre est requis']);
    exit;
}
if (!$artistName) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le nom de l\'artiste est requis']);
    exit;
}
if (!$filePath) {
    $fileError = $_FILES['audio_file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $errorMessages = [
        UPLOAD_ERR_OK => 'Aucune erreur',
        UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la limite upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la limite MAX_FILE_SIZE du formulaire',
        UPLOAD_ERR_PARTIAL => 'Le fichier n\'a été que partiellement téléchargé',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier audio n\'a été téléchargé',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant',
        UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire le fichier sur le disque',
        UPLOAD_ERR_EXTENSION => 'Extension PHP a stoppé l\'upload'
    ];

    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Fichier audio requis: ' . ($errorMessages[$fileError] ?? 'Erreur inconnue'),
        'debug' => [
            'file_error_code' => $fileError,
            'allowed_types' => 'mp3, wav, ogg'
        ]
    ]);
    exit;
}

try {
    // Récupérer l'ID de l'utilisateur connecté
    $userId = $_SESSION['user']['user_id'] ?? null;
    
    if ($type === 'musique') {
        // Vérifier artiste
        $stmt = $pdo->prepare("SELECT artist_id FROM music_artists WHERE name = ?");
        $stmt->execute([$artistName]);
        $artistId = $stmt->fetchColumn();
        if (!$artistId) {
            $pdo->prepare("INSERT INTO music_artists (name, user_id) VALUES (?, ?)")->execute([$artistName, $userId]);
            $artistId = $pdo->lastInsertId();
        }

        // Créer album par défaut
        $pdo->prepare("INSERT INTO albums (title, artist_id, cover_url) VALUES (?, ?, ?)")
            ->execute([$title . " Single", $artistId, $coverPath]);
        $albumId = $pdo->lastInsertId();

        // Créer track avec user_id
        $pdo->prepare("INSERT INTO tracks (title, file_url, album_id, genre, user_id) VALUES (?, ?, ?, ?, ?)")
            ->execute([$title, $filePath, $albumId, $genre, $userId]);
        $trackId = $pdo->lastInsertId();

        // Relier artiste / track
        $pdo->prepare("INSERT INTO music_artist_performs_track (artist_id, track_id) VALUES (?, ?)")
            ->execute([$artistId, $trackId]);

        header("Location: /index.php?page=upload&success=musique");
        exit;
    } elseif ($type === 'podcast') {
        // Vérifier créateur
        $stmt = $pdo->prepare("SELECT creator_id FROM podcast_creators WHERE name = ?");
        $stmt->execute([$artistName]);
        $creatorId = $stmt->fetchColumn();
        if (!$creatorId) {
            $pdo->prepare("INSERT INTO podcast_creators (name, user_id) VALUES (?, ?)")->execute([$artistName, $userId]);
            $creatorId = $pdo->lastInsertId();
        }

        // Créer podcast
        $pdo->prepare("INSERT INTO podcasts (creator_id, title, description, cover_url) VALUES (?, ?, ?, ?)")
            ->execute([$creatorId, $title, $description, $coverPath]);
        $podcastId = $pdo->lastInsertId();

        // Créer épisode
        $pdo->prepare("INSERT INTO episodes (podcast_id, title, description, file_url, episode_number) VALUES (?, ?, ?, ?, ?)")
            ->execute([$podcastId, $title, $description, $filePath, 1]);
        $episodeId = $pdo->lastInsertId();

        // Relier créateur / épisode
        $pdo->prepare("INSERT INTO podcast_creator_creates_episode (creator_id, episode_id) VALUES (?, ?)")
            ->execute([$creatorId, $episodeId]);

        header("Location: /index.php?page=upload&success=podcast");
        exit;
    } else {
        header("Location: /index.php?page=upload&error=1");
        exit;
    }
} catch (Exception $e) {
    header("Location: /index.php?page=upload&error=1");
    exit;
}
