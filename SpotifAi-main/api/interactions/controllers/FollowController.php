<?php

/**
 * Classe FollowController
 *
 * Gère les abonnements aux artistes et créateurs de podcasts.
 * Permet de :
 *  - suivre/unfollow des artistes musicaux
 *  - suivre/unfollow des créateurs de podcasts
 *  - lister tous les abonnements de l'utilisateur
 *  - vérifier le statut de suivi d'un créateur
 *
 * Centralise les relations utilisateur-créateur.
 */

require_once __DIR__ . '/../utils/InteractionHelper.php';

class FollowController
{
    private $pdo;
    private $helper;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
        $this->helper = new InteractionHelper($this->pdo);
    }

    // GET /api/interactions/follows
    public function index()
    {
        try {
            $userId = $this->helper->validateAuth();
            $sql = "
                -- Artistes musicaux suivis
                SELECT 
                    'artist' AS type,
                    artist.id AS id,
                    artist.name AS name,
                    artist.bio,
                    artist.profile_image,
                    ufma.followed_at AS followed_at
                FROM user_follows_music_artist AS ufma
                JOIN music_artists AS artist ON ufma.music_artist_id = artist.id
                WHERE ufma.user_id = :user_id1
                
                UNION ALL
                
                -- Créateurs podcasts
                SELECT 
                    'podcast_creator' AS type,
                    creator.id AS id,
                    creator.name AS name,
                    creator.bio,
                    creator.profile_image,
                    ufpc.followed_at AS followed_at
                FROM user_follows_podcast_creator AS ufpc
                JOIN podcast_creators AS creator ON ufpc.podcast_creator_id = creator.id
                WHERE ufpc.user_id = :user_id2
                
                ORDER BY followed_at DESC
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id1', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id2', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $follows = [];
            foreach ($results as $row) {
                $follows[] = [
                    'type' => $row['type'],
                    'id' => (int)$row['id'],
                    'name' => $row['name'],
                    'bio' => $row['bio'],
                    'profile_image' => $row['profile_image'],
                    'followed_at' => $row['followed_at']
                ];
            }

            if (empty($follows)) {
                ApiResponseInteractions::success([], 'Aucun artiste ou créateur suivi');
            } else {
                ApiResponseInteractions::success($follows, count($follows) . ' artiste(s)/créateur(s) suivi(s) récupéré(s)');
            }
        } catch (Exception $e) {
            error_log('Erreur lors de la récupération des follows: ' . $e->getMessage());

            if ($e->getCode() === 401) {
                ApiResponseInteractions::unauthorized($e->getMessage());
            } else {
                ApiResponseInteractions::error('Erreur lors de la récupération des follows', [], 500);
            }
        }
    }

    /**
     * POST /api/interactions/follows
     * Suit un artiste ou créateur
     * Body: { "artist_type": "music|podcast", "artist_id": 123 }
     */
    public function store()
    {
        try {
            $userId = $this->helper->validateAuth();

            $data = $this->helper->validateJsonInput(['artist_type', 'artist_id']);

            $artistType = $data['artist_type'];
            $artistId = (int)$data['artist_id'];

            // Valider le type d'artiste
            if (!in_array($artistType, ['music', 'podcast'])) {
                throw new Exception('artist_type doit être "music" ou "podcast"', 400);
            }

            if ($artistId <= 0) {
                throw new Exception('artist_id doit être un entier positif', 400);
            }

            // Vérifier que l'artiste existe et qu'on ne le suit pas déjà
            $this->helper->checkArtistExists($artistId, $artistType);
            $this->helper->checkFollowNotExists($userId, $artistId, $artistType);

            // Insérer le follow selon le type
            if ($artistType === 'music') {
                $sql = "INSERT INTO user_follows_music_artist (user_id, music_artist_id) VALUES (:user_id, :artist_id)";
            } else {
                $sql = "INSERT INTO user_follows_podcast_creator (user_id, podcast_creator_id) VALUES (:user_id, :artist_id)";
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':artist_id', $artistId, PDO::PARAM_INT);
            $stmt->execute();

            $followId = $this->pdo->lastInsertId();

            ApiResponseInteractions::created([
                'follow_id' => (int)$followId,
                'artist_type' => $artistType,
                'artist_id' => $artistId
            ], 'Artiste suivi avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors du follow: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404, 409])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors du follow', [], 500);
            }
        }
    }

    /**
     * DELETE /api/interactions/follows/{artistId}
     * Arrête de suivre un artiste
     * Query param: ?type=music|podcast
     */
    public function destroy($artistId)
    {
        try {
            $userId = $this->helper->validateAuth();

            $artistId = (int)$artistId;
            $artistType = $_GET['type'] ?? null;

            if ($artistId <= 0) {
                throw new Exception('ID de l\'artiste invalide', 400);
            }

            if (!$artistType || !in_array($artistType, ['music', 'podcast'])) {
                throw new Exception('Le paramètre "type" est requis et doit être "music" ou "podcast"', 400);
            }

            // Vérifier que le follow existe
            if ($artistType === 'music') {
                $checkSql = "SELECT id FROM user_follows_music_artist WHERE music_artist_id = :artist_id AND user_id = :user_id";
                $deleteSql = "DELETE FROM user_follows_music_artist WHERE music_artist_id = :artist_id AND user_id = :user_id";
            } else {
                $checkSql = "SELECT id FROM user_follows_podcast_creator WHERE podcast_creator_id = :artist_id AND user_id = :user_id";
                $deleteSql = "DELETE FROM user_follows_podcast_creator WHERE podcast_creator_id = :artist_id AND user_id = :user_id";
            }

            $stmt = $this->pdo->prepare($checkSql);
            $stmt->bindParam(':artist_id', $artistId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                throw new Exception('Vous ne suivez pas cet artiste', 404);
            }

            // Supprimer le follow
            $stmt = $this->pdo->prepare($deleteSql);
            $stmt->bindParam(':artist_id', $artistId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            ApiResponseInteractions::success(null, 'Artiste retiré de vos abonnements avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors du désabonnement: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors du désabonnement', [], 500);
            }
        }
    }
}
