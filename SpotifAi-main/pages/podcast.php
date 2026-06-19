<?php
$podcastId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($podcastId <= 0) {
    echo "<p>Podcast invalide.</p>";
    exit;
}

$apiUrl = 'http://web/api/podcast/podcasts/' . $podcastId;
$apiResponse = @file_get_contents($apiUrl);

if (!$apiResponse) {
    echo "<p>Impossible de contacter l'API.</p>";
    exit;
}

$data = json_decode($apiResponse, true);
if (!isset($data['data']['podcast'])) {
    echo "<p>Podcast introuvable.</p>";
    exit;
}

$podcast = $data['data']['podcast'];

$title         = $podcast['title'];
$description   = $podcast['description'] ?? '';
$coverUrl      = $podcast['cover_url'] ?? 'uploads/covers/default.jpg';
$creatorName   = $podcast['podcaster_name'] ?? 'Créateur inconnu';
?>

<main class="podcast-page">

  <div class="podcast-banner">
    <div class="podcast-header">
      <button class="podcast-cover" aria-label="Cover du podcast"
              style="background-image: url('<?= htmlspecialchars($coverUrl) ?>');">
      </button>

      <div class="podcast-meta">
        <span class="podcast-label">PODCAST</span>
        <h1 class="podcast-title"><?= htmlspecialchars($title) ?></h1>
        <p class="podcast-author"><?= htmlspecialchars($creatorName) ?></p>
      </div>
    </div>
  </div>

  <div class="podcast-inner">

    <section class="podcast-description">
      <h2>Description</h2>
      <div class="description-box">
        <p><?= nl2br(htmlspecialchars($description)) ?></p>
      </div>
    </section>

  </div>

</main>
