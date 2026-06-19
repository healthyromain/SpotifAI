<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module player.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS avec support des headers Range
 *  - supporter les méthodes GET, POST, PUT, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /stream/{id}, /play/{id}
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
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Range');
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
            if (preg_match('#/api/player/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponsePlayer::badRequest('Resource manquante');
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;

        try {
            require_once __DIR__ . '/../controllers/PlayerController.php';
            $controller = new PlayerController();

            switch ($resource) {
                case 'stream':
                    if ($method === 'GET' && $id) {
                        return $controller->stream($id);
                    }
                    ApiResponsePlayer::methodNotAllowed();

                case 'queue':
                    return $this->handleQueue($controller, $method, $id);

                case 'play-count':
                    if ($method === 'POST') {
                        return $controller->updatePlayCount();
                    }
                    ApiResponsePlayer::methodNotAllowed();

                case 'recently-played':
                    if ($method === 'GET') {
                        return $controller->getRecentlyPlayed();
                    }
                    ApiResponsePlayer::methodNotAllowed();

                default:
                    ApiResponsePlayer::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur interne du serveur');
        }
    }

    private function handleQueue($controller, $method, $id)
    {
        switch ($method) {
            case 'GET':
                return $controller->getQueue();
            case 'POST':
                return $controller->createQueue();
            case 'PUT':
                return $controller->updateQueue();
            case 'DELETE':
                return $controller->clearQueue();
            default:
                ApiResponsePlayer::methodNotAllowed();
        }
    }
}
