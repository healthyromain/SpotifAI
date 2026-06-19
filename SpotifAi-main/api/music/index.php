<?php

/**
 * Point d'entrée de l'API Music
 *
 * Contrôleur principal qui :
 *  - configure le CORS pour les appels frontend
 *  - charge les classes nécessaires (router, JWT, controllers)
 *  - gère les erreurs globalement
 *  - dispatch les requêtes vers les bons endpoints
 *
 * Gestion complète du contenu musical (tracks, albums, artistes).
 */

// Configuration CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=UTF-8');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Autoloader des classes
require_once __DIR__ . '/utils/ApiResponse.php';
require_once __DIR__ . '/utils/JWTMusic.php';
require_once __DIR__ . '/utils/Router.php';
require_once __DIR__ . '/controllers/AlbumController.php';
require_once __DIR__ . '/controllers/TrackController.php';
require_once __DIR__ . '/controllers/ArtistController.php';

// Gestion des erreurs globales
set_error_handler(function ($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
    if (!(error_reporting() & $severity)) {
        return false;
    }
    ApiResponseMusic::error('Erreur interne du serveur', 500);
});

set_exception_handler(function ($exception) {
    error_log("Uncaught exception: " . $exception->getMessage());
    ApiResponseMusic::error('Erreur interne du serveur', 500);
});

try {
    $router = new Router();
    $router->route();
} catch (Exception $e) {
    error_log('Music API Error: ' . $e->getMessage());
    ApiResponseMusic::error('Erreur interne du serveur');
}
