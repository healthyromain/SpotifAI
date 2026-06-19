// Page: playlist
(function () {
  let playlistData = null;
  let tracksData = [];
  let isOwner = false;
  let playlistId = null;
  let currentTrackIndex = -1;

  // Fonction d'initialisation qui attend que tout soit prêt
  function waitAndInit() {
    // Vérifier que USER_ID est disponible
    if (typeof window.USER_ID === "undefined") {
      // Attendre un peu et réessayer
      setTimeout(waitAndInit, 50);
      return;
    }
    init();
  }

  // Initialiser immédiatement si le DOM est déjà chargé, sinon attendre
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", waitAndInit);
  } else {
    waitAndInit();
  }

  // Initialise la page : récupère l'ID, charge les données et affiche la playlist
  async function init() {
    const urlParams = new URLSearchParams(window.location.search);
    playlistId = urlParams.get("id");

    if (!playlistId) {
      showError("Playlist introuvable");
      return;
    }

    if (!window.USER_ID) {
      showError("Vous devez être connecté pour accéder à cette playlist");
      return;
    }

    try {
      await loadPlaylist();
      renderPlaylist();
      renderTracks();
      setupEvents();
    } catch (error) {
      showError(error.message);
    }
  }

  // Charge les infos de la playlist et ses tracks depuis l'API
  async function loadPlaylist() {
    const [playlistRes, tracksRes] = await Promise.all([
      fetch(`/api/playlists/${playlistId}`, {
        headers: {
          "X-User-ID": window.USER_ID,
        },
      }),
      fetch(`/api/playlists/${playlistId}/tracks`, {
        headers: {
          "X-User-ID": window.USER_ID,
        },
      }),
    ]);

    if (!playlistRes.ok) throw new Error("Playlist non trouvée");
    if (!tracksRes.ok) throw new Error("Erreur de chargement des titres");

    const playlistJson = await playlistRes.json();
    const tracksJson = await tracksRes.json();

    playlistData = playlistJson.data || playlistJson;
    const tracksResult = tracksJson.data || tracksJson;
    tracksData = tracksResult.tracks || [];
    isOwner = playlistData.is_owner || false;
  }

  // Affiche le titre et les détails de la playlist dans l'UI
  function renderPlaylist() {
    const titleEl = document.querySelector(".playlist-title");
    const detailsEl = document.querySelector(".playlist-details");
    const coverEl = document.querySelector(".playlist-cover");

    if (titleEl) titleEl.textContent = playlistData.title;
    if (detailsEl) {
      const count = tracksData.length;
      detailsEl.textContent = `${playlistData.username} • ${count} titre${
        count > 1 ? "s" : ""
      }`;
    }

    if (coverEl) {
      const coverUrl =
        playlistData.cover_url || "/assets/img/default_cover.png";
      coverEl.style.backgroundImage = `url('${coverUrl}')`;
      coverEl.style.backgroundSize = "cover";
      coverEl.style.backgroundPosition = "center";
    }
  }

  // Affiche la liste des tracks de la playlist
  function renderTracks() {
    const container = document.querySelector(".playlist-tracks");
    if (!container) return;

    container.innerHTML = "";

    if (tracksData.length === 0) {
      container.innerHTML = "<p>Aucun titre dans cette playlist.</p>";
      return;
    }

    tracksData.forEach((track, i) => {
      const div = document.createElement("div");
      div.className = "playlist-track-item";
      div.dataset.trackId = track.track_id || track.id;

      const mins = Math.floor((track.duration || 0) / 60);
      const secs = Math.floor((track.duration || 0) % 60);
      const duration = `${mins}:${secs.toString().padStart(2, "0")}`;

      div.innerHTML = `
        <span class="playlist-track-index">${i + 1}</span>
        <img class="playlist-track-cover" src="${
          track.cover_url || "/assets/img/album.png"
        }" alt="Cover" width="40" height="40">
        <div class="playlist-track-main">
          <div class="playlist-track-title">${track.title || "Sans titre"}</div>
        </div>
        <span class="playlist-track-meta">${(
          track.plays || 0
        ).toLocaleString()} écoutes</span>
        <span class="playlist-track-duration">${duration}</span>
        <div class="playlist-track-actions">
          <button class="playlist-track-add" data-track-id="${
            track.track_id || track.id
          }" title="Ajouter à une playlist">
            <img src="/assets/img/Creer.png" alt="+" width="18" height="18">
          </button>
          ${
            isOwner
              ? `<button class="playlist-track-remove" data-track-id="${
                  track.track_id || track.id
                }" title="Retirer de la playlist">×</button>`
              : ""
          }
        </div>
      `;

      container.appendChild(div);
    });
  }

  // Fonction pour jouer une track par son index
  function playTrackByIndex(index) {
    if (index < 0 || index >= tracksData.length) return;

    currentTrackIndex = index;
    const track = tracksData[index];
    const audioUrl = track.file_url || track.file_path || track.audio_url;
    const coverUrl = track.cover_url || "/assets/img/album.png";
    const title = track.title || "Sans titre";
    const artist = track.artist || "Artiste inconnu";

    // Mettre à jour l'interface via playMedia
    if (window.playMedia) {
      window.playMedia(audioUrl, title, artist, coverUrl);
    }

    // Forcer la lecture immédiate
    const audio = document.getElementById("audio-player");
    if (audio) {
      audio.src = audioUrl;
      audio.play().catch((e) => {
        console.error("Erreur lors de la lecture:", e);
      });
    }
  }

  // Fonction pour jouer la track suivante
  function playNextTrack() {
    if (currentTrackIndex < tracksData.length - 1) {
      playTrackByIndex(currentTrackIndex + 1);
    }
  }

  // Configure tous les événements (play, clic track, supprimer, trier)
  function setupEvents() {
    // Configurer l'enchaînement automatique
    const audio = document.getElementById("audio-player");
    if (audio) {
      audio.addEventListener("ended", playNextTrack);
    }
    // Play principal
    const playBtn = document.querySelector(".playlist-btn-play");
    if (playBtn) {
      playBtn.addEventListener("click", () => {
        if (tracksData.length > 0) {
          playTrackByIndex(0);
        }
      });
    }

    // Clic sur track
    const container = document.querySelector(".playlist-tracks");
    if (container) {
      container.addEventListener("click", (e) => {
        const item = e.target.closest(".playlist-track-item");
        if (!item || e.target.closest("button")) return;

        const trackId = item.dataset.trackId;
        const trackIndex = tracksData.findIndex(
          (t) => (t.track_id || t.id) == trackId,
        );
        if (trackIndex !== -1) {
          playTrackByIndex(trackIndex);
        }
      });

      // Supprimer track
      if (isOwner) {
        container.addEventListener("click", async (e) => {
          const btn = e.target.closest(".playlist-track-remove");
          if (!btn) return;

          if (!confirm("Retirer ce titre ?")) return;

          const trackId = btn.dataset.trackId;
          try {
            const res = await fetch(
              `/api/playlists/${playlistId}/tracks/${trackId}`,
              {
                method: "DELETE",
                headers: { "X-User-ID": window.USER_ID },
              },
            );

            if (res.ok) {
              await loadPlaylist();
              renderPlaylist();
              renderTracks();
            } else {
              const data = await res.json();
              alert(data.message || "Erreur lors de la suppression");
            }
          } catch (error) {
            console.error("Erreur suppression:", error);
            alert("Erreur lors de la suppression de la musique");
          }
        });
      }
    }

    // Tri
    const sortBtn = document.querySelector(".playlist-btn-sort");
    if (sortBtn) {
      sortBtn.addEventListener("click", () => {
        const choice = prompt(
          "Trier par:\n1. Titre (A-Z)\n2. Titre (Z-A)\n3. Plus écoutés\n4. Moins écoutés\n5. Durée (courte)\n6. Durée (longue)",
        );

        if (choice) sortTracks(choice);
      });
    }

    // Masquer éléments inutiles (a retirer si on choisi de les implémenter)
    const moreBtn = document.querySelector(".playlist-btn-more");
    const searchEl = document.querySelector(".playlist-search");
    const shuffleBtn = document.querySelector(".playlist-btn-shuffle");
    const downloadBtn = document.querySelector(".playlist-btn-download");

    if (moreBtn) moreBtn.style.display = "none";
    if (searchEl) searchEl.style.display = "none";
    if (shuffleBtn) shuffleBtn.style.display = "none";
    if (downloadBtn) downloadBtn.style.display = "none";

    // Bouton de suppression de playlist
    const deleteBtn = document.querySelector(".playlist-btn-delete");
    if (deleteBtn && isOwner) {
      deleteBtn.addEventListener("click", async () => {
        if (
          !confirm(
            `Êtes-vous sûr de vouloir supprimer la playlist "${playlistData.title}" ?`,
          )
        ) {
          return;
        }

        try {
          const res = await fetch(`/api/playlists/${playlistId}`, {
            method: "DELETE",
            headers: {
              "X-User-ID": window.USER_ID,
            },
          });

          if (res.ok) {
            alert("Playlist supprimée avec succès");
            window.location.href = "/index.php?page=bibliotheque";
          } else {
            const data = await res.json();
            alert(data.message || "Erreur lors de la suppression");
          }
        } catch (error) {
          alert("Erreur lors de la suppression de la playlist");
          console.error(error);
        }
      });
    } else if (deleteBtn && !isOwner) {
      deleteBtn.style.display = "none";
    }
  }

  // Trie les tracks selon le choix de l'utilisateur (titre, écoutes, durée)
  function sortTracks(choice) {
    const sorted = [...tracksData];

    switch (choice) {
      case "1":
        sorted.sort((a, b) => (a.title || "").localeCompare(b.title || ""));
        break;
      case "2":
        sorted.sort((a, b) => (b.title || "").localeCompare(a.title || ""));
        break;
      default:
        return;
    }

    tracksData = sorted;
    renderTracks();
  }

  // Affiche un message d'erreur à l'utilisateur
  function showError(message) {
    const main = document.querySelector(".playlist-page");
    if (main) {
      main.innerHTML = `
        <div style="padding: 50px; text-align: center;">
          <h2>Erreur</h2>
          <p>${message}</p>
        </div>
      `;
    }
  }
})();
