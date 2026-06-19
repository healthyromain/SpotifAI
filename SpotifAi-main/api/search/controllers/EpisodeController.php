<?php

/**
 * Classe EpisodeController
 *
 * Contrôleur de recherche pour les épisodes de podcasts.
 * Permet de :
 *  - rechercher des épisodes par titre
 *  - trier les résultats alphabétiquement
 *  - retourner les informations complètes des épisodes
 *
 * Utilisé dans le système de recherche globale.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class EpisodeController
{
    public static function search(string $q): array
    {
        try {
            $results = request_db(
                "SELECT id, title, podcast_id, description, duration, file_path, published_at FROM episodes WHERE title LIKE ?",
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
