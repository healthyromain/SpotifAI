<?php

/**
 * Classe MusicController
 *
 * Contrôleur de recherche pour les morceaux de musique.
 * Permet de :
 *  - rechercher des tracks par titre
 *  - trier les résultats alphabétiquement
 *  - retourner les informations complètes des tracks
 *
 * Utilisé dans le système de recherche globale.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class MusicController
{
    public static function search(string $q): array
    {
        $results = [];
        try {
            $results = request_db(
                "SELECT id, title, artist_id, album_id, duration, file_path, play_count, created_at FROM tracks WHERE title LIKE ?",
                ["%{$q}%"],
                true
            );

            if ($results) {
                $results = sort_alpha($results, 'title');
            }
        } catch (PDOException $e) {
            throw $e;
        }

        return $results ?: [];
    }
}
