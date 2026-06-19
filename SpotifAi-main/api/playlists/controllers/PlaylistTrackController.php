<?php

/**
 * Classe PlaylistTrackController
 *
 * Gère les tracks au sein des playlists.
 * Permet de :
 *  - ajouter/retirer des tracks d'une playlist
 *  - réorganiser l'ordre des tracks (position)
 *  - lister les tracks d'une playlist
 *  - gérer les permissions d'accès (publique/privée)
 *
 * Respecte la propriété et la visibilité des playlists.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../utils/AdminHelper.php';

class PlaylistTrackController
{
    /**
     * GET /api/playlists/{id}/tracks - Récupérer les tracks d'une playlist
     */
    public static function index($playlist_id): array
    {
        // Récupérer l'ID utilisateur (optionnel pour les playlists publiques)
        $user_id = $_SERVER['HTTP_USER_ID'] ?? null;

        try {
            // Vérifier que la playlist existe et récupérer ses informations
            $playlist = request_db(
                "SELECT playlist_id, user_id, title, is_public, date_created FROM playlists WHERE playlist_id = ?",
                [$playlist_id],
                true
            );

            if (!$playlist) {
                throw new Exception('Playlist non trouvée', 404);
            }

            // Vérifier les permissions d'accès (admins peuvent accéder à tout)
            if (!$playlist['is_public'] && !AdminHelper::canModify($user_id, $playlist['user_id'])) {
                throw new Exception('Accès non autorisé à cette playlist privée', 403);
            }

            // Récupérer les pistes de la playlist
            $tracks = request_db(
                "SELECT pi.position, pi.track_id, t.title, t.duration, t.file_url, t.album_id, a.cover_url 
                 FROM playlist_items pi
                 JOIN tracks t ON pi.track_id = t.track_id
                 LEFT JOIN albums a ON a.album_id = t.album_id
                 WHERE pi.playlist_id = ?
                 ORDER BY pi.position ASC",
                [$playlist_id],
                false
            );

            return [
                'playlist' => [
                    'id' => $playlist['playlist_id'],
                    'title' => $playlist['title'],
                    'is_public' => (bool)$playlist['is_public'],
                    'created_at' => $playlist['date_created'],
                    'total_tracks' => count($tracks ?: [])
                ],
                'tracks' => $tracks ?: []
            ];
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * POST /api/playlists/{id}/tracks - Ajouter une track à la playlist
     */
    public static function add($playlist_id, $data, $user_id): array
    {
        // Récupérer les track IDs depuis les données
        $track_ids = $data['track_ids'] ?? ($data['track_id'] ? [$data['track_id']] : null);

        if (!$track_ids || !is_array($track_ids) || empty($track_ids)) {
            throw new InvalidArgumentException('Liste de pistes requise (track_id ou track_ids)');
        }

        try {
            $pdo = get_db_connection();

            // Vérifier que la playlist existe et appartient à l'utilisateur
            $playlist = request_db(
                "SELECT playlist_id, user_id FROM playlists WHERE playlist_id = ?",
                [$playlist_id],
                true
            );

            if (!$playlist) {
                throw new Exception('Playlist non trouvée', 404);
            }

            if (!AdminHelper::canModify($user_id, $playlist['user_id'])) {
                throw new Exception('Vous n\'êtes pas autorisé à modifier cette playlist', 403);
            }

            // Obtenir la prochaine position disponible
            $next_position_result = request_db(
                "SELECT COALESCE(MAX(position), 0) + 1 as next_position FROM playlist_items WHERE playlist_id = ?",
                [$playlist_id],
                true
            );
            $next_position = $next_position_result['next_position'] ?? 1;

            $pdo->beginTransaction();

            try {
                $added_tracks = [];
                $position = $next_position;

                foreach ($track_ids as $track_id) {
                    // Vérifier que la piste existe
                    $track = request_db(
                        "SELECT track_id, title FROM tracks WHERE track_id = ?",
                        [$track_id],
                        true
                    );

                    if (!$track) {
                        continue; // Ignorer les pistes inexistantes
                    }

                    // Vérifier si la piste n'est pas déjà dans la playlist
                    $exists = request_db(
                        "SELECT COUNT(*) as count FROM playlist_items WHERE playlist_id = ? AND track_id = ?",
                        [$playlist_id, $track_id],
                        true
                    );

                    if ($exists['count'] == 0) {
                        // Ajouter la piste à la playlist
                        request_db(
                            "INSERT INTO playlist_items (playlist_id, track_id, position) VALUES (?, ?, ?)",
                            [$playlist_id, $track_id, $position],
                            false
                        );

                        $added_tracks[] = [
                            'track_id' => $track_id,
                            'title' => $track['title'],
                            'position' => $position
                        ];

                        $position++;
                    }
                }

                $pdo->commit();

                return [
                    'added_tracks' => $added_tracks,
                    'total_added' => count($added_tracks)
                ];
            } catch (Exception $e) {
                $pdo->rollback();
                throw $e;
            }
        } catch (PDOException $e) {
            throw $e;
        }
    }

    /**
     * DELETE /api/playlists/{id}/tracks/{trackId} - Retirer une track
     */
    public static function remove($playlistId, $trackId, $userId)
    {
        require_once __DIR__ . '/../utils/ApiResponse.php';

        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id FROM playlists WHERE playlist_id = ?",
            [$playlistId],
            true
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
        }

        if (!AdminHelper::canModify($userId, $playlist['user_id'])) {
            ApiResponsePlaylists::forbidden('Accès refusé');
        }

        try {
            request_db(
                "DELETE FROM playlist_items WHERE playlist_id = ? AND track_id = ?",
                [$playlistId, $trackId],
                true
            );

            ApiResponsePlaylists::success(['message' => 'Track retirée avec succès']);
        } catch (Exception $e) {
            error_log('PlaylistTrackController::remove Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la suppression');
        }
    }

    /**
     * PUT /api/playlists/{id}/tracks/reorder - Réorganiser les tracks
     */
    public static function reorder($playlistId, $tracks, $userId): array
    {
        require_once __DIR__ . '/../utils/ApiResponse.php';

        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id FROM playlists WHERE playlist_id = ?",
            [$playlistId],
            false
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
            return [];
        }

        if (!AdminHelper::canModify($userId, $playlist['user_id'])) {
            ApiResponsePlaylists::forbidden('Accès refusé');
            return [];
        }

        if (!is_array($tracks) || empty($tracks)) {
            ApiResponsePlaylists::badRequest('Liste de tracks invalide');
            return [];
        }

        try {
            $pdo = get_db_connection();
            $pdo->beginTransaction();

            $position = 1;
            foreach ($tracks as $trackId) {
                request_db(
                    "UPDATE playlist_items SET position = ? WHERE playlist_id = ? AND track_id = ?",
                    [$position, $playlistId, $trackId],
                    false
                );
                $position++;
            }

            $pdo->commit();

            return ['message' => 'Ordre mis à jour avec succès'];
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('PlaylistTrackController::reorder Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors du réordonnancement');
            return [];
        }
    }
}
