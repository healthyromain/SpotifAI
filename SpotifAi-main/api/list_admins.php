<?php
/**
 * Script pour lister tous les administrateurs
 * 
 * Usage : php list_admins.php
 */

require_once __DIR__ . '/../includes/db.php';

try {
    $pdo = get_db_connection();
    
    $stmt = $pdo->query("SELECT user_id, username, email, date_created FROM users WHERE is_admin = 1 ORDER BY date_created ASC");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($admins)) {
        echo "ℹ️  Aucun administrateur trouvé.\n";
        echo "   Utilisez 'php set_admin.php <email>' pour créer un admin.\n";
        exit(0);
    }
    
    echo "👥 Liste des administrateurs (" . count($admins) . ") :\n";
    echo str_repeat("-", 80) . "\n";
    printf("%-10s %-20s %-30s %-20s\n", "ID", "Username", "Email", "Créé le");
    echo str_repeat("-", 80) . "\n";
    
    foreach ($admins as $admin) {
        printf(
            "%-10s %-20s %-30s %-20s\n",
            $admin['user_id'],
            $admin['username'],
            $admin['email'],
            date('Y-m-d H:i', strtotime($admin['date_created']))
        );
    }
    
    echo str_repeat("-", 80) . "\n";
    
} catch (Exception $e) {
    echo "❌ Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
