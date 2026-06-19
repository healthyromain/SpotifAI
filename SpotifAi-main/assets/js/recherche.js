(function () {
  // URL de base et requête de recherche (injectées côté page)
  const BASE_URL = window.BASE_URL || "";
  const SEARCH_QUERY = window.SEARCH_QUERY || "";

  // Conteneurs nécessaires à l’affichage
  const containers = {
    best: document.getElementById("best-result-container"),
    titles: document.getElementById("tracks-container"), // Colonne "Titres"
    playlists: document.getElementById("playlists-container"), // Catégorie "Playlists"
    podcasts: document.getElementById("podcasts-container"),
  };

  // Cache mémoire des résultats pour piloter le player du "meilleur résultat"
  let _albums = [];
  let _podcasts = [];
  let _tracks = [];
  let _episodes = [];

  // Index pour récupérer rapidement cover/infos parent
  let _albumById = new Map();
  let _podcastById = new Map();

  // Vérification des conteneurs
  if (!containers.best || !containers.titles || !containers.playlists || !containers.podcasts) {
    console.error("[Recherche.js] Conteneurs manquants dans le DOM");
    console.error(
      "best:",
      !!containers.best,
      "titles:",
      !!containers.titles,
      "playlists:",
      !!containers.playlists,
      "podcasts:",
      !!containers.podcasts
    );
    return;
  }

  // État vide si la recherche est vide
  if (!SEARCH_QUERY || SEARCH_QUERY.trim().length === 0) {
    displayEmptyState();
    return;
  }

  // Clic sur le bouton play du "meilleur résultat" (pilotage du player selon player.js)
  containers.best.addEventListener("click", function (e) {
    const btn = e.target.closest(".best-play");
    if (!btn) return;

    const type = btn.getAttribute("data-type");
    const id = btn.getAttribute("data-id");
    if (!type || !id) return;

    playBestResult(type, id);
  });

  // Lancement de la recherche
  performSearch();

  // Requête vers l’API + rendu des sections
  async function performSearch() {
    try {
      const apiUrl = `${BASE_URL}/api/search/search.php?q=${encodeURIComponent(
        SEARCH_QUERY
      )}&limit=200`;

      const response = await fetch(apiUrl);
      if (!response.ok) throw new Error(`Erreur API: ${response.status}`);

      const result = await response.json();
      if (result.error) {
        displayError(result.error.message || "Erreur API");
        return;
      }

      const data = result.data || [];

      // Résultats par type
      _albums = data.filter((item) => item.type === "album");
      _podcasts = data.filter((item) => item.type === "podcast");
      _playlists = data.filter((item) => item.type === "playlist");
      _tracks = data.filter((item) => item.type === "track");
      _episodes = data.filter((item) => item.type === "episode");

      // Index parents pour récupérer cover/infos associées
      _albumById = new Map(_albums.map((a) => [String(a.album_id || a.id), a]));
      _podcastById = new Map(_podcasts.map((p) => [String(p.podcast_id || p.id), p]));

      // Meilleur résultat : album prioritaire, sinon podcast
      const bestItem = pickBestItem(_albums, _podcasts);
      displayBestResult(bestItem);

      // Titres : tracks uniquement, structure conservée pour que le + reste fonctionnel
      displayTitlesTracks(_tracks, _albumById);

      // Catégories dédiées : Playlists cliquables + Podcasts
      displayPlaylists(_playlists);
      displayPodcasts(_podcasts);
    } catch (e) {
      console.error("[Recherche.js] Erreur:", e);
      displayError("Erreur lors de la récupération des résultats");
    }
  }

  // Lancement du player pour le meilleur résultat (album -> tracks de l’album, podcast -> episodes du podcast)
  function playBestResult(type, id) {
    // Si le module player.js n’est pas présent, on ne fait rien
    if (typeof window.setPlayerQueue !== "function") {
      console.warn("[Recherche.js] player.js non détecté (window.setPlayerQueue manquant).");
      return;
    }

    // Lecture d’un album : on construit la queue avec les tracks dont album_id correspond
    if (type === "album") {
      const album = _albumById.get(String(id));
      const coverUrl = album ? buildCoverUrl(album.cover_url) : `${BASE_URL}/assets/img/album.png`;
      const albumTitle = album?.title || "Sans titre";

      const tracksOfAlbum = _tracks
        .filter((t) => String(t.album_id || "") === String(id))
        .map((t) => ({
          file_url: t.file_url || t.file_path || t.audio_url || t.file,
          cover_url: coverUrl,
          title: t.title || t.name || albumTitle,
          artist: t.artist || album?.artist || "Artiste inconnu",
        }))
        .filter((t) => !!t.file_url);

      // Si aucune track trouvée dans les résultats de recherche, on tente de jouer la première track disponible
      const fallbackTrack = _tracks
        .map((t) => ({
          file_url: t.file_url || t.file_path || t.audio_url || t.file,
          cover_url: coverUrl,
          title: t.title || t.name || albumTitle,
          artist: t.artist || album?.artist || "Artiste inconnu",
        }))
        .find((t) => !!t.file_url);

      const queue = tracksOfAlbum.length ? tracksOfAlbum : (fallbackTrack ? [fallbackTrack] : []);

      if (queue.length) window.setPlayerQueue(queue, 0);
      return;
    }

    // Lecture d’un podcast : on construit la queue avec les episodes dont podcast_id correspond
    if (type === "podcast") {
      const podcast = _podcastById.get(String(id));
      const coverUrl = podcast ? buildCoverUrl(podcast.cover_url) : `${BASE_URL}/assets/img/album.png`;
      const podcastTitle = podcast?.title || "Podcast";

      const episodesOfPodcast = _episodes
        .filter((ep) => String(ep.podcast_id || "") === String(id))
        .map((ep) => ({
          file_url: ep.file_url || ep.file_path || ep.audio_url || ep.file,
          cover_url: coverUrl,
          title: ep.title || ep.name || podcastTitle,
          artist: podcastTitle,
        }))
        .filter((t) => !!t.file_url);

      if (episodesOfPodcast.length) window.setPlayerQueue(episodesOfPodcast, 0);
      return;
    }
  }

  // Sélection du meilleur résultat : album si possible, sinon podcast
  function pickBestItem(albums, podcasts) {
    if (albums && albums.length > 0) return albums[0];
    if (podcasts && podcasts.length > 0) return podcasts[0];
    return null;
  }

  // Construction d’une URL de cover robuste (BASE_URL + cover_url si relatif)
  function buildCoverUrl(coverUrl) {
    const fallback = `${BASE_URL}/assets/img/default_cover.png`;
    if (!coverUrl || typeof coverUrl !== "string") return fallback;
    if (/^https?:\/\//i.test(coverUrl)) return coverUrl;

    const base = (BASE_URL || "").replace(/\/+$/, "");
    const path = coverUrl.startsWith("/") ? coverUrl : `/${coverUrl}`;
    return `${base}${path}`;
  }

  // Détection du nombre de pistes si l’API renvoie un champ agrégé (pour afficher "Single")
  function getAlbumTrackCount(album) {
    const candidates = [
      album.track_count,
      album.tracks_count,
      album.total_tracks,
      album.nb_tracks,
      album.count_tracks,
    ];
    const found = candidates.find((v) => typeof v === "number" && !Number.isNaN(v));
    return typeof found === "number" ? found : null;
  }

  // Affichage du meilleur résultat (cover cadrée + bouton play piloté par player.js)
  function displayBestResult(bestItem) {
    if (!bestItem) {
      containers.best.innerHTML = '<div class="no-result">Aucun résultat trouvé</div>';
      return;
    }

    const isAlbum = bestItem.type === "album";
    const id = isAlbum
      ? bestItem.album_id || bestItem.id
      : bestItem.podcast_id || bestItem.id;

    const title = bestItem.title || "Sans titre";
    const coverUrl = buildCoverUrl(bestItem.cover_url);

    let label = isAlbum ? "Album" : "Podcast";
    if (isAlbum) {
      const trackCount = getAlbumTrackCount(bestItem);
      if (trackCount === 1) label = "Titre (Single)";
    }

    containers.best.innerHTML = `
      <div class="best-cover" style="
        background-image: url('${coverUrl}');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
      "></div>

      <div class="best-controls">
        <div class="best-info">
          <div class="best-title">${escapeHtml(title)}</div>
          <div class="best-artist">${escapeHtml(label)}</div>
        </div>

        <button class="best-play" data-type="${escapeHtml(bestItem.type)}" data-id="${escapeHtml(String(id))}">
          <img src="${BASE_URL}/assets/img/Play.png" alt="Play" />
        </button>
      </div>
    `;
  }

  // Affichage de la colonne “Titres” : tracks uniquement, DOM conservé pour que le + fonctionne comme avant
  function displayTitlesTracks(tracks, albumById) {
    if (!tracks || tracks.length === 0) {
      containers.titles.innerHTML = '<li class="no-result">Aucun titre</li>';
      return;
    }

    const topThreeTracks = tracks.slice(0, 3);

    containers.titles.innerHTML = topThreeTracks
      .map((track) => {
        const trackId = track.track_id || track.id;
        const title = track.title || "Sans titre";

        const albumId = track.album_id != null ? String(track.album_id) : null;
        const album = albumId ? albumById.get(albumId) : null;
        const coverUrl = album ? buildCoverUrl(album.cover_url) : `${BASE_URL}/assets/img/default_cover.png`;

        return `
          <li>
            <div class="t-left">
              <div class="t-cover" aria-hidden="true" style="
                background-image: url('${coverUrl}');
                background-size: cover;
                background-position: center;
                background-repeat: no-repeat;
              "></div>

              <div class="t-meta">
                ${escapeHtml(title)}<br />
                <small class="artist-name">Titre</small>
              </div>
            </div>

            <!-- Bloc conservé pour respecter la structure attendue, sans afficher de durée -->
            <div class="t-time"></div>

            <div class="t-add-container">
              <button class="t-add" data-track-id="${escapeHtml(String(trackId))}">
                <img src="${BASE_URL}/assets/img/Creer.png" alt="Ajouter">
              </button>

              <div class="playlist-dropdown" id="dropdown-${escapeHtml(String(trackId))}" style="display: none;">
                <div class="playlist-dropdown-content">
                  <div class="loading">Chargement des playlists...</div>
                </div>
              </div>
            </div>
          </li>
        `;
      })
      .join("");
  }

  // Affichage de la grille Playlists : clic vers /index.php?page=playlist&id=<id> (comme la sidebar)
  function displayPlaylists(playlists) {
    if (!playlists || playlists.length === 0) {
      containers.playlists.innerHTML = '<div class="no-result">Aucune playlist trouvée</div>';
      return;
    }

    containers.playlists.innerHTML = playlists
      .slice(0, 10)
      .map((playlist) => {
        const playlistId = playlist.playlist_id || playlist.id;
        const title = playlist.title || "Sans titre";
        const coverUrl = buildCoverUrl(playlist.cover_url);

        return `
          <a href="/index.php?page=playlist&id=${encodeURIComponent(String(playlistId))}" class="playlist-card">
            <div class="playlist-cover" style="
              background-image: url('${coverUrl}');
              background-size: cover;
              background-position: center;
              background-repeat: no-repeat;
            "></div>

            <div class="playlist-title" style="
              font-size: 0.85rem;
              line-height: 1.2;
              margin-top: 6px;
              font-weight: 500;
            ">
              ${escapeHtml(title)}
            </div>
          </a>
        `;
      })
      .join("");
  }

  // Affichage de la grille Podcasts (cover cadrée)
  function displayPodcasts(podcasts) {
    if (!podcasts || podcasts.length === 0) {
      containers.podcasts.innerHTML = '<div class="no-result">Aucun podcast trouvé</div>';
      return;
    }

    containers.podcasts.innerHTML = podcasts
      .slice(0, 10)
      .map((podcast) => {
        const podcastId = podcast.podcast_id || podcast.id;
        const title = podcast.title || "Sans titre";
        const coverUrl = buildCoverUrl(podcast.cover_url);

        return `
          <a class="search-podcast-card" href="#" data-podcast-id="${escapeHtml(String(podcastId))}">
            <div class="search-podcast-cover" style="
              background-image: url('${coverUrl}');
              background-size: cover;
              background-position: center;
              background-repeat: no-repeat;
            "></div>
            <div class="search-podcast-title">${escapeHtml(title)}</div>
          </a>
        `;
      })
      .join("");
  }

  // État vide global
  function displayEmptyState() {
    containers.best.innerHTML = '<div class="no-result">Entrez un terme de recherche</div>';
    containers.titles.innerHTML = '<li class="no-result">Entrez un terme de recherche</li>';
    containers.playlists.innerHTML = '<div class="no-result">Entrez un terme de recherche</div>';
    containers.podcasts.innerHTML = '<div class="no-result">Entrez un terme de recherche</div>';
  }

  // Affichage d’erreur global
  function displayError(message) {
    containers.best.innerHTML = `<div class="error">${escapeHtml(message)}</div>`;
    containers.titles.innerHTML = `<li class="error">${escapeHtml(message)}</li>`;
    containers.playlists.innerHTML = `<div class="error">${escapeHtml(message)}</div>`;
    containers.podcasts.innerHTML = `<div class="error">${escapeHtml(message)}</div>`;
  }

  // Échappement HTML pour sécuriser l’affichage des textes
  function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text ?? "";
    return div.innerHTML;
  }
})();
