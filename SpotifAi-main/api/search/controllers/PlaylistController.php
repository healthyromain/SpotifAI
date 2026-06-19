<?php

/**
 * Classe PlaylistController
 *
 * Contrôleur de recherche pour les playlists.
 * Permet de :
 *  - rechercher des playlists par titre
 *  - trier les résultats alphabétiquement
 *  - retourner les playlists avec leur visibilité
 *
 * Utilisé dans le système de recherche globale.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class PlaylistController
{
    public static function search(string $q): array
    {
        try {
            $results = request_db(
                "SELECT id, title, user_id, description, cover_path, is_public, created_at FROM playlists WHERE title LIKE ?",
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
