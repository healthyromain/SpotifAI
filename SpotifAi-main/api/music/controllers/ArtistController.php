<?php

/**
 * Classe ArtistController
 *
 * Gère les artistes musicaux de la plateforme.
 * Permet de :
 *  - lister les artistes avec pagination et recherche
 *  - récupérer le profil complet d'un artiste
 *  - obtenir la discographie (albums et tracks)
 *  - créer, modifier et supprimer des profils artistes
 *  - gérer les biographies et photos de profil
 *
 * Point central pour la gestion des créateurs de contenu musical.
 */

class ArtistController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/music/artists
    public function index()
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
            $offset = ($page - 1) * $limit;

            $search = $_GET['search'] ?? null;
            $sort = $_GET['sort'] ?? 'name';
            $order = strtoupper($_GET['order'] ?? 'ASC');
            $order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

            $whereClause = '';
            $params = [];

            if ($search) {
                $whereClause = 'WHERE name LIKE ?';
                $params[] = "%$search%";
            }

            $sql = "SELECT id, name, bio, profile_picture 
                    FROM music_artists 
                    $whereClause
                    ORDER BY $sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $artists = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM music_artists $whereClause";
            $countParams = array_slice($params, 0, -2); // Enlever limit et offset
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetchColumn();

            ApiResponseMusic::success([
                'artists' => $artists,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Artist index error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des artistes');
        }
    }

    // GET /api/music/artists/{id}
    public function show($id)
    {
        try {
            $stmt = $this->pdo->prepare('SELECT id, name, bio, profile_picture FROM music_artists WHERE id = ?');
            $stmt->execute([$id]);
            $artist = $stmt->fetch();

            if (!$artist) {
                ApiResponseMusic::notFound('Artiste non trouvé');
            }

            // Récupérer les albums de l'artiste
            $albumsStmt = $this->pdo->prepare('SELECT id, title, release_date, cover_url FROM albums WHERE artist_id = ?');
            $albumsStmt->execute([$id]);
            $albums = $albumsStmt->fetchAll();

            // Récupérer les tracks populaires de l'artiste
            $tracksStmt = $this->pdo->prepare('
                SELECT t.id, t.title, t.duration, a.title as album_title
                FROM tracks t
                JOIN albums a ON t.album_id = a.id
                WHERE a.artist_id = ?
                ORDER BY t.play_count DESC
                LIMIT 10
            ');
            $tracksStmt->execute([$id]);
            $popularTracks = $tracksStmt->fetchAll();

            $artist['albums'] = $albums;
            $artist['popular_tracks'] = $popularTracks;

            ApiResponseMusic::success(['artist' => $artist]);
        } catch (Exception $e) {
            error_log('Artist show error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération de l\'artiste');
        }
    }

    // POST /api/music/artists
    public function store()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['name'])) {
                ApiResponseMusic::validationError('Le nom de l\'artiste est requis', ['name' => 'requis']);
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO music_artists (name, bio, profile_picture) 
                VALUES (?, ?, ?)
            ');

            $stmt->execute([
                $input['name'],
                $input['bio'] ?? null,
                $input['profile_picture'] ?? null
            ]);

            $artistId = $this->pdo->lastInsertId();

            ApiResponseMusic::created(['artist_id' => $artistId], 'Artiste créé avec succès');
        } catch (Exception $e) {
            error_log('Artist store error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la création de l\'artiste');
        }
    }

    // PUT /api/music/artists/{id}
    public function update($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM music_artists WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponseMusic::notFound('Artiste non trouvé');
            }

            $fields = [];
            $params = [];

            if (isset($input['name'])) {
                $fields[] = 'name = ?';
                $params[] = $input['name'];
            }
            if (isset($input['bio'])) {
                $fields[] = 'bio = ?';
                $params[] = $input['bio'];
            }
            if (isset($input['profile_picture'])) {
                $fields[] = 'profile_picture = ?';
                $params[] = $input['profile_picture'];
            }

            if (empty($fields)) {
                ApiResponseMusic::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE music_artists SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponseMusic::success(null, 'Artiste mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Artist update error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la mise à jour de l\'artiste');
        }
    }

    // DELETE /api/music/artists/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM music_artists WHERE id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponseMusic::notFound('Artiste non trouvé');
            }

            ApiResponseMusic::success(null, 'Artiste supprimé avec succès');
        } catch (Exception $e) {
            error_log('Artist destroy error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la suppression de l\'artiste');
        }
    }

    // GET /api/music/artists/{id}/albums
    public function getAlbums($id)
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
            $offset = ($page - 1) * $limit;

            $sql = "SELECT id, title, release_date, cover_url 
                    FROM albums 
                    WHERE artist_id = ?
                    ORDER BY release_date DESC 
                    LIMIT ? OFFSET ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $limit, $offset]);
            $albums = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM albums WHERE artist_id = ?');
            $countStmt->execute([$id]);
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
            error_log('Artist albums error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des albums');
        }
    }

    // GET /api/music/artists/{id}/tracks
    public function getTracks($id)
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
            $offset = ($page - 1) * $limit;

            $sql = "SELECT t.id, t.title, t.duration, a.title as album_title, t.play_count
                    FROM tracks t
                    JOIN albums a ON t.album_id = a.id
                    WHERE a.artist_id = ?
                    ORDER BY t.play_count DESC, t.title ASC
                    LIMIT ? OFFSET ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $limit, $offset]);
            $tracks = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM tracks t JOIN albums a ON t.album_id = a.id WHERE a.artist_id = ?";
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute([$id]);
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
            error_log('Artist tracks error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de la récupération des tracks');
        }
    }

    // POST /api/music/artists/{id}/follow
    public function follow($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            // Vérifier si l'artiste existe
            $artistStmt = $this->pdo->prepare('SELECT id FROM music_artists WHERE id = ?');
            $artistStmt->execute([$id]);
            if (!$artistStmt->fetch()) {
                ApiResponseMusic::notFound('Artiste non trouvé');
            }

            // Vérifier si déjà suivi
            $checkStmt = $this->pdo->prepare('SELECT id FROM artist_followers WHERE artist_id = ? AND user_id = ?');
            $checkStmt->execute([$id, $user['id']]);

            if ($checkStmt->fetch()) {
                ApiResponseMusic::badRequest('Artiste déjà suivi');
            }

            $stmt = $this->pdo->prepare('INSERT INTO artist_followers (artist_id, user_id) VALUES (?, ?)');
            $stmt->execute([$id, $user['id']]);

            ApiResponseMusic::success(null, 'Artiste suivi avec succès');
        } catch (Exception $e) {
            error_log('Artist follow error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors du suivi de l\'artiste');
        }
    }

    // DELETE /api/music/artists/{id}/follow
    public function unfollow($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseMusic::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM artist_followers WHERE artist_id = ? AND user_id = ?');
            $stmt->execute([$id, $user['id']]);

            if ($stmt->rowCount() === 0) {
                ApiResponseMusic::notFound('Vous ne suivez pas cet artiste');
            }

            ApiResponseMusic::success(null, 'Artiste non suivi avec succès');
        } catch (Exception $e) {
            error_log('Artist unfollow error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur lors de l\'arrêt du suivi');
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTMusic::getUserFromToken($authHeader);
    }
}
