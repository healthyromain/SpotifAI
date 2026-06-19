<?php

/**
 * Classe SubscriptionController
 *
 * Gère les abonnements aux podcasts.
 * Permet de :
 *  - s'abonner/se désabonner à des podcasts
 *  - récupérer tous les podcasts auxquels l'utilisateur est abonné
 *  - vérifier le statut d'abonnement à un podcast
 *  - obtenir les informations complètes des podcasts suivis
 *
 * Spécifique aux podcasts (différent du follow pour artistes).
 */

require_once __DIR__ . '/../utils/InteractionHelper.php';

class SubscriptionController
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
     * GET /api/interactions/subscriptions
     * Récupère les podcasts auxquels l'utilisateur est abonné
     */
    public function index()
    {
        try {
            $userId = $this->helper->validateAuth();

            // Récupérer les podcasts avec abonnements
            $sql = "
                SELECT 
                    p.id AS podcast_id,
                    p.title,
                    p.description,
                    p.cover_image,
                    c.id AS creator_id,
                    c.name AS creator_name,
                    ps.subscribed_at
                FROM podcast_subscriptions AS ps
                JOIN podcasts AS p ON ps.podcast_id = p.id
                JOIN podcast_creators AS c ON p.creator_id = c.id
                WHERE ps.user_id = :user_id
                ORDER BY ps.subscribed_at DESC
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Formater les abonnements
            $subscriptions = [];
            foreach ($results as $row) {
                $subscriptions[] = [
                    'podcast_id' => (int)$row['podcast_id'],
                    'title' => $row['title'],
                    'description' => $row['description'],
                    'cover_image' => $row['cover_image'],
                    'creator' => [
                        'id' => (int)$row['creator_id'],
                        'name' => $row['creator_name']
                    ],
                    'subscribed_at' => $row['subscribed_at']
                ];
            }

            if (empty($subscriptions)) {
                ApiResponseInteractions::success([], 'Aucun abonnement podcast trouvé');
            } else {
                ApiResponseInteractions::success($subscriptions, count($subscriptions) . ' abonnement(s) podcast récupéré(s)');
            }
        } catch (Exception $e) {
            error_log('Erreur lors de la récupération des abonnements: ' . $e->getMessage());

            if ($e->getCode() === 401) {
                ApiResponseInteractions::unauthorized($e->getMessage());
            } else {
                ApiResponseInteractions::error('Erreur lors de la récupération des abonnements', [], 500);
            }
        }
    }

    /**
     * POST /api/interactions/subscriptions
     * S'abonne à un podcast
     * Body: { "podcast_id": 123 }
     */
    public function store()
    {
        try {
            $userId = $this->helper->validateAuth();

            $data = $this->helper->validateJsonInput(['podcast_id']);

            $podcastId = (int)$data['podcast_id'];

            if ($podcastId <= 0) {
                throw new Exception('podcast_id doit être un entier positif', 400);
            }

            // Vérifier que le podcast existe et qu'on n'est pas déjà abonné
            $this->helper->checkPodcastExists($podcastId);
            $this->helper->checkSubscriptionNotExists($userId, $podcastId);

            // Insérer l'abonnement
            $sql = "INSERT INTO podcast_subscriptions (user_id, podcast_id) VALUES (:user_id, :podcast_id)";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':podcast_id', $podcastId, PDO::PARAM_INT);
            $stmt->execute();

            $subscriptionId = $this->pdo->lastInsertId();

            ApiResponseInteractions::created([
                'subscription_id' => (int)$subscriptionId,
                'podcast_id' => $podcastId
            ], 'Abonnement au podcast ajouté avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors de l\'abonnement: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404, 409])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors de l\'abonnement au podcast', [], 500);
            }
        }
    }

    /**
     * DELETE /api/interactions/subscriptions/{podcastId}
     * Se désabonne d'un podcast
     */
    public function destroy($podcastId)
    {
        try {
            $userId = $this->helper->validateAuth();

            $podcastId = (int)$podcastId;

            if ($podcastId <= 0) {
                throw new Exception('ID du podcast invalide', 400);
            }

            // Vérifier que l'abonnement existe
            $sql = "SELECT id FROM podcast_subscriptions WHERE podcast_id = :podcast_id AND user_id = :user_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':podcast_id', $podcastId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if (!$stmt->fetch()) {
                throw new Exception('Vous n\'êtes pas abonné à ce podcast', 404);
            }

            // Supprimer l'abonnement
            $sql = "DELETE FROM podcast_subscriptions WHERE podcast_id = :podcast_id AND user_id = :user_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindParam(':podcast_id', $podcastId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            ApiResponseInteractions::success(null, 'Désabonnement du podcast effectué avec succès');
        } catch (Exception $e) {
            error_log('Erreur lors du désabonnement: ' . $e->getMessage());

            if (in_array($e->getCode(), [400, 401, 404])) {
                ApiResponseInteractions::error($e->getMessage(), [], $e->getCode());
            } else {
                ApiResponseInteractions::error('Erreur lors du désabonnement du podcast', [], 500);
            }
        }
    }
}
