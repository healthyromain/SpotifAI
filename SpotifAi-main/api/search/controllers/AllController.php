<?php

/**
 * Classe AllController
 *
 * Contrôleur de recherche globale multi-types.
 * Permet de :
 *  - rechercher simultanément dans tous les types de contenu
 *  - combiner tracks, albums, artistes, playlists, podcasts, épisodes
 *  - tagger chaque résultat avec son type
 *  - retourner un tableau unifié de résultats
 *
 * Point d'entrée principal pour la recherche universelle.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class AllController
{
    public static function search(string $q): array
    {
        $all_results = [];
        $like = "%{$q}%";
        try {
            $tracks = request_db(
                "SELECT *, 'track' AS type FROM tracks WHERE title LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $tracks ?? []);

            $albums = request_db(
                "SELECT *, 'album' AS type FROM albums WHERE title LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $albums ?? []);

            $artists = request_db(
                "SELECT *, 'users' AS type FROM users WHERE nom LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $artists ?? []);

            $playlists = request_db(
                "SELECT *, 'playlist' AS type FROM playlists WHERE title LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $playlists ?? []);

            $podcasts = request_db(
                "SELECT *, 'podcast' AS type FROM podcasts WHERE title LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $podcasts ?? []);

            $episodes = request_db(
                "SELECT *, 'episode' AS type FROM episodes WHERE title LIKE ?",
                [$like],
                false
            );
            $all_results = array_merge($all_results, $episodes ?? []);

            usort($all_results, function ($a, $b) {
                $key_a = isset($a['title']) ? $a['title'] : ($a['name'] ?? '');
                $key_b = isset($b['title']) ? $b['title'] : ($b['name'] ?? '');
                return strcasecmp($key_a, $key_b);
            });
        } catch (PDOException $e) {
            throw $e;
        }

        return $all_results;
    }
}
