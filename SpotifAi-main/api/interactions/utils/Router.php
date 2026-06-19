<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module interactions.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, PUT, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /likes, /follows, /favorites, /subscriptions
 */

class Router
{
    public function __construct()
    {
        $this->configureCors();
    }

    private function configureCors()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    public function route()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';

        // Fallback pour extraire le chemin depuis REQUEST_URI
        if (empty($pathInfo)) {
            $requestUri = $_SERVER['REQUEST_URI'];
            if (preg_match('#/api/interactions/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            $this->showAvailableEndpoints();
            return;
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;

        try {
            switch ($resource) {
                case 'favorites':
                    return $this->handleFavorites($method, $id);
                case 'follows':
                    return $this->handleFollows($method, $id);
                case 'likes':
                    return $this->handleLikes($method, $id);
                case 'subscriptions':
                    return $this->handleSubscriptions($method, $id);
                default:
                    ApiResponseInteractions::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponseInteractions::error('Erreur interne du serveur');
        }
    }

    private function handleFavorites($method, $id = null)
    {
        require_once __DIR__ . '/../controllers/FavoriteController.php';
        $controller = new FavoriteController();

        switch ($method) {
            case 'GET':
                return $controller->index();
            case 'POST':
                return $controller->store();
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseInteractions::badRequest('ID du favori requis pour supprimer');
                }
            default:
                ApiResponseInteractions::methodNotAllowed();
        }
    }

    private function handleFollows($method, $id = null)
    {
        require_once __DIR__ . '/../controllers/FollowController.php';
        $controller = new FollowController();

        switch ($method) {
            case 'GET':
                return $controller->index();
            case 'POST':
                return $controller->store();
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseInteractions::badRequest('ID de l\'artiste requis pour ne plus suivre');
                }
            default:
                ApiResponseInteractions::methodNotAllowed();
        }
    }

    private function handleLikes($method, $id = null)
    {
        require_once __DIR__ . '/../controllers/LikeController.php';
        $controller = new LikeController();

        switch ($method) {
            case 'GET':
                return $controller->index();
            case 'POST':
                return $controller->store();
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseInteractions::badRequest('ID du contenu requis pour unliker');
                }
            default:
                ApiResponseInteractions::methodNotAllowed();
        }
    }

    private function handleSubscriptions($method, $id = null)
    {
        require_once __DIR__ . '/../controllers/SubscriptionController.php';
        $controller = new SubscriptionController();

        switch ($method) {
            case 'GET':
                return $controller->index();
            case 'POST':
                return $controller->store();
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseInteractions::badRequest('ID du podcast requis pour se désabonner');
                }
            default:
                ApiResponseInteractions::methodNotAllowed();
        }
    }

    private function showAvailableEndpoints()
    {
        ApiResponseInteractions::success([
            'message' => 'API Interactions - Endpoints disponibles',
            'endpoints' => [
                'favorites' => [
                    'GET /api/interactions/favorites' => 'Récupérer les favoris (tracks & episodes)',
                    'POST /api/interactions/favorites' => 'Ajouter aux favoris (body: {content_type, content_id})',
                    'DELETE /api/interactions/favorites/{favoriteId}' => 'Supprimer un favori'
                ],
                'follows' => [
                    'GET /api/interactions/follows' => 'Récupérer les artistes/créateurs suivis',
                    'POST /api/interactions/follows' => 'Suivre un artiste (body: {artist_type, artist_id})',
                    'DELETE /api/interactions/follows/{artistId}?type=music|podcast' => 'Ne plus suivre un artiste'
                ],
                'likes' => [
                    'GET /api/interactions/likes' => 'Récupérer les likes (playlists & tracks)',
                    'POST /api/interactions/likes' => 'Liker un contenu (body: {content_type, content_id})',
                    'DELETE /api/interactions/likes/{contentId}?type=playlist|track' => 'Unliker un contenu'
                ],
                'subscriptions' => [
                    'GET /api/interactions/subscriptions' => 'Récupérer les abonnements podcasts',
                    'POST /api/interactions/subscriptions' => 'S\'abonner à un podcast (body: {podcast_id})',
                    'DELETE /api/interactions/subscriptions/{podcastId}' => 'Se désabonner d\'un podcast'
                ]
            ]
        ]);
    }
}
