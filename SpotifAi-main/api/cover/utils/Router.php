<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module cover.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, DELETE, OPTIONS
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /upload, /delete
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
        header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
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
            if (preg_match('#/api/cover/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponseCover::badRequest('Resource manquante');
        }

        $resource = $segments[0];
        $id = $segments[1] ?? null;

        try {
            require_once __DIR__ . '/../controllers/CoverController.php';
            $controller = new CoverController();

            switch ($resource) {
                case 'upload':
                    if ($method === 'POST') {
                        return $controller->upload();
                    }
                    ApiResponseCover::methodNotAllowed();

                case 'covers':
                    return $this->handleCovers($controller, $method, $id);

                default:
                    ApiResponseCover::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponseCover::error('Erreur interne du serveur');
        }
    }

    private function handleCovers($controller, $method, $id)
    {
        switch ($method) {
            case 'GET':
                if ($id) {
                    return $controller->show($id);
                } else {
                    return $controller->index();
                }
            case 'DELETE':
                if ($id) {
                    return $controller->destroy($id);
                } else {
                    ApiResponseCover::badRequest('ID requis pour la suppression');
                }
            default:
                ApiResponseCover::methodNotAllowed();
        }
    }
}
