<?php

/**
 * Classe InteractionHelper
 *
 * Classe utilitaire pour gérer l'authentification et les opérations communes.
 * Permet de :
 *  - valider les tokens JWT et extraire l'ID utilisateur
 *  - vérifier les autorisations d'accès
 *  - fournir des méthodes communes aux contrôleurs d'interactions
 *  - gérer les erreurs d'authentification de manière cohérente
 *
 * Utilisée par Like, Follow et Favorite controllers.
 */

class InteractionHelper
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Valide le token JWT et retourne l'ID utilisateur
     */
    public function validateAuth()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader) {
            throw new Exception('Token d\'authentification manquant', 401);
        }

        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            throw new Exception('Format du token invalide', 401);
        }

        $token = trim($matches[1]);

        if (empty($token)) {
            throw new Exception('Token vide', 401);
        }

        try {
            require_once __DIR__ . '/../../../api/user/utils/JWTUser.php';
            $decoded = JWTUser::decode($token);

            if (!isset($decoded->user_id)) {
                throw new Exception('Token invalide: user_id manquant');
            }

            return (int)$decoded->user_id;
        } catch (Exception $e) {
            throw new Exception('Token invalide ou expiré', 401);
        }
    }

    /**
     * Valide et décode les données JSON de la requête
     */
    public function validateJsonInput($requiredFields = [])
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (strpos($contentType, 'application/json') === false) {
            throw new Exception('Content-Type doit être application/json', 400);
        }

        $input = file_get_contents('php://input');

        if (empty($input)) {
            throw new Exception('Corps de la requête vide', 400);
        }

        $data = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON invalide: ' . json_last_error_msg(), 400);
        }

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new Exception("Champ requis manquant: {$field}", 400);
            }
        }

        return $data;
    }

    /**
     * Vérifie qu'un contenu (track/episode) existe
     */
    public function checkContentExists($contentType, $contentId)
    {
        if ($contentType === 'track') {
            $sql = "SELECT id FROM tracks WHERE id = :id";
        } elseif ($contentType === 'episode') {
            $sql = "SELECT id FROM episodes WHERE id = :id";
        } else {
            throw new Exception('Type de contenu invalide', 400);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $contentId, PDO::PARAM_INT);
        $stmt->execute();

        if (!$stmt->fetch()) {
            throw new Exception(ucfirst($contentType) . ' non trouvé', 404);
        }
    }

    /**
     * Vérifie qu'un favori n'existe pas déjà
     */
    public function checkFavoriteNotExists($userId, $contentType, $contentId)
    {
        $whereClause = $contentType === 'track' ? 'track_id = :content_id' : 'episode_id = :content_id';

        $sql = "SELECT id FROM user_favorites WHERE user_id = :user_id AND {$whereClause}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':content_id', $contentId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            throw new Exception('Ce contenu est déjà dans vos favoris', 409);
        }
    }

    /**
     * Vérifie qu'un artiste (musique/podcast) existe
     */
    public function checkArtistExists($artistId, $type = 'music')
    {
        if ($type === 'music') {
            $sql = "SELECT id FROM music_artists WHERE id = :id";
        } elseif ($type === 'podcast') {
            $sql = "SELECT id FROM podcast_creators WHERE id = :id";
        } else {
            throw new Exception('Type d\'artiste invalide', 400);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $artistId, PDO::PARAM_INT);
        $stmt->execute();

        if (!$stmt->fetch()) {
            throw new Exception('Artiste non trouvé', 404);
        }
    }

    /**
     * Vérifie qu'un follow n'existe pas déjà
     */
    public function checkFollowNotExists($userId, $artistId, $type = 'music')
    {
        if ($type === 'music') {
            $sql = "SELECT id FROM user_follows_music_artist WHERE user_id = :user_id AND music_artist_id = :artist_id";
        } elseif ($type === 'podcast') {
            $sql = "SELECT id FROM user_follows_podcast_creator WHERE user_id = :user_id AND podcast_creator_id = :artist_id";
        } else {
            throw new Exception('Type d\'artiste invalide', 400);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':artist_id', $artistId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            throw new Exception('Vous suivez déjà cet artiste', 409);
        }
    }

    /**
     * Vérifie qu'une playlist existe
     */
    public function checkPlaylistExists($playlistId)
    {
        $sql = "SELECT id FROM playlists WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $playlistId, PDO::PARAM_INT);
        $stmt->execute();

        if (!$stmt->fetch()) {
            throw new Exception('Playlist non trouvée', 404);
        }
    }

    /**
     * Vérifie qu'un like n'existe pas déjà
     */
    public function checkLikeNotExists($userId, $contentId, $contentType = 'playlist')
    {
        if ($contentType === 'playlist') {
            $sql = "SELECT id FROM playlist_likes WHERE user_id = :user_id AND playlist_id = :content_id";
        } elseif ($contentType === 'track') {
            $sql = "SELECT id FROM track_likes WHERE user_id = :user_id AND track_id = :content_id";
        } else {
            throw new Exception('Type de contenu invalide pour like', 400);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':content_id', $contentId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            $message = $contentType === 'playlist' ? 'Vous avez déjà liké cette playlist' : 'Vous avez déjà liké ce track';
            throw new Exception($message, 409);
        }
    }

    /**
     * Vérifie qu'un podcast existe
     */
    public function checkPodcastExists($podcastId)
    {
        $sql = "SELECT id FROM podcasts WHERE id = :id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':id', $podcastId, PDO::PARAM_INT);
        $stmt->execute();

        if (!$stmt->fetch()) {
            throw new Exception('Podcast non trouvé', 404);
        }
    }

    /**
     * Vérifie qu'un abonnement n'existe pas déjà
     */
    public function checkSubscriptionNotExists($userId, $podcastId)
    {
        $sql = "SELECT id FROM podcast_subscriptions WHERE user_id = :user_id AND podcast_id = :podcast_id";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':podcast_id', $podcastId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetch()) {
            throw new Exception('Vous êtes déjà abonné à ce podcast', 409);
        }
    }
}
