<?php

/**
 * Helper pour les vérifications d'administration
 */

require_once __DIR__ . '/../../../includes/db.php';

class AdminHelperPodcast
{
    /**
     * Vérifie si un utilisateur est admin
     */
    public static function isAdmin($userId)
    {
        if (!$userId) {
            return false;
        }

        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE user_id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $user && $user['is_admin'] == 1;
    }

    /**
     * Vérifie si un utilisateur est admin ou propriétaire
     */
    public static function canModify($userId, $ownerId)
    {
        return self::isAdmin($userId) || $userId == $ownerId;
    }
}
