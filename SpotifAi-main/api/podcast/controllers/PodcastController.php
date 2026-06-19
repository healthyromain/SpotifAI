<?php

/**
 * Classe PodcastController
 *
 * Gère les podcasts de la plateforme.
 * Permet de :
 *  - lister les podcasts avec pagination
 *  - filtrer par podcaster, catégorie ou recherche
 *  - récupérer les détails d'un podcast
 *  - créer, modifier et supprimer des podcasts
 *  - gérer les covers et descriptions
 *
 * Point d'entrée pour la gestion du contenu podcast.
 */

class PodcastController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        require_once __DIR__ . '/../utils/AdminHelper.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/podcast/podcasts
    public function index()
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
            $offset = ($page - 1) * $limit;

            $podcaster_id = $_GET['podcaster_id'] ?? null;
            $category = $_GET['category'] ?? null;
            $search = $_GET['search'] ?? null;
            $sort = $_GET['sort'] ?? 'title';
            $order = strtoupper($_GET['order'] ?? 'ASC');
            $order = in_array($order, ['ASC', 'DESC']) ? $order : 'ASC';

            $whereConditions = [];
            $params = [];

            if ($podcaster_id) {
                $whereConditions[] = 'p.podcaster_id = ?';
                $params[] = $podcaster_id;
            }

            if ($category) {
                $whereConditions[] = 'p.category = ?';
                $params[] = $category;
            }

            if ($search) {
                $whereConditions[] = '(p.title LIKE ? OR p.description LIKE ?)';
                $params[] = "%$search%";
                $params[] = "%$search%";
            }

            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

            $sql = "SELECT p.id, p.title, p.description, p.cover_url, p.podcaster_id, p.category, p.created_at,
                           pc.name as podcaster_name
                    FROM podcasts p 
                    LEFT JOIN podcasters pc ON p.podcaster_id = pc.id 
                    $whereClause
                    ORDER BY p.$sort $order 
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $podcasts = $stmt->fetchAll();

            $countSql = "SELECT COUNT(*) FROM podcasts p $whereClause";
            $countParams = array_slice($params, 0, -2);
            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->execute($countParams);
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
            error_log('Podcast index error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération des podcasts');
        }
    }

    // GET /api/podcast/podcasts/{id}
    public function show($id)
    {
        try {
            // Récupération du podcast
            $stmt = $this->pdo->prepare('
                SELECT 
                    p.podcast_id,
                    p.title,
                    p.description,
                    p.cover_url,
                    p.creator_id,
                    p.created_date,
                    pc.name AS podcaster_name,
                    pc.bio AS podcaster_bio
                FROM podcasts p
                LEFT JOIN podcast_creators pc ON pc.creator_id = p.creator_id
                WHERE p.podcast_id = ?
            ');
            $stmt->execute([$id]);
            $podcast = $stmt->fetch();

            if (!$podcast) {
                ApiResponsePodcast::notFound("Podcast non trouvé");
            }

            // Récupération des épisodes
            $episodesStmt = $this->pdo->prepare('
                SELECT 
                    episode_id,
                    title,
                    description,
                    duration,
                    file_url,
                    episode_number,
                    release_date
                FROM episodes
                WHERE podcast_id = ?
                ORDER BY episode_number DESC
            ');
            $episodesStmt->execute([$id]);
            $episodes = $episodesStmt->fetchAll();

            $podcast['episodes'] = $episodes;
            $podcast['episode_count'] = count($episodes);

            ApiResponsePodcast::success(['podcast' => $podcast]);
        } catch (Exception $e) {
            error_log('Podcast show error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération du podcast');
        }
    }


    // POST /api/podcast/podcasts
    public function store()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $required = ['title', 'podcaster_id'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    ApiResponsePodcast::validationError("Le champ '$field' est requis", [$field => 'requis']);
                }
            }

            $stmt = $this->pdo->prepare('
                INSERT INTO podcasts (title, description, cover_url, podcaster_id, category, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ');

            $stmt->execute([
                $input['title'],
                $input['description'] ?? null,
                $input['cover_url'] ?? null,
                $input['podcaster_id'],
                $input['category'] ?? null
            ]);

            $podcastId = $this->pdo->lastInsertId();

            ApiResponsePodcast::created(['podcast_id' => $podcastId], 'Podcast créé avec succès');
        } catch (Exception $e) {
            error_log('Podcast store error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la création du podcast');
        }
    }

    // PUT /api/podcast/podcasts/{id}
    public function update($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $checkStmt = $this->pdo->prepare('SELECT id FROM podcasts WHERE id = ?');
            $checkStmt->execute([$id]);
            if (!$checkStmt->fetch()) {
                ApiResponsePodcast::notFound('Podcast non trouvé');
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
            if (isset($input['cover_url'])) {
                $fields[] = 'cover_url = ?';
                $params[] = $input['cover_url'];
            }
            if (isset($input['category'])) {
                $fields[] = 'category = ?';
                $params[] = $input['category'];
            }

            if (empty($fields)) {
                ApiResponsePodcast::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $id;
            $sql = 'UPDATE podcasts SET ' . implode(', ', $fields) . ' WHERE id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponsePodcast::success(null, 'Podcast mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Podcast update error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la mise à jour du podcast');
        }
    }

    // DELETE /api/podcast/podcasts/{id}
    public function destroy($id)
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePodcast::unauthorized();
            }

            // Vérifier la propriété du podcast
            $stmt = $this->pdo->prepare('SELECT creator_id FROM podcasts WHERE podcast_id = ?');
            $stmt->execute([$id]);
            $podcast = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$podcast) {
                ApiResponsePodcast::notFound('Podcast non trouvé');
            }

            // Récupérer le user_id du créateur
            $stmt = $this->pdo->prepare('SELECT user_id FROM podcast_creators WHERE creator_id = ?');
            $stmt->execute([$podcast['creator_id']]);
            $creator = $stmt->fetch(PDO::FETCH_ASSOC);

            // Autoriser si admin ou propriétaire
            if ($creator && !AdminHelperPodcast::canModify($user['user_id'], $creator['user_id'])) {
                ApiResponsePodcast::forbidden('Vous n\'\u00eates pas autorisé à supprimer ce podcast');
            }

            $stmt = $this->pdo->prepare('DELETE FROM podcasts WHERE podcast_id = ?');
            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                ApiResponsePodcast::notFound('Podcast non trouvé');
            }

            ApiResponsePodcast::success(null, 'Podcast supprimé avec succès');
        } catch (Exception $e) {
            error_log('Podcast destroy error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la suppression du podcast');
        }
    }

    // GET /api/podcast/podcasts/{id}/episodes
    public function getPodcastEpisodes($id)
    {
        try {
            $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 10;
            $offset = ($page - 1) * $limit;

            $sql = "SELECT id, title, description, duration, audio_url, episode_number, release_date 
                    FROM episodes 
                    WHERE podcast_id = ?
                    ORDER BY episode_number DESC 
                    LIMIT ? OFFSET ?";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id, $limit, $offset]);
            $episodes = $stmt->fetchAll();

            $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM episodes WHERE podcast_id = ?');
            $countStmt->execute([$id]);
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
            error_log('Podcast episodes error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur lors de la récupération des épisodes');
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTPodcast::getUserFromToken($authHeader);
    }
}
