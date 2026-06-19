<?php

/**
 * Point d'entrée de l'API Playlists
 *
 * Contrôleur RESTful qui :
 *  - gère les opérations CRUD sur les playlists
 *  - gère les tracks au sein des playlists
 *  - valide l'authentification via X-User-ID header
 *  - route vers les contrôleurs appropriés
 *  - supporte les méthodes GET, POST, PUT, DELETE
 *
 * Routes disponibles :
 *  - GET /playlists - Liste des playlists
 *  - POST /playlists - Créer une playlist
 *  - GET /playlists/{id} - Détails d'une playlist
 *  - PUT /playlists/{id} - Modifier une playlist
 *  - DELETE /playlists/{id} - Supprimer une playlist
 *  - GET /playlists/{id}/tracks - Tracks d'une playlist
 *  - POST /playlists/{id}/tracks - Ajouter un track
 *  - DELETE /playlists/{id}/tracks/{trackId} - Retirer un track
 */

require_once __DIR__ . '/utils/ApiResponse.php';
require_once __DIR__ . '/utils/JWTPlaylist.php';
require_once __DIR__ . '/controllers/PlaylistController.php';
require_once __DIR__ . '/controllers/PlaylistTrackController.php';

// Récupérer l'utilisateur depuis les headers
$headers = function_exists('getallheaders') ? getallheaders() : [];
$userId = null;

// Essayer d'abord Authorization Bearer
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
    $userData = JWTPlaylist::getUserFromToken($authHeader);
    if ($userData && isset($userData['user_id'])) {
        $userId = $userData['user_id'];
    }
}

// Fallback X-User-ID
if (!$userId) {
    $userId = $headers['X-User-ID'] ?? $headers['x-user-id'] ?? null;
}

// Fallback query param
if (!$userId && isset($_GET['user_id'])) {
    $userId = $_GET['user_id'];
}

if (!$userId) {
    ApiResponsePlaylists::error('Authentification requise', 401, ['header' => 'X-User-ID ou Authorization manquant']);
}

// Stocker dans $_SERVER pour les controllers
$_SERVER['HTTP_USER_ID'] = $userId;

// Déterminer la méthode HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Parser l'URL pour extraire la ressource et l'ID
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$path = str_replace($scriptName, '', parse_url($requestUri, PHP_URL_PATH));
$path = rtrim($path, '/');
$segments = array_values(array_filter(explode('/', $path)));

// Déterminer la ressource et les IDs
// On est déjà dans /api/playlists, donc segments[0] = playlistId
$playlistId = $segments[0] ?? null;
$subResource = $segments[1] ?? null;
$trackId = $segments[2] ?? null;

// Récupérer le body pour POST/PUT/PATCH
$input = [];
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

try {
    // Routes principales des playlists
    if (!$playlistId || $playlistId === 'index.php') {
        // Collection de playlists
        $controller = new PlaylistController();
        switch ($method) {
            case 'GET':
                // GET /api/playlists - Liste des playlists
                $controller->index();
                break;

            case 'POST':
                // POST /api/playlists - Créer une playlist
                $controller->store();
                break;

            default:
                header('Allow: GET, POST');
                ApiResponsePlaylists::error('Méthode non autorisée [1]', 405, [
                    'allowed' => ['GET', 'POST'],
                    'debug' => ['playlistId' => $playlistId, 'subResource' => $subResource]
                ]);
        }
    } else {
        // Playlist spécifique
        $controller = new PlaylistController();

        // Debug - vérifier les valeurs
        if ($method === 'POST' && $playlistId && $subResource === 'cover') {
            // Force entry into cover upload
            $controller->uploadCover($playlistId);
            exit;
        }

        if (!$subResource) {
            // /api/playlists/{id}
            switch ($method) {
                case 'GET':
                    // GET /api/playlists/{id}
                    $controller->show($playlistId);
                    break;

                case 'PUT':
                case 'PATCH':
                    // PUT/PATCH /api/playlists/{id}
                    $controller->update($playlistId);
                    break;

                case 'DELETE':
                    // DELETE /api/playlists/{id}
                    $controller->destroy($playlistId);
                    break;

                default:
                    header('Allow: GET, PUT, PATCH, DELETE');
                    ApiResponsePlaylists::error('Méthode non autorisée [2]', 405, [
                        'allowed' => ['GET', 'PUT', 'PATCH', 'DELETE'],
                        'debug' => ['playlistId' => $playlistId, 'subResource' => $subResource]
                    ]);
            }
        } else {
            // Sous-ressources
            switch ($subResource) {
                case 'cover':
                    // POST /api/playlists/{id}/cover - Upload cover
                    if ($method === 'POST') {
                        $controller->uploadCover($playlistId);
                    } else {
                        header('Allow: POST');
                        ApiResponsePlaylists::error('Méthode non autorisée [3]', 405, [
                            'allowed' => ['POST'],
                            'debug' => ['playlistId' => $playlistId, 'subResource' => $subResource, 'method' => $method]
                        ]);
                    }
                    break;

                case 'tracks':
                    // Routes pour les tracks de la playlist
                    if (!$trackId) {
                        // /api/playlists/{id}/tracks
                        switch ($method) {
                            case 'GET':
                                // GET /api/playlists/{id}/tracks
                                $tracks = PlaylistTrackController::index($playlistId);
                                ApiResponsePlaylists::success($tracks);
                                break;

                            case 'POST':
                                // POST /api/playlists/{id}/tracks
                                $result = PlaylistTrackController::add($playlistId, $input, $userId);
                                ApiResponsePlaylists::success($result, 201);
                                break;

                            case 'PUT':
                            case 'PATCH':
                                // PUT /api/playlists/{id}/tracks/reorder
                                $tracks = $input['tracks'] ?? null;
                                if (!$tracks) {
                                    ApiResponsePlaylists::error('Liste des tracks requise', 400);
                                }
                                $result = PlaylistTrackController::reorder($playlistId, $tracks, $userId);
                                ApiResponsePlaylists::success($result);
                                break;

                            default:
                                header('Allow: GET, POST, PUT, PATCH');
                                ApiResponsePlaylists::error('Méthode non autorisée', 405, ['allowed' => ['GET', 'POST', 'PUT', 'PATCH']]);
                        }
                    } else {
                        // /api/playlists/{id}/tracks/{trackId}
                        switch ($method) {
                            case 'DELETE':
                                // DELETE /api/playlists/{id}/tracks/{trackId}
                                PlaylistTrackController::remove($playlistId, $trackId, $userId);
                                ApiResponsePlaylists::success(['message' => 'Track retirée de la playlist'], 200);
                                break;

                            default:
                                header('Allow: DELETE');
                                ApiResponsePlaylists::error('Méthode non autorisée', 405, ['allowed' => ['DELETE']]);
                        }
                    }
                    break;

                case 'duplicate':
                    // POST /api/playlists/{id}/duplicate
                    if ($method === 'POST') {
                        $controller->duplicate($playlistId);
                    } else {
                        header('Allow: POST');
                        ApiResponsePlaylists::error('Méthode non autorisée', 405, ['allowed' => ['POST']]);
                    }
                    break;

                default:
                    ApiResponsePlaylists::error('Ressource inconnue', 404, [
                        'resource' => $subResource,
                        'available_resources' => ['tracks', 'duplicate']
                    ]);
            }
        }
    }
} catch (InvalidArgumentException $e) {
    ApiResponsePlaylists::error($e->getMessage(), 400);
} catch (PDOException $e) {
    ApiResponsePlaylists::error('Erreur de base de données', 500, ['type' => 'database_error']);
} catch (Exception $e) {
    // Gérer les exceptions avec code d'erreur personnalisé
    $code = $e->getCode();
    $status = in_array($code, [400, 401, 403, 404, 405, 500]) ? $code : 500;
    ApiResponsePlaylists::error($e->getMessage(), $status);
}
