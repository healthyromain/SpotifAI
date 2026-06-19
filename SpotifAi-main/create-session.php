<?php
// Configuration de la session avant de la démarrer
ini_set('session.cookie_lifetime', 86400); // 24 heures
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_path', '/');
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

session_start();

// Vérifier que c'est une requête POST avec du JSON
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['user_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Créer la session utilisateur
$_SESSION['user_id'] = (int)$input['user_id'];
$_SESSION['user'] = [
    'user_id' => (int)$input['user_id'],
    'email' => $input['email'],
    'username' => $input['username'],
    'role' => $input['role']
];

// Forcer l'écriture de la session
session_write_close();
session_start();

echo json_encode(['success' => true, 'session_id' => session_id()]);
