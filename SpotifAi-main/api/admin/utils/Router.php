<?php

/**
 * Classe Router
 *
 * Routeur RESTful pour l'API admin.
 * Parse l'URL et dispatche vers le bon controller selon la ressource :
 *  - /users -> AdminUsersController
 *  - /tracks, /albums, /playlists -> AdminContentController
 *
 * Gère aussi le CORS et affiche une page d'aide sur la racine.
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
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-User-Id');
        header('Access-Control-Max-Age: 86400');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    private function getPathSegments(): array
    {
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';

        // Compat Apache/Nginx selon config
        if (empty($pathInfo)) {
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            if (preg_match('#/api/admin/(.+)#', $requestUri, $matches)) {
                $pathInfo = '/' . $matches[1];
            }
        }

        $path = trim($pathInfo, '/');
        return $path === '' ? [] : explode('/', $path);
    }

    public function route()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $segments = $this->getPathSegments();

        // /api/admin -> aide
        if (count($segments) === 0 || $segments[0] === '') {
            ApiResponseAdmin::success([
                'endpoints' => [
                    'GET /api/admin/users?query=&role=&limit=10&offset=0' => 'Liste/recherche utilisateurs',
                    'GET /api/admin/users/{user_id}' => 'Détail utilisateur',
                    'PATCH /api/admin/users/{user_id}' => 'Modifier user (role, email_verified, ...)',
                    'GET /api/admin/tracks?query=&artist_id=&album_id=&limit=10&offset=0' => 'Liste tracks (modération)',
                    'PATCH /api/admin/tracks/{track_id}' => 'Modifier track',
                    'DELETE /api/admin/tracks/{track_id}' => 'Supprimer track',
                    'GET /api/admin/albums?query=&artist_id=&limit=10&offset=0' => 'Liste albums (modération)',
                    'PATCH /api/admin/albums/{album_id}' => 'Modifier album',
                    'DELETE /api/admin/albums/{album_id}' => 'Supprimer album',
                    'GET /api/admin/playlists?query=&user_id=&is_public=&limit=10&offset=0' => 'Liste playlists (modération)',
                    'PATCH /api/admin/playlists/{playlist_id}' => 'Modifier playlist',
                    'DELETE /api/admin/playlists/{playlist_id}' => 'Supprimer playlist'
                ]
            ], 'Admin API');
        }

        $resource = $segments[0] ?? '';

        // Toutes les routes admin => admin required
        $adminUser = Auth::requireAdmin();

        try {
            switch ($resource) {
                case 'users': {
                        $controller = new AdminUsersController($adminUser);

                        // /users
                        if (count($segments) === 1) {
                            if ($method === 'GET') return $controller->listUsers();
                            ApiResponseAdmin::methodNotAllowed();
                        }

                        // /users/{id}
                        $id = $segments[1] ?? null;
                        if (!$id || !is_numeric($id)) ApiResponseAdmin::badRequest('ID utilisateur invalide');

                        if ($method === 'GET') return $controller->getUser((int)$id);
                        if ($method === 'PATCH') return $controller->updateUser((int)$id);

                        ApiResponseAdmin::methodNotAllowed();
                    }

                case 'tracks': {
                        $controller = new AdminContentController($adminUser);

                        if (count($segments) === 1) {
                            if ($method === 'GET') return $controller->listTracks();
                            ApiResponseAdmin::methodNotAllowed();
                        }

                        $id = $segments[1] ?? null;
                        if (!$id || !is_numeric($id)) ApiResponseAdmin::badRequest('ID track invalide');

                        if ($method === 'PATCH') return $controller->updateTrack((int)$id);
                        if ($method === 'DELETE') return $controller->deleteTrack((int)$id);

                        ApiResponseAdmin::methodNotAllowed();
                    }

                case 'albums': {
                        $controller = new AdminContentController($adminUser);

                        if (count($segments) === 1) {
                            if ($method === 'GET') return $controller->listAlbums();
                            ApiResponseAdmin::methodNotAllowed();
                        }

                        $id = $segments[1] ?? null;
                        if (!$id || !is_numeric($id)) ApiResponseAdmin::badRequest('ID album invalide');

                        if ($method === 'PATCH') return $controller->updateAlbum((int)$id);
                        if ($method === 'DELETE') return $controller->deleteAlbum((int)$id);

                        ApiResponseAdmin::methodNotAllowed();
                    }

                case 'playlists': {
                        $controller = new AdminContentController($adminUser);

                        if (count($segments) === 1) {
                            if ($method === 'GET') return $controller->listPlaylists();
                            ApiResponseAdmin::methodNotAllowed();
                        }

                        $id = $segments[1] ?? null;
                        if (!$id || !is_numeric($id)) ApiResponseAdmin::badRequest('ID playlist invalide');

                        if ($method === 'PATCH') return $controller->updatePlaylist((int)$id);
                        if ($method === 'DELETE') return $controller->deletePlaylist((int)$id);

                        ApiResponseAdmin::methodNotAllowed();
                    }

                default:
                    ApiResponseAdmin::notFound('Resource non trouvée: ' . $resource);
            }
        } catch (Exception $e) {
            error_log('Admin Router Error: ' . $e->getMessage());
            ApiResponseAdmin::error('Erreur interne du serveur');
        }
    }
}
