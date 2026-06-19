<?php

/**
 * Classe ApiResponse
 *
 * Cette classe centralise la génération des réponses JSON de l'API.
 * Elle fournit :
 *  - une méthode générique `json()` pour envoyer une réponse JSON standardisée,
 *  - une méthode `error()` pour formater et renvoyer les erreurs API,
 *  - une méthode `success()` pour renvoyer des données paginées avec métadonnées.
 *
 * L'objectif est d'assurer une structure cohérente et uniforme pour toutes
 * les réponses de l'API, tout en gérant les en-têtes HTTP et les codes de statut.
 */

class ApiResponseInteractions
{
    public static function send($success = true, $data = null, $message = '', $errors = [], $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');

        $response = [
            'success' => $success,
            'data' => $data,
            'message' => $message
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success($data = null, $message = '', $statusCode = 200)
    {
        self::send(true, $data, $message, [], $statusCode);
    }

    public static function error($message = 'Une erreur est survenue', $errors = [], $statusCode = 500)
    {
        self::send(false, null, $message, $errors, $statusCode);
    }

    public static function notFound($message = 'Ressource non trouvée')
    {
        self::error($message, [], 404);
    }

    public static function badRequest($message = 'Requête invalide', $errors = [])
    {
        self::error($message, $errors, 400);
    }

    public static function unauthorized($message = 'Authentification requise')
    {
        self::error($message, [], 401);
    }

    public static function forbidden($message = 'Accès refusé')
    {
        self::error($message, [], 403);
    }

    public static function methodNotAllowed($message = 'Méthode non autorisée')
    {
        self::error($message, [], 405);
    }

    public static function validationError($message = 'Données invalides', $errors = [])
    {
        self::error($message, $errors, 422);
    }

    public static function created($data = null, $message = 'Ressource créée')
    {
        self::success($data, $message, 201);
    }
}
