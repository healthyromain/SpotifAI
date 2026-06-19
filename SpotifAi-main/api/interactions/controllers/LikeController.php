<?php

/**
 * Classe LikeController
 *
 * Gère les likes sur les playlists et tracks.
 * Permet de :
 *  - liker/unliker des playlists et tracks
 *  - récupérer tous les contenus likés par l'utilisateur
 *  - vérifier si un contenu est liké
 *  - afficher les informations complètes des contenus likés
 *
 * Authentification JWT requise pour toutes les actions.
 */

require_once __DIR__ . '/../utils/InteractionHelper.php';

class LikeController
{
    private $pdo;
    private $helper;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
        $this->helper = new InteractionHelper($this->pdo);
    }

    /**
     * GET /api/interactions/likes
     * Récupère les playlists et tracks likés
     */
    public function index()
    {
        try {
            $userId = $this->helper->validateAuth();

            // Récupérer likes playlists ET tracks
            $sql = "
                -- Playlists likées
                SELECT 
                    'playlist' AS type,
                    p.id AS id,
                    p.name AS name,
                    p.description,
                    p.cover_image,
                    u.username AS creator_name,
                    pl.created_at AS liked_at
                FROM playlist_likes AS pl
                JOIN playlists AS p ON pl.playlist_id = p.id
                JOIN users AS u ON p.user_id = u.id
                WHERE pl.user_id = :user_id1
                
                UNION ALL
                
                -- Tracks likés
                SELECT 
                    'track' AS type,
                    t.id AS id,
                    t.title AS name,
                    NULL AS description,
                    al.cover_image,
                    a.name AS creator_name,
                    tl.created_at AS liked_at
                FROM track_likes AS tl
                JOIN tracks AS t ON tl.track_id = t.id
                JOIN artists AS a ON t.artist_id = a.id
                LEFT JOIN albums AS al ON t.album_id = al.id
                WHERE tl.user_id = :user_id2
                
                ORDER BY liked_at DESC
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id1', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id2', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Formater les likes
            $likes = [];
            foreach ($results as $row) {
                $likes[] = [
                    'type' => $row['type'],
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'cover_image' => $row['cover_image'],
                    'creator_name' => $row['creator_name'],
                    'liked_at' => $row['liked_at']
                ];
            }

            if (empty($likes)) {
                ApiResponseInteractions::success([], 'Aucun like trouvé');
            } else {
                ApiResponseInteractions::success($likes, count($likes) . ' like(s) récupéré(s)');
            }
        } catch (Exception $e) {
            error_log('Erreur lors de la récupération des likes: ' . $e->getMessage());

            if ($e->getCode() === 401) {
                ApiResponseInteractions::unauthorized($e->getMessage());
            } else {
                ApiResponseInteractions::error('Erreur lors de la récupération des likes', [], 500);
            }
        }
    }

    /**
     * POST /api/interactions/likes
     * Like une playlist ou un track et la stocke
     * Body: { "content_type": "playlist|track", "content_id": 123 }
     */
    public function store()
    {
        try {
            $userId = $this->helper->validateAuth();

            $data = $this->helper->validateJsonInput(['content_type', 'content_id']);

            $contentType = $data['content_type'];
            $contentId = (int)$data['content_id'];

            // Valider le type de contenu
            if (!in_array($contentType, ['playlist', 'track'])) {
                throw new Exception('content_type doit être "playlist" ou "track"', 400);
            }

            if ($contentId <= 0) {
                throw new Exception('content_id doit être un entier positif', 400);
            }

            // Vérifier que le contenu existe
            if ($contentType === 'playlist') {
                $this->helper->checkPlaylistExists($contentId);
            } else {
                $this->helper->checkContentExists('track', $contentId);
            }

            // Vérifier qu'on ne l'a pas déjà liké
            $this->helper->checkLikeNotExists($userId, $contentId, $contentType);

            // Insérer le like selon le type
            if ($contentType === 'playlist') {
                $sql = "INSERT INTO playlist_likes (user_id, playlist_id) VALUES (:user_id, :content_id)";
            } else {
                $sql = "INSERT INTO track_likes (user_id, track_id) VALUES (:user_id, :content_id)";
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':content_id', $contentId, PDO::PARAM_INT);
            $stmt->execute();

            $likeId = $this->pdo->lastInsertId();

            ApiResponseInteractions::created([
                'like_id' => (int)$likeId,
                'content_type' => $contentType,
                'content_id' => $contentId
            ], 'Like ajouté avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors du like: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404, 409])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors du like', [], 500);
            }
        }
    }

    /**
     * DELETE /api/interactions/likes/{contentId}
     * Unlike une playlist ou un track
     * Query param: ?type=playlist|track
     */
    public function destroy($contentId)
    {
        try {
            $userId = $this->helper->validateAuth();

            $contentId = (int)$contentId;
            $contentType = $_GET['type'] ?? null;

            if ($contentId <= 0) {
                throw new Exception('ID du contenu invalide', 400);
            }

            if (!$contentType || !in_array($contentType, ['playlist', 'track'])) {
                throw new Exception('Le paramètre "type" est requis et doit être "playlist" ou "track"', 400);
            }

            // Vérifier que le like existe
            if ($contentType === 'playlist') {
                $checkSql = "SELECT id FROM playlist_likes WHERE playlist_id = :content_id AND user_id = :user_id";
                $deleteSql = "DELETE FROM playlist_likes WHERE playlist_id = :content_id AND user_id = :user_id";
            } else {
                $checkSql = "SELECT id FROM track_likes WHERE track_id = :content_id AND user_id = :user_id";
                $deleteSql = "DELETE FROM track_likes WHERE track_id = :content_id AND user_id = :user_id";
            }

            $stmt = $this->pdo->prepare($checkSql);
            $stmt->bindParam(':content_id', $contentId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                throw new Exception('Vous n\'avez pas liké ce contenu', 404);
            }

            // Supprimer le like
            $stmt = $this->pdo->prepare($deleteSql);
            $stmt->bindParam(':content_id', $contentId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            ApiResponseInteractions::success(null, 'Like retiré avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors du retrait du like: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors du retrait du like', [], 500);
            }
        }
    }
}
