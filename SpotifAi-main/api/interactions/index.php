<?php

/**
 * Point d'entrée de l'API Interactions
 *
 * Contrôleur principal qui :
 *  - configure le CORS pour les appels frontend
 *  - charge les classes nécessaires (router, controllers)
 *  - gère les erreurs globalement
 *  - dispatch les requêtes vers les bons endpoints
 *
 * Gestion des interactions utilisateur (likes, follows, favorites, subscriptions).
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
require_once __DIR__ . '/utils/Router.php';
require_once __DIR__ . '/controllers/FavoriteController.php';
require_once __DIR__ . '/controllers/FollowController.php';
require_once __DIR__ . '/controllers/LikeController.php';
require_once __DIR__ . '/controllers/SubscriptionController.php';

// Gestion des erreurs globales
set_error_handler(function ($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
    if (!(error_reporting() & $severity)) {
        return false;
    }
    ApiResponseInteractions::error('Erreur interne du serveur', 500);
});

set_exception_handler(function ($exception) {
    error_log("Uncaught exception: " . $exception->getMessage());
    ApiResponseInteractions::error('Erreur interne du serveur', 500);
});

try {
    $router = new Router();
    $router->route();
} catch (Exception $e) {
    error_log('Interactions API Error: ' . $e->getMessage());
    ApiResponseInteractions::error('Erreur interne du serveur');
}
