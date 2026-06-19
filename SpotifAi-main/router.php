<?php
$page = isset($_GET['page']) ? $_GET['page'] : 'accueil';
$allowed = [
    'accueil',
    'bibliotheque',
    'artiste',
    'abonnement',
    'podcast',
    'playlist',
    'recherche',
    'parametres',
    'inscription',
    'connexion'
];
if (!in_array($page, $allowed)) {
    http_response_code(404);
    echo "<h1>404 - Page non trouvée</h1>";
    exit;
}
$file = __DIR__ . '/pages/' . $page . '.php';
if (is_readable($file)) {
    include $file;
} else {
    http_response_code(500);
    echo "<h1>500 - Erreur interne</h1>";
}
