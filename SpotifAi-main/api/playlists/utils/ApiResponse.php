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

class ApiResponsePlaylists
{
    public static function success($data = null, $message = '', $statusCode = 200)
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    public static function error($message = 'Une erreur est survenue', $statusCode = 500, $errors = null)
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        $response = [
            'success' => false,
            'message' => $message
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        echo json_encode($response);
        exit;
    }

    public static function created($data = null, $message = 'Ressource créée avec succès')
    {
        self::success($data, $message, 201);
    }

    public static function badRequest($message = 'Requête invalide', $errors = null)
    {
        self::error($message, 400, $errors);
    }

    public static function unauthorized($message = 'Authentification requise')
    {
        self::error($message, 401);
    }

    public static function forbidden($message = 'Accès refusé')
    {
        self::error($message, 403);
    }

    public static function notFound($message = 'Ressource non trouvée')
    {
        self::error($message, 404);
    }

    public static function validationError($message = 'Erreur de validation', $errors = null)
    {
        self::error($message, 422, $errors);
    }

    public static function methodNotAllowed($message = 'Méthode HTTP non autorisée')
    {
        self::error($message, 405);
    }
}
