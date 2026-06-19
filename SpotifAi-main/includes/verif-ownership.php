<?php
// includes/verify-ownership.php
// Fonctionnalité : Vérifier la propriété d'une piste
header('Content-Type: application/json');
require_once 'db.php';
require_once 'request.php';

/**
 * Vérifie si un utilisateur est admin
 */
function is_admin($user_id, $pdo)
{
    $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    return $user && $user['is_admin'] == 1;
}

/**
 * Vérifie si un utilisateur est admin ou propriétaire de l'entité
 */
function can_modify($user_id, $entity_type, $entity_id, $pdo)
{
    // Les admins peuvent tout modifier
    if (is_admin($user_id, $pdo)) {
        return true;
    }
    
    // Sinon, vérifier la propriété
    return verify_ownership($user_id, $entity_type, $entity_id, $pdo);
}

function verify_ownership($user_id, $entity_type, $entity_id, $pdo)
{
    switch ($entity_type) {
        case 'episode':
            // Vérifier le créateur principal de l'épisode
            $stmt = $pdo->prepare('SELECT podcast_id FROM episodes WHERE episode_id = ?');
            $stmt->execute([$entity_id]);
            $episode = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$episode) return false;

            $stmt = $pdo->prepare('SELECT creator_id FROM podcasts WHERE podcast_id = ?');
            $stmt->execute([$episode['podcast_id']]);
            $podcast = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$podcast) return false;

            $stmt = $pdo->prepare('SELECT user_id FROM podcast_creators WHERE creator_id = ?');
            $stmt->execute([$podcast['creator_id']]);
            $creator_user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $creator_user && $creator_user['user_id'] == $user_id;

        case 'track':
            // Vérifier l'artiste lié à la piste
            $stmt = $pdo->prepare('SELECT artist_id 
                                   FROM music_artist_performs_track 
                                   WHERE track_id = ? AND role = "Performer" LIMIT 1');
            $stmt->execute([$entity_id]);
            $artist = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$artist) return false;

            $stmt = $pdo->prepare('SELECT user_id FROM music_artists WHERE artist_id = ?');
            $stmt->execute([$artist['artist_id']]);
            $artist_user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $artist_user && $artist_user['user_id'] == $user_id;

        case 'album':
            // Vérifier l'artiste propriétaire de l'album
            $stmt = $pdo->prepare('SELECT artist_id FROM albums WHERE album_id = ?');
            $stmt->execute([$entity_id]);
            $album = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$album) return false;

            $stmt = $pdo->prepare('SELECT user_id FROM music_artists WHERE artist_id = ?');
            $stmt->execute([$album['artist_id']]);
            $artist_user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $artist_user && $artist_user['user_id'] == $user_id;

        case 'playlist':
            // Vérifier l'utilisateur propriétaire de la playlist
            $stmt = $pdo->prepare('SELECT user_id FROM playlists WHERE playlist_id = ?');
            $stmt->execute([$entity_id]);
            $playlist = $stmt->fetch(PDO::FETCH_ASSOC);
            return $playlist && $playlist['user_id'] == $user_id;

        case 'podcast':
            // Vérifier le créateur principal du podcast
            $stmt = $pdo->prepare('SELECT creator_id FROM podcasts WHERE podcast_id = ?');
            $stmt->execute([$entity_id]);
            $podcast = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$podcast) return false;

            $stmt = $pdo->prepare('SELECT user_id FROM podcast_creators WHERE creator_id = ?');
            $stmt->execute([$podcast['creator_id']]);
            $creator_user = $stmt->fetch(PDO::FETCH_ASSOC);
            return $creator_user && $creator_user['user_id'] == $user_id;

        default:
            // Type non supporté
            return false;
    }
}
