<?php

/**
 * Classe ArtistController
 *
 * Contrôleur de recherche pour les artistes et créateurs.
 * Permet de :
 *  - rechercher des artistes musicaux et podcasters par nom
 *  - combiner les résultats des deux types de créateurs
 *  - trier les résultats alphabétiquement
 *  - différencier les types via le champ 'type'
 *
 * Recherche unifiée pour tous les créateurs de contenu.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/sort.php';

class ArtistController
{
    public static function search(string $q): array
    {
        $result_for_artists = [];
        try {
            $podcast_creators = request_db(
                "SELECT id, name, bio, profile_image, created_at, 'podcast_creator' as type FROM podcast_creators WHERE name LIKE ?",
                ["%{$q}%"],
                true
            );

            $music_artists = request_db(
                "SELECT id, name, bio, profile_image, created_at, 'music_artist' as type FROM music_artists WHERE name LIKE ?",
                ["%{$q}%"],
                true
            );

            if (is_array($podcast_creators)) {
                $result_for_artists = array_merge($result_for_artists, $podcast_creators);
            }
            if (is_array($music_artists)) {
                $result_for_artists = array_merge($result_for_artists, $music_artists);
            }

            if ($result_for_artists) {
                $result_for_artists = sort_alpha($result_for_artists, 'name');
            }
        } catch (PDOException $e) {
            throw $e;
        }

        return $result_for_artists ?: [];
    }
}
