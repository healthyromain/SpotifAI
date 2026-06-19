<?php

/**
 * Classe TrackController
 *
 * Gère les morceaux de musique (tracks) de la plateforme.
 * Permet de :
 *  - lister les tracks avec pagination
 *  - filtrer par album, artiste ou genre
 *  - récupérer les détails d'un track spécifique
 *  - créer, modifier et supprimer des tracks
 *  - gérer les métadonnées (durée, numéro de piste, etc.)
 *
 * Point d'entrée principal pour la gestion du contenu musical.
 */

class TrackController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        require_once __DIR__ . '/../utils/AdminHelper.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/music/tracks
    public function index()
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
            $offset = ($page - 1) * $limit;

            $album_id = $_GET['album_id'] ?? null;
            $artist_id = $_GET['artist_id'] ?? null;
            $genre = $_GET['genre'] ?? null;
            $sort = $_GET['sort'] ?? 'title';
            $order = strtoupper($_GET['order'] ?? 'ASC');
            $order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

            $whereConditions = [];
            $params = [];

            if ($album_id) {
                $whereConditions[] = 't.album_id = ?';
                $params[] = $album_id;
            }

            if ($artist_id) {
                $whereConditions[] = 'a.artist_id = ?';
                $params[] = $artist_id;
            }

            if ($genre) {
                $whereConditions[] = 't.genre = ?';
                $params[] = $genre;
            }

            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

            $sql = "SELECT t.id, t.title, t.duration, t.release_date, t.file_url, t.album_id, t.track_number,
                           a.title as album_title, ar.name as artist_name
                    FROM tracks t 
                    LEFT JOIN albums a ON t.album_id = a.id
                    LEFT JOIN music_artists ar ON a.artist_id = ar.id 
                    $whereClause
                    ORDER BY t.$sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $tracks = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM tracks t 
                        LEFT JOIN albums a ON t.album_id = a.id 
                        $whereClause";
            $countParams = array_slice($params, 0, -2); // Enlever limit et offset
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetchColumn();

            ApiResponseMusic::success([
                'tracks' => $tracks,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Track index error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des tracks');
        }
    }

    // GET /api/music/tracks/{id}
    public function show($id)
    {
        try {
            $stmt = $this->pdo->prepare('
                SELECT t.id, t.title, t.duration, t.release_date, t.file_url, t.album_id, t.track_number,
                       a.title as album_title, ar.name as artist_name, ar.id as artist_id
                FROM tracks t 
                LEFT JOIN albums a ON t.album_id = a.id
                LEFT JOIN music_artists ar ON a.artist_id = ar.id
                WHERE t.id = ?
            ');
            $stmt->execute([$id]);
            $track = $stmt->fetch();

            if (!$track) {
                ApiResponseMusic::notFound('Track non trouvée');
            }

            ApiResponseMusic::success(['track' => $track]);
        } catch (Exception $e) {
            error_log('Track show error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération de la track');
        }
    }

    // POST /api/music/tracks
    /*
    public function store()
    {
        try {
            // Gérer les uploads de fichiers
            if (!empty($_FILES['audio_file'])) {
                return $this->handleFileUpload();
            }
            
            // Sinon traiter comme JSON
            $input = json_decode(file_get_contents('php://input'), true);
            
            $required = ['title', 'album_id'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    ApiResponseMusic::validationError("Le champ '$field' est requis", [$field => 'requis']);
                }
            }
            
            $stmt = $this->pdo->prepare('
                INSERT INTO tracks (title, album_id, duration, file_url, track_number) 
                VALUES (?, ?, ?, ?, ?)
            ');
            
            $stmt->execute([
                $input['title'],
                $input['album_id'],
                $input['duration'] ?? null,
                $input['file_url'] ?? null,
                $input['track_number'] ?? null
            ]);
            
            $trackId = $this->pdo->lastInsertId();
            
            ApiResponseMusic::created(['track_id' => $trackId], 'Track créée avec succès');
        } catch (Exception $e) {
            error_log('Track store error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la création de la track');
        }
    }*/
    public function store()
    {
        try {
            $type = $_POST['type'] ?? 'musique';

            // Upload cover via ton script existant
            $coverPath = null;
            if (!empty($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
                require_once __DIR__ . '/../../cover/upload-cover.php';
                $result = uploadCover('cover');
                if ($result['success']) {
                    $coverPath = $result['file'];
                }
            }

            // Upload audio
            if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
                ApiResponseMusic::badRequest('Fichier audio requis');
            }
            $audioFile = $_FILES['audio_file'];
            $ext = strtolower(pathinfo($audioFile['name'], PATHINFO_EXTENSION));
            $newName = uniqid('audio_', true) . '.' . $ext;
            $dest = __DIR__ . '/../../../uploads/music/' . $newName;
            if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0777, true);
            move_uploaded_file($audioFile['tmp_name'], $dest);
            $filePath = 'uploads/music/' . $newName;

            if ($type === 'musique') {
                // Vérifier artiste
                $stmt = $this->pdo->prepare("SELECT artist_id FROM music_artists WHERE name = ?");
                $stmt->execute([$_POST['artist_name']]);
                $artistId = $stmt->fetchColumn();
                if (!$artistId) {
                    $this->pdo->prepare("INSERT INTO music_artists (name) VALUES (?)")->execute([$_POST['artist_name']]);
                    $artistId = $this->pdo->lastInsertId();
                }

                // Créer album par défaut
                $this->pdo->prepare("INSERT INTO albums (title, artist_id, cover_url) VALUES (?, ?, ?)")
                    ->execute([$_POST['title'] . " Single", $artistId, $coverPath]);
                $albumId = $this->pdo->lastInsertId();

                // Créer track
                $this->pdo->prepare("INSERT INTO tracks (title, file_url, album_id) VALUES (?, ?, ?)")
                    ->execute([$_POST['title'], $filePath, $albumId]);
                $trackId = $this->pdo->lastInsertId();

                // Relier artiste / track
                $this->pdo->prepare("INSERT INTO music_artist_performs_track (artist_id, track_id) VALUES (?, ?)")
                    ->execute([$artistId, $trackId]);

                ApiResponseMusic::created(['track_id' => $trackId], 'Musique créée avec succès');
            } elseif ($type === 'podcast') {
                // Vérifier créateur
                $stmt = $this->pdo->prepare("SELECT creator_id FROM podcast_creators WHERE name = ?");
                $stmt->execute([$_POST['artist_name']]);
                $creatorId = $stmt->fetchColumn();
                if (!$creatorId) {
                    $this->pdo->prepare("INSERT INTO podcast_creators (name) VALUES (?)")->execute([$_POST['artist_name']]);
                    $creatorId = $this->pdo->lastInsertId();
                }

                // Créer podcast
                $this->pdo->prepare("INSERT INTO podcasts (creator_id, title, description, cover_url) VALUES (?, ?, ?, ?)")
                    ->execute([$creatorId, $_POST['title'], $_POST['description'] ?? null, $coverPath]);
                $podcastId = $this->pdo->lastInsertId();

                // Créer épisode
                $this->pdo->prepare("INSERT INTO episodes (podcast_id, title, description, file_url, episode_number) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$podcastId, $_POST['title'], $_POST['description'] ?? null, $filePath, 1]);
                $episodeId = $this->pdo->lastInsertId();

                // Relier créateur / épisode
                $this->pdo->prepare("INSERT INTO podcast_creator_creates_episode (creator_id, episode_id) VALUES (?, ?)")
                    ->execute([$creatorId, $episodeId]);

                ApiResponseMusic::created(['podcast_id' => $podcastId, 'episode_id' => $episodeId], 'Podcast créé avec succès');
            }
        } catch (Exception $e) {
            error_log('Track store error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la création');
        }
    }


    // PUT /api/music/tracks/{id}
    public function update($id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM tracks WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponseMusic::notFound('Track non trouvée');
            }

            $fields = [];
            $params = [];

            if (isset($input['title'])) {
                $fields[] = 'title = ?';
                $params[] = $input['title'];
            }
            if (isset($input['album_id'])) {
                $fields[] = 'album_id = ?';
                $params[] = $input['album_id'];
            }
            if (isset($input['duration'])) {
                $fields[] = 'duration = ?';
                $params[] = $input['duration'];
            }
            if (isset($input['file_url'])) {
                $fields[] = 'file_url = ?';
                $params[] = $input['file_url'];
            }
            if (isset($input['track_number'])) {
                $fields[] = 'track_number = ?';
                $params[] = $input['track_number'];
            }

            if (empty($fields)) {
                ApiResponseMusic::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE tracks SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponseMusic::success(null, 'Track mise à jour avec succès');
        } catch (Exception $e) {
            error_log('Track update error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la mise à jour de la track');
        }
    }

    // DELETE /api/music/tracks/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            // Vérifier la propriété du track
            $stmt = $this->pdo->prepare('SELECT user_id FROM tracks WHERE track_id = ?');
            $stmt->execute([$id]);
            $track = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$track) {
                ApiResponseMusic::notFound('Track non trouvée');
            }

            // Autoriser si admin ou propriétaire
            if (!AdminHelperMusic::canModify($user['user_id'], $track['user_id'])) {
                ApiResponseMusic::forbidden('Vous n\'êtes pas autorisé à supprimer cette track');
            }

            $stmt = $this->pdo->prepare('DELETE FROM tracks WHERE track_id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponseMusic::notFound('Track non trouvée');
            }

            ApiResponseMusic::success(null, 'Track supprimée avec succès');
        } catch (Exception $e) {
            error_log('Track destroy error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la suppression de la track');
        }
    }

    private function handleFileUploadMusic()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseMusic::unauthorized();
        }

        $required = ['title', 'artist_name'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                ApiResponseMusic::validationError("Le champ '$field' est requis", [$field => 'requis']);
            }
        }

        if (!isset($_FILES['audio_file']) || $_FILES['audio_file']['error'] !== UPLOAD_ERR_OK) {
            ApiResponseMusic::badRequest('Fichier audio requis');
        }

        $audioFile = $_FILES['audio_file'];
        $allowedTypes = ['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg'];
        $maxSize = 50 * 1024 * 1024; // 50MB

        if (!in_array($audioFile['type'], $allowedTypes)) {
            ApiResponseMusic::validationError('Type de fichier audio non supporté');
        }

        if ($audioFile['size'] > $maxSize) {
            ApiResponseMusic::validationError('Fichier trop volumineux (max 50MB)');
        }

        // Définir le nom et le chemin
        $fileName = 'audio_' . time() . '_' . basename($audioFile['name']);
        $uploadDir = __DIR__ . '/../../../uploads/music/';
        $uploadPath = $uploadDir . $fileName;

        // Créer le dossier si besoin
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Déplacer le fichier
        if (!move_uploaded_file($audioFile['tmp_name'], $uploadPath)) {
            ApiResponseMusic::error('Erreur lors de l\'upload du fichier');
        }

        // Chemin relatif pour l’API
        $fileUrl = 'uploads/music/' . $fileName;

        // Tu peux ensuite retourner ce chemin
        ApiResponseMusic::created([
            'track_id' => null,
            'file_path' => $fileUrl
        ], 'Fichier uploadé avec succès');
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTMusic::getUserFromToken($authHeader);
    }
}
