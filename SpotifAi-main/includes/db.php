<?php
// Fonction pour obtenir une connexion PDO à la base de données
function get_db_connection()
{
    static $pdo = null;
    if ($pdo) return $pdo;

    // Charger la config depuis secret.php
    require_once __DIR__ . '/../config/secret.php';

    $host = DB_HOST ?? '127.0.0.1';
    $db = DB_NAME ?? 'spotifai';
    $user = DB_USER ?? 'root';
    $pass = DB_PASS ?? '';
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $opt);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }
    return $pdo;
}
