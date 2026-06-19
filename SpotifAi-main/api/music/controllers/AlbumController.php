<?php

/**
 * Classe AlbumController
 *
 * Gère les albums de musique de la plateforme.
 * Permet de :
 *  - lister les albums avec pagination et tri
 *  - filtrer par artiste
 *  - récupérer les détails d'un album et ses tracks
 *  - créer, modifier et supprimer des albums
 *  - gérer les covers et métadonnées des albums
 *
 * Centralise la gestion des collections musicales.
 */

class AlbumController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/music/albums
    public function index()
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
            $offset = ($page - 1) * $limit;

            $artist_id = $_GET['artist_id'] ?? null;
            $sort = $_GET['sort'] ?? 'title';
            $order = strtoupper($_GET['order'] ?? 'ASC');
            $order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

            $whereClause = '';
            $params = [];

            if ($artist_id) {
                $whereClause = 'WHERE a.artist_id = ?';
                $params[] = $artist_id;
            }

            $sql = "SELECT a.id, a.title, a.release_date, a.cover_image, a.artist_id,
                           ar.name as artist_name
                    FROM albums a 
                    LEFT JOIN music_artists ar ON a.artist_id = ar.id 
                    $whereClause
                    ORDER BY a.$sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $albums = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM albums a $whereClause";
            $countParams = $artist_id ? [$artist_id] : [];
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetchColumn();

            ApiResponseMusic::success([
                'albums' => $albums,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Album index error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des albums');
        }
    }

    // GET /api/music/albums/{id}
    public function show($id)
    {
        try {
            $stmt = $this->pdo->prepare('
                SELECT a.id, a.title, a.release_date, a.cover_image, a.artist_id,
                       ar.name as artist_name, ar.bio as artist_bio
                FROM albums a 
                LEFT JOIN music_artists ar ON a.artist_id = ar.id 
                WHERE a.id = ?
            ');
            $stmt->execute([$id]);
            $album = $stmt->fetch();

            if (!$album) {
                ApiResponseMusic::notFound('Album non trouvé');
            }

            ApiResponseMusic::success(['album' => $album]);
        } catch (Exception $e) {
            error_log('Album show error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération de l\'album');
        }
    }

    // POST /api/music/albums
    public function store()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            $required = ['title', 'artist_id'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    ApiResponseMusic::validationError("Le champ '$field' est requis", [$field => 'requis']);
                }
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO albums (title, artist_id, release_date, cover_image) 
                VALUES (?, ?, ?, ?)
            ');

            $stmt->execute([
                $input['title'],
                $input['artist_id'],
                $input['release_date'] ?? null,
                $input['cover_image'] ?? null
            ]);

            $albumId = $this->pdo->lastInsertId();

            ApiResponseMusic::created(['album_id' => $albumId], 'Album créé avec succès');
        } catch (Exception $e) {
            error_log('Album store error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la création de l\'album');
        }
    }

    // PUT /api/music/albums/{id}
    public function update($id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM albums WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponseMusic::notFound('Album non trouvé');
            }

            $fields = [];
            $params = [];

            if (isset($input['title'])) {
                $fields[] = 'title = ?';
                $params[] = $input['title'];
            }
            if (isset($input['artist_id'])) {
                $fields[] = 'artist_id = ?';
                $params[] = $input['artist_id'];
            }
            if (isset($input['release_date'])) {
                $fields[] = 'release_date = ?';
                $params[] = $input['release_date'];
            }
            if (isset($input['cover_image'])) {
                $fields[] = 'cover_image = ?';
                $params[] = $input['cover_image'];
            }

            if (empty($fields)) {
                ApiResponseMusic::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE albums SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponseMusic::success(null, 'Album mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Album update error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la mise à jour de l\'album');
        }
    }

    // DELETE /api/music/albums/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM albums WHERE id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponseMusic::notFound('Album non trouvé');
            }

            ApiResponseMusic::success(null, 'Album supprimé avec succès');
        } catch (Exception $e) {
            error_log('Album destroy error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la suppression de l\'album');
        }
    }

    // GET /api/music/albums/{id}/tracks
    public function getAlbumTracks($id)
    {
        try {
            $stmt = $this->pdo->prepare('
                SELECT t.id, t.title, t.duration, t.track_number, t.file_url, t.cover_image
                FROM tracks t 
                WHERE t.album_id = ? 
                ORDER BY t.track_number ASC
            ');
            $stmt->execute([$id]);
            $tracks = $stmt->fetchAll();

            ApiResponseMusic::success(['tracks' => $tracks]);
        } catch (Exception $e) {
            error_log('Album tracks error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des tracks');
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTMusic::getUserFromToken($authHeader);
    }
}
