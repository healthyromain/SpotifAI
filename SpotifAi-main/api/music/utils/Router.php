<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module music.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, PUT, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /tracks, /albums, /artists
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
            if (preg_match('#/api/music/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponseMusic::badRequest('Resource manquante');
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;
        $subresource = $segments[2] ?? null;

        try {
            switch ($resource) {
                case 'albums':
                    return $this->handleAlbums($method, $id, $subresource);
                case 'tracks':
                    return $this->handleTracks($method, $id, $subresource);
                case 'artists':
                    return $this->handleArtists($method, $id, $subresource);
                case 'upload.php':
                case 'upload':
                    return $this->handleUpload($method);
                default:
                    ApiResponseMusic::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponseMusic::error('Erreur interne du serveur');
        }
    }

    private function handleAlbums($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/AlbumController.php';
        $controller = new AlbumController();

        if ($subresource === 'tracks' && $id) {
            if ($method === 'GET') {
                return $controller->getAlbumTracks($id);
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
                    ApiResponseMusic::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseMusic::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponseMusic::methodNotAllowed();
        }
    }

    private function handleTracks($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/TrackController.php';
        $controller = new TrackController();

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
                    ApiResponseMusic::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseMusic::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponseMusic::methodNotAllowed();
        }
    }

    private function handleArtists($method, $id = null, $subresource = null)
    {
        require_once __DIR__ . '/../controllers/ArtistController.php';
        $controller = new ArtistController();

        if ($subresource && $id) {
            if ($method === 'GET') {
                if ($subresource === 'albums') {
                    return $controller->getAlbums($id);
                } elseif ($subresource === 'tracks') {
                    return $controller->getTracks($id);
                }
            } elseif ($subresource === 'follow') {
                if ($method === 'POST') {
                    return $controller->follow($id);
                } elseif ($method === 'DELETE') {
                    return $controller->unfollow($id);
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
                    ApiResponseMusic::badRequest('ID requis pour la modification');
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseMusic::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponseMusic::methodNotAllowed();
        }
    }

    private function handleUpload($method)
    {
        if ($method !== 'POST') {
            ApiResponseMusic::methodNotAllowed();
        }

        // Inclure et exécuter le fichier upload.php
        require_once __DIR__ . '/../upload.php';
    }
}
