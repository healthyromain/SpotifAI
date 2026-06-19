<?php

/**
 * Classe Router
 *
 * Gère le routage des requêtes HTTP pour le module utilisateur.
 * Permet de :
 *  - router les requêtes vers les bons contrôleurs
 *  - gérer les CORS pour les requêtes cross-origin
 *  - supporter les méthodes GET, POST, PUT, DELETE, PATCH
 *  - analyser les PATH_INFO et REQUEST_URI
 *
 * Routes disponibles : /auth/* et /profile/*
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
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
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
            if (preg_match('#/api/user/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        $segments = explode('/', $path);

        if (empty($segments[0])) {
            ApiResponseUser::badRequest('Resource manquante');
        }

        try {
            if ($segments[0] === 'auth') {
                $this->handleAuth($method, $segments);
            } elseif ($segments[0] === 'profile') {
                $this->handleProfile($method, $segments);
            } else {
                ApiResponseUser::notFound('Resource non trouvée: ' . $segments[0]);
            }
        } catch (Exception $e) {
            error_log('Router Error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur interne du serveur');
        }
    }

    private function handleAuth($method, $segments)
    {
        require_once __DIR__ . '/../controllers/AuthController.php';
        $controller = new AuthController();

        if (count($segments) < 2) {
            ApiResponseUser::badRequest('Action d\'authentification manquante');
        }

        $action = $segments[1];

        switch ($action) {
            case 'login':
                if ($method === 'POST') {
                    return $controller->login();
                }
                break;
            case 'logout':
                if ($method === 'POST') {
                    return $controller->logout();
                }
                break;
            case 'register':
                if ($method === 'POST') {
                    return $controller->register();
                }
                break;
            case 'verify-email':
                if ($method === 'POST') {
                    return $controller->verifyEmail();
                }
                break;
            case 'forgot-password':
                if ($method === 'POST') {
                    return $controller->forgotPassword();
                }
                break;
            case 'reset-password':
                if ($method === 'POST') {
                    return $controller->resetPassword();
                }
                break;
            default:
                ApiResponseUser::notFound('Action d\'authentification non trouvée: ' . $action);
        }

        ApiResponseUser::methodNotAllowed();
    }

    private function handleProfile($method, $segments)
    {
        require_once __DIR__ . '/../controllers/UserController.php';
        $controller = new UserController();

        // /profile/avatar ou /profile/password ou /profile/{id}
        $subResource = $segments[1] ?? null;

        if ($subResource === 'avatar') {
            switch ($method) {
                case 'GET':
                    $userId = $segments[2] ?? null;
                    return $controller->getAvatar($userId);
                case 'POST':
                    return $controller->uploadAvatar();
                case 'DELETE':
                    return $controller->deleteAvatar();
            }
        } elseif ($subResource === 'password') {
            if ($method === 'PUT') {
                return $controller->changePassword();
            }
        } elseif (is_numeric($subResource)) {
            // GET /profile/{id}
            if ($method === 'GET') {
                return $controller->getProfile($subResource);
            }
        } else {
            // /profile
            switch ($method) {
                case 'GET':
                    return $controller->getProfile();
                case 'PUT':
                case 'PATCH':
                    return $controller->updateProfile();
                case 'DELETE':
                    return $controller->deleteProfile();
            }
        }

        ApiResponseUser::methodNotAllowed();
    }
}
