<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module playlists.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, PUT, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /, /{id}, /{id}/tracks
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
            if (preg_match('#/api/playlists/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponsePlaylists::badRequest('Resource manquante');
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;
        $action = $segments[2] ?? null;

        try {
            require_once __DIR__ . '/../controllers/PlaylistController.php';
            $controller = new PlaylistController();

            // Routes spéciales
            if ($resource === 'user' && $action === 'playlists') {
                if ($method === 'GET') {
                    return $controller->getUserPlaylists();
                }
            }

            // Routes playlists
            if ($id && $action) {
                // Actions sur une playlist spécifique
                switch ($action) {
                    case 'tracks':
                        return $this->handlePlaylistTracks($controller, $method, $id);
                    case 'duplicate':
                        if ($method === 'POST') {
                            return $controller->duplicate($id);
                        }
                        ApiResponsePlaylists::methodNotAllowed();
                    case 'reorder':
                        if ($method === 'PUT') {
                            return $controller->reorder($id);
                        }
                        ApiResponsePlaylists::methodNotAllowed();
                    default:
                        ApiResponsePlaylists::notFound('Action non trouvée');
                }
            }

            // CRUD standard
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
                    }
                    ApiResponsePlaylists::badRequest('ID requis pour la modification');
                case 'DELETE':
                    if ($id) {
                        return $controller->destroy($id);
                    }
                    ApiResponsePlaylists::badRequest('ID requis pour la suppression');
                default:
                    ApiResponsePlaylists::methodNotAllowed();
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur interne du serveur');
        }
    }

    private function handlePlaylistTracks($controller, $method, $playlistId)
    {
        switch ($method) {
            case 'GET':
                return $controller->getTracks($playlistId);
            case 'POST':
                return $controller->addTrack($playlistId);
            case 'DELETE':
                return $controller->removeTrack($playlistId);
            default:
                ApiResponsePlaylists::methodNotAllowed();
        }
    }
}
