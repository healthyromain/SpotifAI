<?php

/**
 * Classe PodcastController
 *
 * Contrôleur de recherche pour les podcasts.
 * Permet de :
 *  - rechercher des podcasts par titre
 *  - trier les résultats alphabétiquement
 *  - retourner les informations complètes des podcasts
 *
 * Utilisé dans le système de recherche globale.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class PodcastController
{
    public static function search(string $q): array
    {
        try {
            $results = request_db(
                "SELECT id, title, creator_id, description, cover_path, created_at FROM podcasts WHERE title LIKE ?",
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
