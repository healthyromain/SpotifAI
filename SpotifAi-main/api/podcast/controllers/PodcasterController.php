<?php

/**
 * Classe PodcasterController
 *
 * Gère les créateurs de podcasts (podcasters).
 * Permet de :
 *  - lister les podcasters avec recherche et pagination
 *  - récupérer le profil d'un podcaster
 *  - obtenir tous les podcasts d'un créateur
 *  - créer, modifier et supprimer des profils podcasters
 *  - gérer les biographies et photos de profil
 *
 * Équivalent du ArtistController pour le contenu podcast.
 */

class PodcasterController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/podcast/podcasters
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
                $whereClause = 'WHERE name LIKE ? OR bio LIKE ?';
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $sql = "SELECT id, name, bio, profile_picture 
                    FROM podcasters 
                    $whereClause
                    ORDER BY $sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $podcasters = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM podcasters $whereClause";
            $countParams = array_slice($params, 0, -2);
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
            $total = $countStmt->fetchColumn();

            ApiResponsePodcast::success([
                'podcasters' => $podcasters,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Podcaster index error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération des podcasteurs');
        }
    }

    // GET /api/podcast/podcasters/{id}
    public function show($id)
    {
        try {
            $stmt = $this->pdo->prepare('SELECT id, name, bio, profile_picture FROM podcasters WHERE id = ?');
            $stmt->execute([$id]);
            $podcaster = $stmt->fetch();

            if (!$podcaster) {
                ApiResponsePodcast::notFound('Podcasteur non trouvé');
            }

            // Récupérer les podcasts du podcasteur
            $podcastsStmt = $this->pdo->prepare('
                SELECT id, title, description, cover_url, category, created_at 
                FROM podcasts 
                WHERE podcaster_id = ?
                ORDER BY created_at DESC
            ');
            $podcastsStmt->execute([$id]);
            $podcasts = $podcastsStmt->fetchAll();

            // Compter les abonnés
            $subsStmt = $this->pdo->prepare('SELECT COUNT(*) FROM podcast_subscriptions WHERE podcaster_id = ?');
            $subsStmt->execute([$id]);
            $subscriberCount = $subsStmt->fetchColumn();

            $podcaster['podcasts'] = $podcasts;
            $podcaster['podcast_count'] = count($podcasts);
            $podcaster['subscriber_count'] = $subscriberCount;

            ApiResponsePodcast::success(['podcaster' => $podcaster]);
        } catch (Exception $e) {
            error_log('Podcaster show error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération du podcasteur');
        }
    }

    // POST /api/podcast/podcasters
    public function store()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['name'])) {
                ApiResponsePodcast::validationError('Le nom du podcasteur est requis', ['name' => 'requis']);
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO podcasters (name, bio, profile_picture) 
                VALUES (?, ?, ?)
            ');

            $stmt->execute([
                $input['name'],
                $input['bio'] ?? null,
                $input['profile_picture'] ?? null
            ]);

            $podcasterId = $this->pdo->lastInsertId();

            ApiResponsePodcast::created(['podcaster_id' => $podcasterId], 'Podcasteur créé avec succès');
        } catch (Exception $e) {
            error_log('Podcaster store error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la création du podcasteur');
        }
    }

    // PUT /api/podcast/podcasters/{id}
    public function update($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM podcasters WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponsePodcast::notFound('Podcasteur non trouvé');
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
                ApiResponsePodcast::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE podcasters SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponsePodcast::success(null, 'Podcasteur mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Podcaster update error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la mise à jour du podcasteur');
        }
    }

    // DELETE /api/podcast/podcasters/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM podcasters WHERE id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponsePodcast::notFound('Podcasteur non trouvé');
            }

            ApiResponsePodcast::success(null, 'Podcasteur supprimé avec succès');
        } catch (Exception $e) {
            error_log('Podcaster destroy error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la suppression du podcasteur');
        }
    }

    // GET /api/podcast/podcasters/{id}/podcasts
    public function getPodcasts($id)
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
            $offset = ($page - 1) * $limit;

            $sql = "SELECT id, title, description, cover_url, category, created_at 
                    FROM podcasts 
                    WHERE podcaster_id = ?
                    ORDER BY created_at DESC 
                    LIMIT ? OFFSET ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $limit, $offset]);
            $podcasts = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM podcasts WHERE podcaster_id = ?');
            $countStmt->execute([$id]);
            $total = $countStmt->fetchColumn();

            ApiResponsePodcast::success([
                'podcasts' => $podcasts,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ]);
        } catch (Exception $e) {
            error_log('Podcaster podcasts error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération des podcasts');
        }
    }

    // POST /api/podcast/podcasters/{id}/subscribe
    public function subscribe($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            // Vérifier si le podcasteur existe
            $podcasterStmt = $this->pdo->prepare('SELECT id FROM podcasters WHERE id = ?');
            $podcasterStmt->execute([$id]);
            if (!$podcasterStmt->fetch()) {
                ApiResponsePodcast::notFound('Podcasteur non trouvé');
            }

            // Vérifier si déjà abonné
            $checkStmt = $this->pdo->prepare('SELECT id FROM podcast_subscriptions WHERE podcaster_id = ? AND user_id = ?');
            $checkStmt->execute([$id, $user['user_id']]);

            if ($checkStmt->fetch()) {
                ApiResponsePodcast::badRequest('Déjà abonné à ce podcasteur');
            }

            $stmt = $this->pdo->prepare('INSERT INTO podcast_subscriptions (podcaster_id, user_id, subscribed_at) VALUES (?, ?, NOW())');
            $stmt->execute([$id, $user['user_id']]);

            ApiResponsePodcast::success(null, 'Abonnement réussi');
        } catch (Exception $e) {
            error_log('Podcaster subscribe error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de l\'abonnement');
        }
    }

    // DELETE /api/podcast/podcasters/{id}/subscribe
    public function unsubscribe($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM podcast_subscriptions WHERE podcaster_id = ? AND user_id = ?');
            $stmt->execute([$id, $user['user_id']]);

            if ($stmt->rowCount() === 0) {
                ApiResponsePodcast::notFound('Vous n\'êtes pas abonné à ce podcasteur');
            }

            ApiResponsePodcast::success(null, 'Désabonnement réussi');
        } catch (Exception $e) {
            error_log('Podcaster unsubscribe error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors du désabonnement');
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTPodcast::getUserFromToken($authHeader);
    }
}
