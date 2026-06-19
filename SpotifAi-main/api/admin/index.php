<?php

/**
 * Point d'entrée de l'API Admin
 *
 * Contrôleur principal qui :
 *  - configure le CORS pour les appels frontend
 *  - charge les classes nécessaires (router, auth, controllers)
 *  - gère les erreurs globalement
 *  - dispatch les requêtes vers les bons endpoints
 *
 * Toutes les routes nécessitent d'être admin.
 */

// Configuration CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Range, X-User-Id');
header('Content-Type: application/json; charset=UTF-8');

// Gérer les requêtes OPTIONS (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Autoloader des classes
require_once __DIR__ . '/utils/ApiResponse.php';
require_once __DIR__ . '/utils/JWTAdmin.php';
require_once __DIR__ . '/utils/Auth.php';
require_once __DIR__ . '/utils/Router.php';
require_once __DIR__ . '/controllers/AdminUsersController.php';
require_once __DIR__ . '/controllers/AdminContentController.php';

// Gestion des erreurs globales
set_error_handler(function ($severity, $message, $file, $line) {
    error_log("PHP Error: $message in $file on line $line");
    if (!(error_reporting() & $severity)) {
        return false;
    }
    ApiResponseAdmin::error('Erreur interne du serveur', 500);
});

set_exception_handler(function ($exception) {
    error_log('Uncaught exception: ' . $exception->getMessage());
    ApiResponseAdmin::error('Erreur interne du serveur', 500);
});

try {
    $router = new Router();
    $router->route();
} catch (Exception $e) {
    error_log('Admin API Error: ' . $e->getMessage());
    ApiResponseAdmin::error('Erreur interne du serveur');
}
