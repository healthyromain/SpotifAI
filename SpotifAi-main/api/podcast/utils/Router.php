<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module podcast.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, PUT, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /podcasts, /episodes, /podcasters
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

        if (empty($pathInfo)) {
            $requestUri = $_SERVER['REQUEST_URI'];
            if (preg_match('#/api/podcast/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponsePodcast::badRequest('Resource manquante');
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;
        $subresource = $segments[2] ?? null;

        try {
            switch ($resource) {
                case 'podcasts':
                    return $this->handlePodcasts($method, $id, $subresource);
                case 'episodes':
                    return $this->handleEpisodes($method, $id, $subresource);
                case 'podcasters':
                    return $this->handlePodcasters($method, $id, $subresource);
                default:
                    ApiResponsePodcast::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponsePodcast::error('Erreur interne du serveur');
        }
    }

    private function handlePodcasts($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/PodcastController.php';
        $controller = new PodcastController();

        if ($subresource === 'episodes' && $id) {
            if ($method === 'GET') {
                return $controller->getPodcastEpisodes($id);
            }
        }

        switch ($method) {
            case 'GET':
                if ($id) {
                    return $controller->show($id);
                } else {
                    return $controller->index();
                }
            case 'POST':
                return $controller->store();
            case 'PUT':
                if ($id) {
                    return $controller->update($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponsePodcast::methodNotAllowed();
        }
    }

    private function handleEpisodes($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/EpisodeController.php';
        $controller = new EpisodeController();

        switch ($method) {
            case 'GET':
                if ($id) {
                    return $controller->show($id);
                } else {
                    return $controller->index();
                }
            case 'POST':
                return $controller->store();
            case 'PUT':
                if ($id) {
                    return $controller->update($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponsePodcast::methodNotAllowed();
        }
    }

    private function handlePodcasters($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/PodcasterController.php';
        $controller = new PodcasterController();

        if ($subresource && $id) {
            if ($method === 'GET') {
                if ($subresource === 'podcasts') {
                    return $controller->getPodcasts($id);
                }
            } elseif ($subresource === 'subscribe') {
                if ($method === 'POST') {
                    return $controller->subscribe($id);
                } elseif ($method === 'DELETE') {
                    return $controller->unsubscribe($id);
                }
            }
        }

        switch ($method) {
            case 'GET':
                if ($id) {
                    return $controller->show($id);
                } else {
                    return $controller->index();
                }
            case 'POST':
                return $controller->store();
            case 'PUT':
                if ($id) {
                    return $controller->update($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponsePodcast::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponsePodcast::methodNotAllowed();
        }
    }
}
