<?php
// CONFIG DE BASE
ini_set('session.cookie_lifetime', 86400);
ini_set('session.gc_maxlifetime', 86400);
ini_set('session.cookie_path', '/');
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);

session_start();

$page = isset($_GET['page']) ? $_GET['page'] : 'inscription';
$base = '';

// Liste des pages autorisées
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
  'connexion',
  'email-verified',
  'reset-password',
  'upload',
  'creer',
];

// Liste des pages sans sidebar/footer
$noLayoutPages = ['connexion', 'inscription', 'email-verified', 'reset-password'];
// Liste des pages sans sidebar
$noSidebarPages = ['bibliotheque'];

// Vérifie si la page demandée est valide
$p = in_array($page, $allowed) ? $page : 'inscription';
?>
<!doctype html>
<html lang="fr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>SpotifAi</title>

  <!-- STYLES -->
  <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/header.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/sidebar.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/footer.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/auth.css">
  <?php if (in_array($page, ['email-verified', 'reset-password'])): ?>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/header_email-verif_reset.css">
  <?php endif; ?>
  <!-- STYLE-PAGE -->
  <link rel="stylesheet" href="<?= $base ?>/assets/css/accueil.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/connexion_inscription.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/parametres.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/bibliotheque.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/recherche.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/abonnement.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/artiste.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/email-verified.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/reset-password.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/playlist.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/podcast.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/upload.css">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/creer.css">
</head>

<body>

  <?php
  // ============================
  // HEADER
  // ============================

  if ($page === 'connexion') {
    include __DIR__ . '/includes/header_connexion.php';
  } elseif ($page === 'inscription') {
    include __DIR__ . '/includes/header_inscription.php';
  } elseif ($page === 'email-verified' || $page === 'reset-password') {
    include __DIR__ . '/includes/header_email_verif_reset.php';
  } else {
    include __DIR__ . '/includes/header.php';
  }

  // ============================
  // RÉCUPÉRATION DES PLAYLISTS ET DES PODCASTS POUR LA SIDEBAR
  // ============================

  $playlists = [];

  if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];

    // Appel interne à l’API playlists
    $response = @file_get_contents("http://localhost:8080/api/playlists", false, stream_context_create([
          'http' => [
            'method' => 'GET',
            'header' => "X-User-ID: $userId\r\n",
            'ignore_errors' => true
          ]
        ]));


    if ($response !== false) {
      $json = json_decode($response, true);
      if (isset($json['data']) && is_array($json['data'])) {
        $playlists = $json['data'];
      }
    }
  }

  $podcasts = [];

  if (isset($_SESSION['user_id'])) {
      $userId = $_SESSION['user_id'];

      $response = @file_get_contents("http://localhost:8080/api/podcast", false, stream_context_create([
        'http' => [
          'method' => 'GET',
          'header' => "X-User-ID: $userId\r\n",
          'ignore_errors' => true
        ]
      ]));

      if ($response !== false) {
        $json = json_decode($response, true);
        if (isset($json['data']) && is_array($json['data'])) {
          $podcasts = $json['data'];
        }
      }
  }

  $items = array_merge($playlists, $podcasts);



  // ============================
  // SIDEBAR
  // ============================
  if (!in_array($page, array_merge($noLayoutPages, $noSidebarPages))) {

    include __DIR__ . '/includes/sidebar.php';
  }
  ?>

  <!-- ============================
     CONTENU DE PAGE
============================= -->
  <main>
    <?php include __DIR__ . '/pages/' . $p . '.php'; ?>
  </main>

  <!-- ============================
       FOOTER
  ============================= -->
  <?php
  if (!in_array($page, $noLayoutPages)) {
    include __DIR__ . '/includes/footer.php';
  }
  ?>

  <?php if (!in_array($page, $noLayoutPages)): ?>
    <script src="<?= $base ?>/assets/js/app.js"></script>
  <?php endif; ?>
  <!-- Necessaire pour le hashage des mots de passe -->
  <?php if (in_array($page, ['connexion', 'inscription'])): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.2.0/crypto-js.min.js"></script>
  <?php endif; ?>
  <script src="<?= $base ?>/assets/js/<?= $p ?>.js" defer></script>

</body>

</html>