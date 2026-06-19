<?php

/**
 * Classe EpisodeController
 *
 * Gère les épisodes de podcasts.
 * Permet de :
 *  - lister les épisodes d'un podcast avec pagination
 *  - rechercher dans les titres et descriptions
 *  - récupérer les détails d'un épisode
 *  - créer, modifier et supprimer des épisodes
 *  - gérer les numéros d'épisodes et dates de sortie
 *
 * Gestion granulaire du contenu podcast.
 */

class EpisodeController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        require_once __DIR__ . '/../utils/AdminHelper.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/podcast/episodes
    public function index()
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
            $offset = ($page - 1) * $limit;

            $podcast_id = $_GET['podcast_id'] ?? null;
            $search = $_GET['search'] ?? null;
            $sort = $_GET['sort'] ?? 'episode_number';
            $order = strtoupper($_GET['order'] ?? 'DESC');
            $order = in_array($order, ['ASC', 'DESC']) ? $order : 'DESC';

            $whereConditions = [];
            $params = [];

            if ($podcast_id) {
                $whereConditions[] = 'e.podcast_id = ?';
                $params[] = $podcast_id;
            }

            if ($search) {
                $whereConditions[] = '(e.title LIKE ? OR e.description LIKE ?)';
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

            $sql = "SELECT e.id, e.title, e.description, e.duration, e.audio_url, e.episode_number, 
                           e.release_date, e.podcast_id, p.title as podcast_title
                    FROM episodes e 
                    LEFT JOIN podcasts p ON e.podcast_id = p.id 
                    $whereClause
                    ORDER BY e.$sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $episodes = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM episodes e $whereClause";
            $countParams = array_slice($params, 0, -2);
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetchColumn();

            ApiResponsePodcast::success([
                'episodes' => $episodes,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Episode index error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération des épisodes');
        }
    }

    // GET /api/podcast/episodes/{id}
    public function show($id)
    {
        try {
            $stmt = $this->pdo->prepare('
                SELECT e.id, e.title, e.description, e.duration, e.audio_url, e.episode_number, 
                       e.release_date, e.podcast_id, p.title as podcast_title, p.cover_url as podcast_cover
                FROM episodes e 
                LEFT JOIN podcasts p ON e.podcast_id = p.id
                WHERE e.id = ?
            ');
            $stmt->execute([$id]);
            $episode = $stmt->fetch();

            if (!$episode) {
                ApiResponsePodcast::notFound('Épisode non trouvé');
            }

            ApiResponsePodcast::success($episode);
        } catch (Exception $e) {
            error_log('Episode show error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération de l\'épisode');
        }
    }

    private function handleFileUploadPodcast()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponsePodcast::unauthorized();
        }

        $required = ['title', 'creator_name'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                ApiResponsePodcast::validationError("Le champ '$field' est requis", [$field => 'requis']);
            }
        }

        if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            ApiResponsePodcast::badRequest('Fichier audio requis');
        }

        $audioFile = $_FILES['audio_file'];
        $allowedTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg'];
        $maxSize = 50 * 1024 * 1024; // 50MB

        if (!in_array($audioFile['type'], $allowedTypes)) {
            ApiResponsePodcast::validationError('Type de fichier audio non supporté');
        }

        if ($audioFile['size'] > $maxSize) {
            ApiResponsePodcast::validationError('Fichier trop volumineux (max 50MB)');
        }

        // Upload réel du fichier podcast
        $fileName = 'podcast_' . time() . '_' . basename($audioFile['name']);
        $uploadDir = __DIR__ . '/../../../uploads/podcast/';
        $uploadPath = $uploadDir . $fileName;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (!move_uploaded_file($audioFile['tmp_name'], $uploadPath)) {
            ApiResponsePodcast::error('Erreur lors de l\'upload du fichier');
        }

        $fileUrl = 'uploads/podcast/' . $fileName;

        ApiResponsePodcast::created([
            'episode_id' => null,
            'file_path' => $fileUrl
        ], 'Fichier podcast uploadé avec succès');
    }
    // POST /api/podcast/episodes
    public function store()
    {
        try {
            // Gérer les uploads de fichiers
            if (!empty($_FILES['audio_file'])) {
                return $this->handleFileUpload();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $required = ['title', 'podcast_id'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    ApiResponsePodcast::validationError("Le champ '$field' est requis", [$field => 'requis']);
                }
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO episodes (title, description, duration, audio_url, episode_number, podcast_id, release_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');

            $stmt->execute([
                $input['title'],
                $input['description'] ?? null,
                $input['duration'] ?? null,
                $input['audio_url'] ?? null,
                $input['episode_number'] ?? null,
                $input['podcast_id'],
                $input['release_date'] ?? date('Y-m-d')
            ]);

            $episodeId = $this->pdo->lastInsertId();

            ApiResponsePodcast::created(['episode_id' => $episodeId], 'Épisode créé avec succès');
        } catch (Exception $e) {
            error_log('Episode store error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la création de l\'épisode');
        }
    }

    // PUT /api/podcast/episodes/{id}
    public function update($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM episodes WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponsePodcast::notFound('Épisode non trouvé');
            }

            $fields = [];
            $params = [];

            if (isset($input['title'])) {
                $fields[] = 'title = ?';
                $params[] = $input['title'];
            }
            if (isset($input['description'])) {
                $fields[] = 'description = ?';
                $params[] = $input['description'];
            }
            if (isset($input['duration'])) {
                $fields[] = 'duration = ?';
                $params[] = $input['duration'];
            }
            if (isset($input['audio_url'])) {
                $fields[] = 'audio_url = ?';
                $params[] = $input['audio_url'];
            }
            if (isset($input['episode_number'])) {
                $fields[] = 'episode_number = ?';
                $params[] = $input['episode_number'];
            }
            if (isset($input['release_date'])) {
                $fields[] = 'release_date = ?';
                $params[] = $input['release_date'];
            }

            if (empty($fields)) {
                ApiResponsePodcast::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE episodes SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponsePodcast::success(null, 'Épisode mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Episode update error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la mise à jour de l\'épisode');
        }
    }

    // DELETE /api/podcast/episodes/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            // Vérifier la propriété de l'épisode
            $stmt = $this->pdo->prepare('SELECT podcast_id FROM episodes WHERE episode_id = ?');
            $stmt->execute([$id]);
            $episode = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$episode) {
                ApiResponsePodcast::notFound('Épisode non trouvé');
            }

            // Récupérer le creator_id du podcast
            $stmt = $this->pdo->prepare('SELECT creator_id FROM podcasts WHERE podcast_id = ?');
            $stmt->execute([$episode['podcast_id']]);
            $podcast = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($podcast) {
                // Récupérer le user_id du créateur
                $stmt = $this->pdo->prepare('SELECT user_id FROM podcast_creators WHERE creator_id = ?');
                $stmt->execute([$podcast['creator_id']]);
                $creator = $stmt->fetch(PDO::FETCH_ASSOC);

                // Autoriser si admin ou propriétaire
                if ($creator && !AdminHelperPodcast::canModify($user['user_id'], $creator['user_id'])) {
                    ApiResponsePodcast::forbidden('Vous n\'\u00eates pas autorisé à supprimer cet épisode');
                }
            }

            $stmt = $this->pdo->prepare('DELETE FROM episodes WHERE episode_id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponsePodcast::notFound('Épisode non trouvé');
            }

            ApiResponsePodcast::success(null, 'Épisode supprimé avec succès');
        } catch (Exception $e) {
            error_log('Episode destroy error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la suppression de l\'épisode');
        }
    }

    private function handleFileUpload()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponsePodcast::unauthorized();
        }

        $required = ['title', 'artist_name'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                ApiResponsePodcast::validationError("Le champ '$field' est requis", [$field => 'requis']);
            }
        }

        if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            ApiResponsePodcast::badRequest('Fichier audio requis');
        }

        $audioFile = $_FILES['audio_file'];
        $allowedTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg'];
        $maxSize = 50 * 1024 * 1024; // 50MB

        if (!in_array($audioFile['type'], $allowedTypes)) {
            ApiResponsePodcast::validationError('Type de fichier audio non supporté');
        }

        if ($audioFile['size'] > $maxSize) {
            ApiResponsePodcast::validationError('Fichier trop volumineux (max 50MB)');
        }

        // Définir le nom et le chemin
        $fileName = 'audio_' . time() . '_' . basename($audioFile['name']);
        $uploadDir = __DIR__ . '/../../../uploads/podcasts/';
        $uploadPath = $uploadDir . $fileName;

        // Créer le dossier si besoin
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Déplacer le fichier
        if (!move_uploaded_file($audioFile['tmp_name'], $uploadPath)) {
            ApiResponsePodcast::error('Erreur lors de l\'upload du fichier');
        }

        // Chemin relatif pour l’API
        $fileUrl = 'uploads/podcasts/' . $fileName;

        // Tu peux ensuite retourner ce chemin
        ApiResponsePodcast::created([
            'episode_id' => null,
            'file_path' => $fileUrl
        ], 'Fichier uploadé avec succès');
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTPodcast::getUserFromToken($authHeader);
    }
}
