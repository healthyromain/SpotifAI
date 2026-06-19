<?php

/**
 * Classe FavoriteController
 *
 * Gère les favoris de l'utilisateur (tracks et épisodes).
 * Permet de :
 *  - ajouter/retirer des contenus en favoris
 *  - récupérer tous les favoris avec détails complets
 *  - supporter tracks musicaux et épisodes de podcasts
 *  - afficher les métadonnées (artiste, album, durée)
 *
 * Différent des likes, permet une organisation personnelle.
 */

require_once __DIR__ . '/../utils/InteractionHelper.php';

class FavoriteController
{
    private $pdo;
    private $helper;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
        $this->helper = new InteractionHelper($this->pdo);
    }

    // GET /api/interactions/favorites
    public function index()
    {
        try {
            $userId = $this->helper->validateAuth();
            $sql = "
                -- Favoris de musique
                SELECT 
                    f.id as favorite_id,
                    f.created_at as added_at,
                    'track' as content_type,
                    t.id as content_id,
                    t.title as content_title,
                    t.duration,
                    t.file_path,
                    a.id as artist_id,
                    a.name as artist_name,
                    al.id as album_id,
                    al.title as album_title,
                    al.cover_image,
                    NULL as podcast_id,
                    NULL as podcast_title,
                    NULL as episode_number,
                    NULL as season_number
                FROM user_favorites f
                JOIN tracks t ON f.track_id = t.id
                JOIN artists a ON t.artist_id = a.id
                LEFT JOIN albums al ON t.album_id = al.id
                WHERE f.user_id = :user_id1 AND f.track_id IS NOT NULL
                
                UNION ALL
                
                -- Favoris épisodes
                SELECT 
                    f.id as favorite_id,
                    f.created_at as added_at,
                    'episode' as content_type,
                    e.id as content_id,
                    e.title as content_title,
                    e.duration,
                    e.file_path,
                    NULL as artist_id,
                    NULL as artist_name,
                    NULL as album_id,
                    NULL as album_title,
                    NULL as cover_image,
                    p.id as podcast_id,
                    p.title as podcast_title,
                    e.episode_number,
                    e.season_number
                FROM user_favorites f
                JOIN episodes e ON f.episode_id = e.id
                JOIN podcasts p ON e.podcast_id = p.id
                WHERE f.user_id = :user_id2 AND f.episode_id IS NOT NULL
                
                ORDER BY added_at DESC
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id1', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id2', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Formater les favoris selon leur type (track/episode)
            $favorites = [];
            foreach ($results as $row) {
                $favoriteItem = [
                    'favorite_id' => (int)$row['favorite_id'],
                    'added_at' => $row['added_at'],
                    'content_type' => $row['content_type']
                ];

                if ($row['content_type'] === 'track') {
                    $favoriteItem['track'] = [
                        'id' => (int)$row['content_id'],
                        'title' => $row['content_title'],
                        'duration' => (int)$row['duration'],
                        'file_path' => $row['file_path'],
                        'artist' => [
                            'id' => (int)$row['artist_id'],
                            'name' => $row['artist_name']
                        ],
                        'album' => [
                            'id' => $row['album_id'] ? (int)$row['album_id'] : null,
                            'title' => $row['album_title'],
                            'cover_image' => $row['cover_image']
                        ]
                    ];
                } else {
                    $favoriteItem['episode'] = [
                        'id' => (int)$row['content_id'],
                        'title' => $row['content_title'],
                        'duration' => (int)$row['duration'],
                        'file_path' => $row['file_path'],
                        'episode_number' => $row['episode_number'] ? (int)$row['episode_number'] : null,
                        'season_number' => $row['season_number'] ? (int)$row['season_number'] : null,
                        'podcast' => [
                            'id' => (int)$row['podcast_id'],
                            'title' => $row['podcast_title']
                        ]
                    ];
                }

                $favorites[] = $favoriteItem;
            }

            if (empty($favorites)) {
                ApiResponseInteractions::success([], 'Aucun favori trouvé');
            } else {
                ApiResponseInteractions::success($favorites, count($favorites) . ' favori(s) récupéré(s) avec succès');
            }
        } catch (Exception $e) {
            error_log('Erreur lors de la récupération des favoris: ' . $e->getMessage());

            if ($e->getCode() === 401) {
                ApiResponseInteractions::unauthorized($e->getMessage());
            } else {
                ApiResponseInteractions::error('Erreur lors de la récupération des favoris', [], 500);
            }
        }
    }

    /**
     * POST /api/interactions/favorites
     * Ajoute un track ou épisode aux favoris
     */
    public function store()
    {
        try {
            $userId = $this->helper->validateAuth();

            $data = $this->helper->validateJsonInput(['content_type', 'content_id']);

            $contentType = $data['content_type'];
            $contentId = (int)$data['content_id'];

            if (!in_array($contentType, ['track', 'episode'])) {
                throw new Exception('content_type doit être "track" ou "episode"', 400);
            }

            if ($contentId <= 0) {
                throw new Exception('content_id doit être un entier positif', 400);
            }

            $this->helper->checkContentExists($contentType, $contentId);
            $this->helper->checkFavoriteNotExists($userId, $contentType, $contentId);

            $trackId = $contentType === 'track' ? $contentId : null;
            $episodeId = $contentType === 'episode' ? $contentId : null;

            $sql = "INSERT INTO user_favorites (user_id, track_id, episode_id) VALUES (:user_id, :track_id, :episode_id)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':track_id', $trackId, PDO::PARAM_INT);
            $stmt->bindParam(':episode_id', $episodeId, PDO::PARAM_INT);
            $stmt->execute();

            $favoriteId = $this->pdo->lastInsertId();

            ApiResponseInteractions::created([
                'favorite_id' => (int)$favoriteId,
                'content_type' => $contentType,
                'content_id' => $contentId
            ], 'Favori ajouté avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors de l\'ajout du favori: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404, 409])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors de l\'ajout du favori', [], 500);
            }
        }
    }

    /**
     * DELETE /api/interactions/favorites/{favoriteId}
     * Supprime un favori
     */
    public function destroy($favoriteId)
    {
        try {
            $userId = $this->helper->validateAuth();

            $favoriteId = (int)$favoriteId;

            if ($favoriteId <= 0) {
                throw new Exception('ID du favori invalide', 400);
            }

            // Vérifier que le favori appartient à l'utilisateur
            $sql = "SELECT id FROM user_favorites WHERE id = :favorite_id AND user_id = :user_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':favorite_id', $favoriteId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                throw new Exception('Favori non trouvé ou accès refusé', 404);
            }

            $sql = "DELETE FROM user_favorites WHERE id = :favorite_id AND user_id = :user_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':favorite_id', $favoriteId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            ApiResponseInteractions::success(null, 'Favori supprimé avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors de la suppression du favori: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors de la suppression du favori', [], 500);
            }
        }
    }
}
