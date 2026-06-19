<?php
require_once __DIR__ . '/db.php';

// Récupérer l'ID de la playlist "Titres likés" si l'utilisateur est connecté
$likedPlaylistId = null;
if (isset($_SESSION['user']['user_id'])) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT playlist_id FROM playlists WHERE user_id = ? AND title = 'Titres likés' LIMIT 1");
    $stmt->execute([$_SESSION['user']['user_id']]);
    $likedPlaylist = $stmt->fetch();
    if ($likedPlaylist) {
        $likedPlaylistId = $likedPlaylist['playlist_id'];
    }
}

// URL de redirection pour les titres likés
$likedUrl = $likedPlaylistId 
    ? $base . '/index.php?page=playlist&id=' . $likedPlaylistId 
    : $base . '/index.php?page=bibliotheque&section=likes';
?>

<aside class="sidebar">
  <nav class="sidebar-nav">

    <a href="<?= $base ?>/index.php?page=bibliotheque" class="nav-btn" aria-label="Bibliothèque">
      <img src="<?= $base ?>/assets/img/Bibliotheque.png" alt="Bibliothèque">
    </a>

    <a href="<?= $base ?>/index.php?page=creer" class="nav-btn" aria-label="Créer">
      <img src="<?= $base ?>/assets/img/Creer.png" alt="Créer">
    </a>

    <a href="<?= $likedUrl ?>" class="nav-btn" aria-label="Titres likés">
      <img src="<?= $base ?>/assets/img/Titres_likes.png" alt="Titres likés">
    </a>
  </nav>

  <div class="sidebar-covers" id="sidebar-playlists"></div>
</aside>

<script src="<?= $base ?>/assets/js/sidebar.js"></script>
