<?php

/**
 * Classe ApiResponse
 *
 * Gère la génération des réponses JSON standardisées de l'API.
 * Fournit des méthodes pour :
 *  - envoyer une réponse de succès avec données
 *  - renvoyer les erreurs courantes (400, 401, 403, 404, 500)
 *  - gérer les codes HTTP et les messages d'erreur
 *
 * Assure une structure cohérente sur toutes les routes de l'API.
 */

class ApiResponseAdmin
{
    public static function success($data = null, $message = '', $statusCode = 200)
    {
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
