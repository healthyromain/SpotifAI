<?php

class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$this->normalize($path)] = $handler;
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
        $path = $this->normalize($path);

        $handler = $this->routes[$method][$path] ?? null;

        if (!$handler) {
            http_response_code(404);
            echo "404 Not Found";
            return;
        }

        $handler();
    }

    private function normalize(string $path): string
    {
        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path;
    }
}

$router = new Router();

/**
 * ✅ ENDPOINT API RECHERCHE
 * GET /api/search?resource=all|tracks|artists|albums|playlists|podcasts|episodes&q=...&limit=...&offset=...
 */
$router->get('/api/search', function () {
    require_once __DIR__ . '/includes/ApiResponse.php';

    // tes controllers existants (ceux du zip)
    require_once __DIR__ . '/controllers/MusicController.php';
    require_once __DIR__ . '/controllers/AlbumController.php';
    require_once __DIR__ . '/controllers/ArtistController.php';
    require_once __DIR__ . '/controllers/PlaylistController.php';
    require_once __DIR__ . '/controllers/PodcastController.php';
    require_once __DIR__ . '/controllers/EpisodeController.php';
    require_once __DIR__ . '/controllers/AllController.php';

    try {
        $q = trim($_GET['q'] ?? '');
        $resource = strtolower(trim($_GET['resource'] ?? 'all'));
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));

        $allowed = ['all','tracks','albums','artists','playlists','podcasts','episodes'];
        if (!in_array($resource, $allowed, true)) {
            ApiResponseSearch::error("Ressource invalide: {$resource}", 400, ['allowed' => $allowed]);
        }

        if ($q === '') {
            ApiResponseSearch::success($resource, $q, [], 0, $limit, $offset, '/api/search');
        }

        // ✅ appel DIRECT des controllers
        switch ($resource) {
            case 'tracks':
                $results = MusicController::search($q);
                break;
            case 'albums':
                $results = AlbumController::search($q);
                break;
            case 'artists':
                $results = ArtistController::search($q);
                break;
            case 'playlists':
                $results = PlaylistController::search($q);
                break;
            case 'podcasts':
                $results = PodcastController::search($q);
                break;
            case 'episodes':
                $results = EpisodeController::search($q);
                break;
            case 'all':
            default:
                $results = AllController::search($q);
                break;
        }

        $results = is_array($results) ? $results : [];
        $total = count($results);
        $page = array_slice($results, $offset, $limit);

        ApiResponseSearch::success($resource, $q, $page, $total, $limit, $offset, '/api/search');
    } catch (Throwable $e) {
        ApiResponseSearch::error("Erreur serveur", 500, [
            'exception' => get_class($e),
            'message' => $e->getMessage()
        ]);
    }
});

// Page recherche (route site)
$router->get('/search', function () {
    require __DIR__ . '/includes/search.php';
});

$router->dispatch();
