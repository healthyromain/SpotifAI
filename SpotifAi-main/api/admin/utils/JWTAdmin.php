<?php

/**
 * Classe JWTAdmin
 *
 * Gère la création et validation des tokens JWT pour l'authentification.
 * Permet de :
 *  - générer un token JWT signé avec les infos utilisateur
 *  - valider un token (signature + expiration)
 *  - extraire les données user depuis l'header Authorization
 *
 * Les tokens expirent après 7 jours.
 * Utilise HMAC-SHA256 pour la signature.
 */

require_once __DIR__ . '/../../../config/secret.php';

class JWTAdmin
{
    private static function getSecret()
    {
        return defined('JWT_SECRET') ? JWT_SECRET : 'your-super-secret-jwt-key-change-this-in-production';
    }

    public static function generateToken($userId, $email, $username, $role = 'user')
    {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode([
            'user_id' => $userId,
            'email' => $email,
            'username' => $username,
            'role' => $role,
            'iat' => time(),
            'exp' => time() + (7 * 24 * 60 * 60)
        ]);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, self::getSecret(), true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public static function validateToken($token)
    {
        if (!$token) return null;

        $tokenParts = explode('.', $token);
        if (count($tokenParts) !== 3) return null;

        $header = base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[0]));
        $payload = base64_decode(str_replace(['-', '_'], ['+', '/'], $tokenParts[1]));
        $signatureProvided = $tokenParts[2];

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));
        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, self::getSecret(), true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        if ($base64UrlSignature !== $signatureProvided) return null;

        $payloadData = json_decode($payload, true);
        if ($payloadData['exp'] < time()) return null;

        return $payloadData;
    }

    public static function getUserFromToken($authHeader)
    {
        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return null;
        }

        return self::validateToken($matches[1]);
    }
}
