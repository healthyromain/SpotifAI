<?php

/**
 * Classe Auth
 *
 * Gère l'authentification et les autorisations de l'API admin.
 * Vérifie que l'utilisateur est connecté et possède le rôle 'admin'.
 *
 * Sources d'authentification (par ordre de priorité) :
 *  - Authorization: Bearer <JWT> (production)
 *  - X-User-Id: <id> (dev uniquement)
 *  - ?user_id=<id> (dev uniquement)
 *
 * Bloque automatiquement l'accès si l'utilisateur n'est pas admin.
 */

require_once __DIR__ . '/ApiResponse.php';
require_once __DIR__ . '/JWTAdmin.php';
// Utilise ton helper DB existant (request_db)
require_once __DIR__ . '/../../includes/request.php';

class Auth
{
    public static function getUserIdFromRequest(): ?int
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        $jwtUser = JWTAdmin::getUserFromToken($authHeader);
        if ($jwtUser && isset($jwtUser['user_id'])) {
            return (int)$jwtUser['user_id'];
        }

        // Fallback dev
        $xUserId = $headers['X-User-Id'] ?? $headers['x-user-id'] ?? null;
        if ($xUserId !== null && is_numeric($xUserId)) {
            return (int)$xUserId;
        }

        // Fallback query param (dev)
        if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
            return (int)$_GET['user_id'];
        }

        return null;
    }

    public static function requireAdmin(): array
    {
        $userId = self::getUserIdFromRequest();
        if (!$userId) {
            ApiResponseAdmin::unauthorized("Authentification requise");
        }

        $u = request_db("SELECT user_id, email, username, role FROM users WHERE user_id = ?", [$userId], false);
        if (!$u) {
            ApiResponseAdmin::unauthorized("Utilisateur invalide");
        }

        if (($u['role'] ?? '') !== 'admin') {
            ApiResponseAdmin::forbidden("Accès réservé aux administrateurs");
        }

        return $u;
    }
}
