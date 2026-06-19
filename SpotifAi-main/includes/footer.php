<footer class="player-footer">
  <!-- lecteur audio caché -->
  <audio id="audio-player"></audio>

  <div class="player-left">
    <img src="assets/img/default_cover.png" alt="Cover" class="track-cover" id="footer-cover">
    <div class="track-info">
      <span class="track-title" id="footer-title">Nom du morceau</span>
      <span class="track-artist" id="footer-artist">Nom de l'artiste</span>
    </div>
  </div>

  <div class="player-center">
    <div class="controls">
      <button class="icon-btn" aria-label="Précédent" id="prev-btn">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <polygon points="11 19 2 12 11 5 11 19" />
          <polygon points="22 19 13 12 22 5 22 19" />
        </svg>
      </button>
      <button class="icon-btn play-btn" aria-label="Lecture/Pause" id="play-pause-btn">
        <!-- Icône lecture -->
        <svg id="play-icon" viewBox="0 0 24 24" fill="currentColor">
          <polygon points="5 3 19 12 5 21 5 3" />
        </svg>
        <!-- Icône pause (cachée par défaut) -->
        <svg id="pause-icon" viewBox="0 0 24 24" fill="currentColor" style="display:none;">
          <rect x="6" y="4" width="4" height="16" />
          <rect x="14" y="4" width="4" height="16" />
        </svg>
      </button>
      <button class="icon-btn" aria-label="Suivant" id="next-btn">
        <svg viewBox="0 0 24 24" fill="currentColor">
          <polygon points="2 19 11 12 2 5 2 19" />
          <polygon points="13 19 22 12 13 5 13 19" />
        </svg>
      </button>
    </div>

    <div class="progress-wrap">
      <span class="progress-time current" id="current-time">0:00</span>
      <div class="progress-track" id="progress-track">
        <div class="progress-filled" id="progress-filled"></div>
        <div class="progress-handle" id="progress-handle" tabindex="0"></div>
      </div>
      <span class="progress-time total" id="total-time">0:00</span>
    </div>
  </div>

  <div class="player-right">
    <div class="volume-wrap">
      <div class="volume-track" id="volume-track">
        <div class="volume-filled" id="volume-filled"></div>
        <div class="volume-handle" id="volume-handle"></div>
      </div>
    </div>
  </div>
</footer>

<script src="/assets/js/player.js"></script>
<script src="/assets/js/queue.js"></script>
<script>
  window.CURRENT_USERNAME = "<?= $_SESSION['user']['username'] ?? 'Utilisateur' ?>";
</script>