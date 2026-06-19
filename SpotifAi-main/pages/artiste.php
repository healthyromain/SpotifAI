<?php
require_once __DIR__ . '/../includes/db.php';

// Récupérer le user_id depuis les paramètres de l'URL
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;

// Initialiser les données
$user = null;
$tracks = [];
$playlists = [];
$podcasts = [];

if ($userId) {
    $pdo = get_db_connection();
    
    // Récupérer les infos de l'utilisateur
    $stmt = $pdo->prepare("SELECT user_id, username, prenom, nom, email, photo FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        // Utilisateur non trouvé
        echo "<main class='artiste-page'><p>Utilisateur non trouvé</p></main>";
        exit;
    }
    
    // Récupérer les pistes de l'artiste (via music_artists)
    $stmt = $pdo->prepare("
        SELECT 
            t.track_id,
            t.title,
            t.duration,
            t.file_url,
            a.cover_url AS cover
        FROM music_artists ma
        LEFT JOIN music_artist_performs_track mapt ON ma.artist_id = mapt.artist_id
        LEFT JOIN tracks t ON mapt.track_id = t.track_id
        LEFT JOIN albums a ON a.album_id = t.album_id
        WHERE ma.user_id = ? AND t.track_id IS NOT NULL
        ORDER BY t.track_id ASC
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $tracks = $stmt->fetchAll();
    
    // Récupérer les playlists de l'utilisateur
    $stmt = $pdo->prepare("
        SELECT 
            p.playlist_id,
            p.title,
            p.cover_url,
            COUNT(pi.track_id) AS track_count
        FROM playlists p
        LEFT JOIN playlist_items pi ON pi.playlist_id = p.playlist_id
        WHERE p.user_id = ?
        GROUP BY p.playlist_id
        ORDER BY p.date_created DESC
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $playlists = $stmt->fetchAll();
    
    // Récupérer les podcasts de l'utilisateur (via podcast_creators)
    $stmt = $pdo->prepare("
        SELECT 
            p.podcast_id,
            p.title,
            p.cover_url,
            p.description,
            e.file_url,
            e.episode_id
        FROM podcast_creators pc
        LEFT JOIN podcasts p ON pc.creator_id = p.creator_id
        LEFT JOIN episodes e ON p.podcast_id = e.podcast_id
        WHERE pc.user_id = ? AND p.podcast_id IS NOT NULL
        ORDER BY p.created_date DESC, e.episode_number ASC
        LIMIT 10
    ");
    $stmt->execute([$userId]);
    $podcastsRaw = $stmt->fetchAll();
    
    // Dédupliquer les podcasts (garder que le premier épisode)
    $podcasts = [];
    $seenPodcasts = [];
    foreach ($podcastsRaw as $podcast) {
        if (!isset($seenPodcasts[$podcast['podcast_id']])) {
            $podcasts[] = $podcast;
            $seenPodcasts[$podcast['podcast_id']] = true;
        }
    }
}
?>

<main class="artiste-page">
  <div class="artiste-banner">
    <div class="artiste-header-info">
      <h1 class="artiste-name"><?= $user ? htmlspecialchars(strtoupper($user['username'])) : 'Utilisateur inconnu' ?></h1>
      <?php if ($user && $user['prenom']): ?>
        <p class="artiste-fullname"><?= htmlspecialchars($user['prenom']) ?><?= $user['nom'] ? ' ' . htmlspecialchars($user['nom']) : '' ?></p>
      <?php endif; ?>
    </div>
  </div>
  
  <div class="artiste-inner">
    <?php if (!empty($tracks)): ?>
    <section class="popular-tracks">
      <h2>Pistes populaires</h2>
      <div class="tracks-list">
        <?php foreach ($tracks as $index => $track): ?>
        <div class="track-item" style="cursor: pointer;" onclick="playMedia('<?= $base . htmlspecialchars($track['file_url'] ?? '') ?>', '<?= htmlspecialchars($track['title']) ?>', '<?= htmlspecialchars($user['username']) ?>', '<?= $base . htmlspecialchars($track['cover'] ?? '/assets/img/default_cover.png') ?>')">
          <span class="track-number"><?= $index + 1 ?></span>
          <img class="track-cover" src="<?= $base . (!empty($track['cover']) ? htmlspecialchars($track['cover']) : '/assets/img/default_cover.png') ?>" alt="Cover" width="50" height="50" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';">
          <div class="track-info">
            <h3 class="track-title"><?= htmlspecialchars($track['title']) ?></h3>
          </div>
          <div class="t-add-container">
            <button class="t-add" data-track-id="<?= htmlspecialchars($track['track_id']) ?>">
              <img src="<?= $base ?>/assets/img/Creer.png" alt="Ajouter" />
            </button>
            <div class="playlist-dropdown" id="dropdown-<?= htmlspecialchars($track['track_id']) ?>" style="display: none;">
              <div class="playlist-dropdown-content">
                <div class="loading">Chargement des playlists...</div>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($playlists)): ?>
    <section class="playlists-section">
      <div class="section-header">
        <h2>Playlists</h2>
      </div>
      <div class="playlists-grid">
        <?php foreach ($playlists as $playlist): ?>
        <div class="playlist-item">
          <a href="index.php?page=playlist&id=<?= htmlspecialchars($playlist['playlist_id']) ?>">
            <img class="playlist-cover" src="<?= $base . (!empty($playlist['cover_url']) ? htmlspecialchars($playlist['cover_url']) : '/assets/img/default_cover.png') ?>" alt="<?= htmlspecialchars($playlist['title']) ?>" width="150" height="150" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';">
            <h3 class="playlist-title"><?= htmlspecialchars($playlist['title']) ?></h3>
            <p class="playlist-count"><?= $playlist['track_count'] . ' titre' . ($playlist['track_count'] > 1 ? 's' : '') ?></p>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($podcasts)): ?>
    <section class="podcasts-section">
      <div class="section-header">
        <h2>Podcasts</h2>
      </div>
      <div class="podcasts-grid">
        <?php foreach ($podcasts as $podcast): ?>
        <div class="podcast-item" style="cursor: pointer;" onclick="playMedia('<?= $base . htmlspecialchars($podcast['file_url'] ?? '') ?>', '<?= htmlspecialchars($podcast['title']) ?>', '<?= htmlspecialchars($user['username']) ?>', '<?= $base . htmlspecialchars($podcast['cover_url'] ?? '/assets/img/default_cover.png') ?>'); setTimeout(function() { window.location.href='index.php?page=podcast&id=<?= htmlspecialchars($podcast['podcast_id']) ?>'; }, 500);">
          <img class="podcast-cover" src="<?= $base . (!empty($podcast['cover_url']) ? htmlspecialchars($podcast['cover_url']) : '/assets/img/default_cover.png') ?>" alt="<?= htmlspecialchars($podcast['title']) ?>" width="150" height="150" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';">
          <h3 class="podcast-title"><?= htmlspecialchars($podcast['title']) ?></h3>
          <?php if (!empty($podcast['description'])): ?>
          <p class="podcast-description"><?= htmlspecialchars(substr($podcast['description'], 0, 100)) ?>...</p>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>
    
    <?php if (empty($tracks) && empty($playlists) && empty($podcasts)): ?>
    <div class="no-content">
      <p>Cet utilisateur n'a pas de contenu à afficher.</p>
    </div>
    <?php endif; ?>
  </div>
</main>

<!-- Passer l'ID utilisateur connecté pour le gestionnaire de playlists -->
<script>
  window.BASE_URL = '<?= $base ?>';
  window.USER_ID = <?= isset($_SESSION['user']['user_id']) ? (int)$_SESSION['user']['user_id'] : 'null' ?>;
</script>

<!-- Charger le player centralisé -->
<script src="/assets/js/player.js"></script>
<script src="/assets/js/playlist-manager.js"></script>

<!-- Initialiser le gestionnaire de playlists -->
<script>
  const playlistManager = new PlaylistManager(window.BASE_URL);
</script>