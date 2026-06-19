<?php

/**
 * Classe AlbumController
 *
 * Contrôleur de recherche pour les albums.
 * Permet de :
 *  - rechercher des albums par titre
 *  - trier les résultats alphabétiquement
 *  - retourner les informations complètes des albums
 *
 * Utilisé dans le système de recherche globale.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class AlbumController
{
    public static function search(string $q): array
    {
        try {
            $results = request_db(
                "SELECT id, title, artist_id, release_date, cover_path, created_at FROM albums WHERE title LIKE ?",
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
