<?php
/**
 * Script pour retirer les droits administrateur à un utilisateur
 * 
 * Usage : php remove_admin.php <email>
 * Exemple : php remove_admin.php user@spotifai.com
 */

require_once __DIR__ . '/../includes/db.php';

if ($argc < 2) {
    echo "Usage: php remove_admin.php <email>\n";
    echo "Exemple: php remove_admin.php user@spotifai.com\n";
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
    
    if ($user['is_admin'] == 0) {
        echo "ℹ️  L'utilisateur {$user['username']} ({$user['email']}) n'est pas administrateur.\n";
        exit(0);
    }
    
    // Retirer les droits admin
    $stmt = $pdo->prepare("UPDATE users SET is_admin = 0 WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    
    echo "✅ Les droits administrateur ont été retirés à {$user['username']} ({$user['email']}).\n";
    echo "   L'utilisateur a maintenant les privilèges normaux.\n";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
