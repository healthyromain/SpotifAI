<?php

/**
 * Classe JWTHelper
 *
 * Gère la création et validation des tokens JWT.
 * Permet de :
 *  - encoder des payloads en JWT avec expiration
 *  - décoder et valider les tokens reçus
 *  - vérifier l'intégrité via HMAC SHA-256
 *  - gérer l'expiration automatique des tokens
 *
 * Utilisé pour l'authentification stateless de l'API.
 */

require_once __DIR__ . '/../../../config/secret.php';

class JWTUser
{
    private static function getSecret()
    {
        return defined('JWT_SECRET') ? JWT_SECRET : 'your-super-secret-jwt-key-change-this-in-production';
    }

    public static function encode($payload, $expiresIn = 3600)
    {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload['exp'] = time() + $expiresIn;
        $payload = json_encode($payload);

        $headerEncoded = self::base64urlEncode($header);
        $payloadEncoded = self::base64urlEncode($payload);

        $signature = hash_hmac('sha256', $headerEncoded . "." . $payloadEncoded, self::getSecret(), true);
        $signatureEncoded = self::base64urlEncode($signature);

        return $headerEncoded . "." . $payloadEncoded . "." . $signatureEncoded;
    }

    public static function decode($jwt)
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new Exception('Token JWT invalide');
        }

        $header = json_decode(self::base64urlDecode($parts[0]), true);
        $payload = json_decode(self::base64urlDecode($parts[1]), true);
        $signatureProvided = $parts[2];

        $signature = hash_hmac('sha256', $parts[0] . "." . $parts[1], self::getSecret(), true);
        $signatureEncoded = self::base64urlEncode($signature);

        if (!hash_equals($signatureEncoded, $signatureProvided)) {
            throw new Exception('Signature JWT invalide');
        }

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token JWT expiré');
        }

        return $payload;
    }

    public static function getUserFromToken($authHeader)
    {
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        $token = substr($authHeader, 7);

        try {
            return self::decode($token);
        } catch (Exception $e) {
            return null;
        }
    }

    private static function base64urlEncode($data)
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode($data)
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}
