<?php

/**
 * Point d'entrée de l'API Search
 *
 * Contrôleur de recherche unifié qui :
 *  - gère les recherches multi-types (musique, albums, artistes, etc.)
 *  - route vers les contrôleurs spécialisés selon le type
 *  - supporte différentes méthodes de paramètres (PATH_INFO, query string)
 *  - retourne des résultats paginés et triés
 *  - accepte uniquement les requêtes GET
 *
 * Types de recherche disponibles :
 *  - music - Recherche de tracks
 *  - album - Recherche d'albums
 *  - artist - Recherche d'artistes et podcasters
 *  - playlist - Recherche de playlists
 *  - podcast - Recherche de podcasts
 *  - episode - Recherche d'épisodes
 *  - all - Recherche globale tous types
 *
 * Usage : GET /api/search/{type}?q={query}&limit={limit}&offset={offset}
 */

require_once __DIR__ . '/utils/ApiResponse.php';

// Inclure les contrôleurs (qui incluent eux-mêmes les fonctions métier et les includes nécessaires)
require_once __DIR__ . '/controllers/MusicController.php';
require_once __DIR__ . '/controllers/AlbumController.php';
require_once __DIR__ . '/controllers/ArtistController.php';
require_once __DIR__ . '/controllers/PlaylistController.php';
require_once __DIR__ . '/controllers/PodcastController.php';
require_once __DIR__ . '/controllers/EpisodeController.php';
require_once __DIR__ . '/controllers/AllController.php';

// Autoriser uniquement GET pour les recherches
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	header('Allow: GET');
	ApiResponseSearch::error('Méthode non autorisée. Utilisez GET.', 405, ['allowed' => ['GET']]);
}

// Déterminer la ressource recherchée : supporte PATH_INFO ou ?type= ou ?resource=
$resource = '';

if (!empty($_SERVER['PATH_INFO'])) {
	$resource = trim($_SERVER['PATH_INFO'], '/');
} elseif (!empty($_GET['type'])) {
	$resource = $_GET['type'];
} elseif (!empty($_GET['resource'])) {
	$resource = $_GET['resource'];
} else {
	// Essayer d'extraire le segment après /api/search
	$scriptDir = dirname($_SERVER['SCRIPT_NAME']); // ex: /api/search
	$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
	$remainder = substr($uri, strlen($scriptDir));
	$parts = array_values(array_filter(explode('/', $remainder)));
	$resource = $parts[0] ?? '';
}

$resource = strtolower($resource);

// Si le segment ressemble à un fichier (ex: "search.php") ou au nom du script,
// il s'agit probablement de l'entrée elle-même — ignorer et considérer comme "all".
$scriptBasename = strtolower(basename(__FILE__));
$scriptName = strtolower(basename($_SERVER['SCRIPT_NAME'] ?? ''));
if (strpos($resource, '.php') !== false || $resource === $scriptBasename || $resource === $scriptName) {
	$resource = '';
}

// Paramètres communs
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
$offset = isset($_GET['offset']) ? (int) $_GET['offset'] : 0;

$limit = ($limit > 0 && $limit <= 200) ? $limit : 50;
$offset = ($offset >= 0) ? $offset : 0;

// Validation du paramètre de recherche
if ($q === '') {
	ApiResponseSearch::error('Paramètre de recherche manquant. Utilisez ?q=...', 400, ['parameter' => 'q']);
}

if (strlen($q) < 2) {
	ApiResponseSearch::error('Le terme de recherche doit contenir au moins 2 caractères', 400, ['parameter' => 'q', 'min_length' => 2]);
}

if (strlen($q) > 100) {
	ApiResponseSearch::error('Le terme de recherche est trop long (max 100 caractères)', 400, ['parameter' => 'q', 'max_length' => 100]);
}

try {
	switch ($resource) {
		case 'tracks':
			$all_results = MusicController::search($q);
			$type = 'tracks';
			break;

		case 'albums':
			$all_results = AlbumController::search($q);
			$type = 'albums';
			break;

		case 'artists':
			$all_results = ArtistController::search($q);
			$type = 'artists';
			break;

		case 'playlists':
			$all_results = PlaylistController::search($q);
			$type = 'playlists';
			break;

		case 'podcasts':
			$all_results = PodcastController::search($q);
			$type = 'podcasts';
			break;

		case 'episodes':
			$all_results = EpisodeController::search($q);
			$type = 'episodes';
			break;

		case 'all':
		case '':
			$all_results = AllController::search($q);
			$type = 'all';
			break;

		default:
			ApiResponseSearch::error('Ressource inconnue', 404, [
				'resource' => $resource,
				'available_resources' => ['tracks', 'albums', 'artists', 'playlists', 'podcasts', 'episodes', 'all']
			]);
	}

	$total = count($all_results);
	$paged = array_slice($all_results, $offset, $limit);

	// Construire l'URL de base pour la pagination
	$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
	$host = $_SERVER['HTTP_HOST'];
	$script = dirname($_SERVER['SCRIPT_NAME']);
	$baseUrl = $protocol . '://' . $host . $script . ($type !== 'all' ? '/' . $type : '');

	ApiResponseSearch::success($type, $q, $paged, $total, $limit, $offset, $baseUrl);
} catch (PDOException $e) {
	ApiResponseSearch::error($e->getMessage(), 500, ['type' => 'database_error']);
}
