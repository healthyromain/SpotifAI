<div class="recherche">
  <div class="search-top">
    <div class="best-result">
      <h2>Meilleur résultat</h2>
      <div class="best-link" id="best-result-container">
        <div class="loading">Chargement...</div>
      </div>
    </div>

    <div class="track-list">
      <h2>Titres</h2>
      <ul id="tracks-container">
        <li class="loading">Chargement des titres...</li>
      </ul>
    </div>
  </div>

  <section class="playlists-row">
    <h2>Playlists</h2>
    <div class="playlists-grid" id="playlists-container">
      <div class="loading">Chargement des playlists...</div>
    </div>
  </section>

  <section class="search-podcast-row">
    <h2>Podcasts</h2>
    <div class="search-podcast-grid" id="podcasts-container">
      <div class="loading">Chargement des podcasts...</div>
    </div>
  </section>

</div>

<script>
  // Passer les variables au script recherche.js
  window.BASE_URL = '<?= $base ?>';
  window.SEARCH_QUERY = new URLSearchParams(window.location.search).get('q') || '';
</script>
<script src="<?= $base ?>/assets/js/playlist-manager.js"></script>