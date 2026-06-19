<?php
/**
 * Script pour définir un utilisateur comme administrateur
 * 
 * Usage : php set_admin.php <email>
 * Exemple : php set_admin.php admin@spotifai.com
 */

require_once __DIR__ . '/../includes/db.php';

if ($argc < 2) {
    echo "Usage: php set_admin.php <email>\n";
    echo "Exemple: php set_admin.php admin@spotifai.com\n";
    exit(1);
}

$email = $argv[1];

try {
    $pdo = get_db_connection();
    
    // Vérifier si l'utilisateur existe
    $stmt = $pdo->prepare("SELECT user_id, username, email, is_admin FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo "❌ Erreur : Aucun utilisateur trouvé avec l'email '$email'\n";
        exit(1);
    }
    
    if ($user['is_admin'] == 1) {
        echo "ℹ️  L'utilisateur {$user['username']} ({$user['email']}) est déjà administrateur.\n";
        exit(0);
    }
    
    // Définir comme admin
    $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    
    echo "✅ L'utilisateur {$user['username']} ({$user['email']}) est maintenant administrateur.\n";
    echo "   Privilèges accordés :\n";
    echo "   - Modifier/supprimer toutes les playlists\n";
    echo "   - Modifier/supprimer tous les tracks\n";
    echo "   - Modifier/supprimer tous les podcasts et épisodes\n";
    echo "   - Accéder à toutes les playlists privées\n";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
