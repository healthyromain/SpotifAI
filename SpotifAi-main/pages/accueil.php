<?php
require_once __DIR__ . '/../includes/db.php';

$pdo = get_db_connection();

// Musiques
$tracks = $pdo->query("
    SELECT 
        t.track_id,
        t.title AS titre,
        t.file_url,
        a.cover_url AS cover,
        u.username AS artist,
        t.user_id AS artist_user_id
    FROM tracks t
    LEFT JOIN albums a ON a.album_id = t.album_id
    LEFT JOIN users u ON u.user_id = t.user_id
    ORDER BY t.track_id ASC
")->fetchAll();

// Podcasts
$podcasts = $pdo->query("
    SELECT 
        e.episode_id,
        e.podcast_id,
        e.title AS titre,
        e.file_url,
        e.episode_number,
        p.cover_url AS cover,
        u.username AS artist,
        u.user_id AS creator_user_id
    FROM episodes e
    LEFT JOIN podcasts p ON p.podcast_id = e.podcast_id
    LEFT JOIN podcast_creators pc ON pc.creator_id = p.creator_id
    LEFT JOIN users u ON u.user_id = pc.user_id
    ORDER BY e.episode_id ASC
    LIMIT 15
")->fetchAll();

// Récupérer les vraies playlists de l'utilisateur si connecté
$userPlaylists = [];
if (isset($_SESSION['user']['user_id'])) {
  $userId = $_SESSION['user']['user_id'];
  $stmt = $pdo->prepare("
        SELECT 
            p.playlist_id,
            p.title AS titre,
            COALESCE(p.cover_url, '/assets/img/default_cover.png') AS cover_url,
            u.username AS artist,
            u.user_id,
            COUNT(pi.track_id) AS track_count
        FROM playlists p
        LEFT JOIN users u ON u.user_id = p.user_id
        LEFT JOIN playlist_items pi ON pi.playlist_id = p.playlist_id
        WHERE p.user_id = ?
        GROUP BY p.playlist_id
        ORDER BY p.date_created DESC
        LIMIT 15
    ");
  $stmt->execute([$userId]);
  $userPlaylists = $stmt->fetchAll();
}

// Récupérer les playlists publiques populaires
$playlistsPopulaires = $pdo->query("
    SELECT 
        p.playlist_id,
        p.title AS titre,
        COALESCE(p.cover_url, '/assets/img/default_cover.png') AS cover_url,
        u.username AS artist,
        u.user_id,
        COUNT(pi.track_id) AS track_count
    FROM playlists p
    LEFT JOIN users u ON u.user_id = p.user_id
    LEFT JOIN playlist_items pi ON pi.playlist_id = p.playlist_id
    WHERE p.is_public = 1
    GROUP BY p.playlist_id
    ORDER BY track_count DESC, p.date_created DESC
    LIMIT 8
")->fetchAll();

$musiques  = array_slice($tracks, 0, 15);

$sections = [
  "Playlists populaires" => $playlistsPopulaires,
  "Podcasts"             => $podcasts,
  "Écoutés récemment"    => $musiques,
  "Vos playlists"        => $userPlaylists,
];

$heroCover = !empty($tracks) && !empty($tracks[0]['cover'])
  ? $tracks[0]['cover']
  : 'uploads/covers/default.jpg';
?>

<main class="accueil">

  <section class="hero">
    <div class="hero-cover" style="background-image: url('<?= htmlspecialchars($heroCover) ?>');"></div>
    <div class="hero-info">
      <h1 class="hero-title">Hit de l'été</h1>
      <p class="hero-subtitle">Le son le plus caliente pour danser.</p>
      <div class="hero-actions">
        <button class="btn-lecture" onclick="playMedia('<?= htmlspecialchars($tracks[0]['file_url'] ?? '') ?>', '<?= htmlspecialchars($tracks[0]['titre'] ?? '') ?>', '<?= htmlspecialchars($tracks[0]['artist'] ?? 'Créateur inconnu') ?>', '<?= $base . htmlspecialchars($tracks[0]['cover'] ?? '/assets/img/default_cover.png') ?>')">Lecture</button>
      </div>
    </div>
  </section>

  <?php foreach ($sections as $sectionTitre => $items) : ?>

    <?php
    $isPopular       = ($sectionTitre === "Playlists populaires");
    $isPodcasts      = ($sectionTitre === "Podcasts");
    $isRecent        = ($sectionTitre === "Écoutés récemment");
    $isUserPlaylists = ($sectionTitre === "Vos playlists");

    $displayItems = $isPopular ? array_slice($items, 0, 8) : array_slice($items, 0, 15);
    $sectionId = 'sec_' . preg_replace('/[^a-z0-9_]+/i', '_', strtolower($sectionTitre));
    ?>

    <section class="playlist-section 
      <?= $isPopular ? 'popular' : '' ?> 
      <?= $isPodcasts ? 'podcasts' : '' ?> 
      <?= $isRecent ? 'recent' : '' ?> 
      <?= $isUserPlaylists ? 'userplaylists' : '' ?>
    ">
      <h2><?= htmlspecialchars($sectionTitre) ?></h2>

      <?php if ($isPopular): ?>

        <!-- SECTION POPULAIRE : GRILLE CLASSIQUE -->
        <div class="playlist-grid">
          <?php foreach ($displayItems as $item): ?>
            <?php
            $cover = isset($item['playlist_id']) ? (!empty($item['cover_url']) ? $item['cover_url'] : '/assets/img/default_cover.png') : (!empty($item['cover']) ? $item['cover'] : '/assets/img/default_cover.png');


            // Vérifier si c'est une playlist
            if (isset($item['playlist_id'])) {
              // C'est une playlist - rediriger vers la page playlist
            ?>
              <a href="index.php?page=playlist&id=<?= htmlspecialchars($item['playlist_id']) ?>" class="cover-btn popular">
                <div class="cover-placeholder">
                  <img src="<?= $base . htmlspecialchars($cover) ?>" alt="" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';" />
                </div>
                <span class="cover-title"><?= htmlspecialchars($item['titre']) ?></span>
                <span class="cover-subtitle"><?= isset($item['track_count']) ? $item['track_count'] . ' titre' . ($item['track_count'] > 1 ? 's' : '') : '' ?></span>
              </a>
            <?php
            } else {
              // C'est une musique
            ?>
              <button
                class="cover-btn popular"
                data-title="<?= htmlspecialchars($item['titre']) ?>"
                data-artist="<?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?>"
                data-cover="<?= htmlspecialchars($cover) ?>"
                data-file="<?= htmlspecialchars($item['file_url'] ?? '') ?>"
                data-type="music"
                onclick="playMedia(
                  '<?= htmlspecialchars($item['file_url']) ?>',
                  '<?= htmlspecialchars($item['titre']) ?>',
                  '<?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?>',
                  '<?= htmlspecialchars($cover) ?>'
                )">
                <div class="cover-placeholder">
                  <img src="<?= $base . htmlspecialchars($cover) ?>" alt="" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';" />
                </div>
                <span class="cover-title"><?= htmlspecialchars($item['titre']) ?></span>
              </button>
            <?php
            }
            ?>
          <?php endforeach; ?>
        </div>

      <?php else: ?>

        <!-- SECTIONS NON-POPULAR : SCROLL HORIZONTAL -->
        <div class="playlist-row">

          <button class="scroll-btn left" data-target="<?= $sectionId ?>">‹</button>

          <div class="playlist-grid scrollable" data-section="<?= $sectionId ?>">
            <?php foreach ($displayItems as $item): ?>
              <?php
              $cover = isset($item['playlist_id']) ? (!empty($item['cover_url']) ? $item['cover_url'] : '/assets/img/default_cover.png') : (!empty($item['cover']) ? $item['cover'] : '/assets/img/default_cover.png');

              // Vérifier si c'est une playlist
              if ($isUserPlaylists && isset($item['playlist_id'])) {
                // C'est une playlist - rediriger vers la page playlist
              ?>
                <div class="cover-item-wrapper">
                  <a href="index.php?page=playlist&id=<?= htmlspecialchars($item['playlist_id']) ?>" class="cover-btn">
                    <div class="cover-placeholder">
                      <img src="<?= $base . htmlspecialchars($cover) ?>" alt="" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';" />
                    </div>
                    <span class="cover-title"><?= htmlspecialchars($item['titre']) ?></span>
                    <span class="cover-subtitle"><?= isset($item['track_count']) ? $item['track_count'] . ' titre' . ($item['track_count'] > 1 ? 's' : '') : '' ?></span>
                  </a>
                  <?php if (!empty($item['user_id'])): ?>
                    <a href="index.php?page=artiste&user_id=<?= htmlspecialchars($item['user_id']) ?>" class="cover-creator"><?= htmlspecialchars($item['artist']) ?></a>
                  <?php else: ?>
                    <span class="cover-creator"><?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?></span>
                  <?php endif; ?>
                </div>
              <?php
              } else {
                // C'est une musique ou podcast
              ?>
                <div class="cover-item-wrapper">
                  <button
                    class="cover-btn"
                    data-title="<?= htmlspecialchars($item['titre']) ?>"
                    data-artist="<?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?>"
                    data-cover="<?= htmlspecialchars($cover) ?>"
                    data-file="<?= htmlspecialchars($item['file_url'] ?? '') ?>"
                    data-type="<?= $isPodcasts ? 'podcast' : 'music' ?>"
                    <?php if ($isPodcasts && isset($item['podcast_id'])): ?>
                    data-podcast-id="<?= htmlspecialchars($item['podcast_id']) ?>"
                    <?php endif; ?>
                    onclick="playMedia(
                        '<?= htmlspecialchars($item['file_url']) ?>',
                        '<?= htmlspecialchars($item['titre']) ?>',
                        '<?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?>',
                        '<?= htmlspecialchars($cover) ?>'
                      )">
                    <div class="cover-placeholder">
                      <img src="<?= $base . htmlspecialchars($cover) ?>" alt="" onerror="this.onerror=null; this.src='<?= $base ?>/assets/img/default_cover.png';" />
                    </div>
                    <span class="cover-title"><?= htmlspecialchars($item['titre']) ?></span>
                  </button>
                  <?php 
                  // Déterminer l'ID utilisateur pour le lien artiste
                  $userIdToLink = null;
                  if ($isPodcasts && !empty($item['creator_user_id'])) {
                    $userIdToLink = $item['creator_user_id'];
                  } elseif (!$isPodcasts && !empty($item['artist_user_id'])) {
                    $userIdToLink = $item['artist_user_id'];
                  }
                  ?>
                  <?php if (!empty($userIdToLink) && !empty($item['artist'])): ?>
                    <a href="index.php?page=artiste&user_id=<?= htmlspecialchars($userIdToLink) ?>" class="cover-creator"><?= htmlspecialchars($item['artist']) ?></a>
                  <?php else: ?>
                    <span class="cover-creator"><?= htmlspecialchars($item['artist'] ?? 'Créateur inconnu') ?></span>
                  <?php endif; ?>
                </div>
              <?php
              }
              ?>
            <?php endforeach; ?>
          </div>

          <button class="scroll-btn right" data-target="<?= $sectionId ?>">›</button>

        </div>

      <?php endif; ?>

    </section>

  <?php endforeach; ?>

  <!-- Charger le player centralisé -->
  <script src="/assets/js/player.js"></script>

</main>