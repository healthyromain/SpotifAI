<?php

/**
 * Point d'entrée de l'API User
 *
 * Contrôleur principal qui :
 *  - charge les classes nécessaires (router, JWT, ApiResponse)
 *  - gère les erreurs globalement
 *  - dispatch les requêtes vers les bons endpoints
 *
 * Gestion de l'authentification et des profils utilisateurs.
 * Routes disponibles : /auth/* et /profile/*
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/utils/ApiResponse.php';
require_once __DIR__ . '/utils/JWTUser.php';
require_once __DIR__ . '/utils/Router.php';

set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function ($exception) {
    error_log('User API Exception: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    ApiResponseUser::error('Erreur interne du serveur');
});

try {
    $router = new Router();
    $router->route();
} catch (Exception $e) {
    error_log('User API Router Error: ' . $e->getMessage());
    ApiResponseUser::error('Erreur interne du serveur');
}
