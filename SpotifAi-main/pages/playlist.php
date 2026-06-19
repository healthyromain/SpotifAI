<main class="playlist-page">
  <div class="playlist-banner">
    <div class="playlist-header">
      <button class="playlist-cover" aria-label="Cover de la playlist"></button>
      <div class="playlist-meta">
        <span class="playlist-label">PLAYLIST</span>
        <h1 class="playlist-title">Chargement...</h1>
        <p class="playlist-details">...</p>
      </div>
    </div>
  </div>
  <div class="playlist-inner">
    <div class="playlist-actions">
      <div class="playlist-action-group">
        <button class="playlist-btn playlist-btn-play" aria-label="Lire">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
            <path d="M8 5v14l11-7z" />
          </svg>
          Play
        </button>
        <button class="playlist-btn playlist-btn-shuffle" aria-label="Lecture aléatoire">
          <img src="<?= $base ?>/assets/img/aleatoire.png" alt="Aléatoire" width="20" height="20">
          Aléatoire
        </button>
        <button class="playlist-btn playlist-btn-delete" aria-label="Supprimer">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            <line x1="10" y1="11" x2="10" y2="17"></line>
            <line x1="14" y1="11" x2="14" y2="17"></line>
          </svg>
          Supprimer
        </button>
      </div>
      <div class="playlist-tools">
        <div class="playlist-search">
          <svg class="playlist-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="11" cy="11" r="7" />
            <line x1="21" y1="21" x2="16.6" y2="16.6" />
          </svg>
          <input type="text" class="playlist-search-input" placeholder="Que souhaitez-vous écouter ?" aria-label="Rechercher dans la playlist">
        </div>
        <button class="playlist-btn playlist-btn-sort" aria-label="Trier par">Trier par</button>
      </div>
    </div>

    <!-- Les tracks seront chargés dynamiquement par JavaScript -->
    <section class="playlist-tracks">
      <p style="text-align: center; padding: 50px;">Chargement des titres...</p>
    </section>
  </div>
</main>