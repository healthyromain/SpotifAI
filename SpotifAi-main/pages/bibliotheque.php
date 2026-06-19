<div class="bibliotheque">
  <div class="library-header">
    <h1>Bibliothèque</h1>
    <div class="library-controls">
      <div class="filter-pills">
        <button class="pill active" data-filter="tout">Tout</button>
        <button class="pill" data-filter="playlist">Playlists</button>
        <button class="pill" data-filter="podcast">Podcasts</button>
      </div>

      <div class="search-area">
        <div class="search-wrapper">
          <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
            <circle cx="11" cy="11" r="6" />
            <line x1="21" y1="21" x2="16.65" y2="16.65" />
          </svg>
          <input class="search-bar-biblio" type="text" placeholder="Que souhaitez-vous écouter ?">
        </div>
        <div class="create-column">
          <button class="btn-sort">Plus récent</button>
          <button onclick="location.href='index.php?page=creer'" class="btn-create">+ Créer</button>
        </div>
      </div>
    </div>
  </div>

  <section class="library-grid">
    <!-- Le contenu sera chargé par JavaScript -->
  </section>
</div>
<script src="/assets/js/bibliotheque.js"></script>