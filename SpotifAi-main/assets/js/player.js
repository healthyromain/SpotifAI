// assets/js/player.js
// Module centralisé pour la gestion du player et de la queue

(function () {
  // Liste des tracks en cours (queue)
  let tracksData = [];
  let currentTrackIndex = 0;

  // Expose la queue globalement
  window.setPlayerQueue = function (tracks, startIndex = 0) {
    tracksData = tracks;
    currentTrackIndex = startIndex;
    playTrackByIndex(currentTrackIndex);
  };

  // Joue une track par son index
  function playTrackByIndex(index) {
    if (!tracksData.length || index < 0 || index >= tracksData.length) return;
    currentTrackIndex = index;
    const track = tracksData[index];
    const audioUrl =
      track.file_url || track.file_path || track.audio_url || track.file;
    const coverUrl = track.cover_url || track.cover || "/assets/img/album.png";
    const title = track.title || track.name || "Sans titre";
    const artist = track.artist || "Artiste inconnu";

    // Met à jour l'UI via playMedia si dispo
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
  window.playTrackByIndex = playTrackByIndex;

  // Track suivante (supprime la track courante de la file)
  window.playNextTrack = function () {
    if (tracksData.length > 0) {
      // Supprime la track courante
      tracksData.splice(currentTrackIndex, 1);
      // Si la file n'est pas vide, joue la suivante (même index, car la file a shifté)
      if (tracksData.length > 0) {
        if (currentTrackIndex >= tracksData.length)
          currentTrackIndex = tracksData.length - 1;
        playTrackByIndex(currentTrackIndex);
      } else {
        // Plus rien à jouer
        const audio = document.getElementById("audio-player");
        if (audio) {
          audio.pause();
          audio.src = "";
        }
      }
    }
  };

  // Track précédente
  window.playPrevTrack = function () {
    if (currentTrackIndex > 0) {
      playTrackByIndex(currentTrackIndex - 1);
    }
  };

  // Accès à la queue courante
  window.getPlayerQueue = function () {
    return tracksData;
  };
  window.getCurrentTrackIndex = function () {
    return currentTrackIndex;
  };

  // Ajoute un ou plusieurs titres à la file d'attente (sans doublons)
  window.addToPlayerQueue = function (tracks) {
    if (!Array.isArray(tracks)) tracks = [tracks];
    // On évite les doublons (par file ou file_url)
    const existingFiles = new Set(
      tracksData.map((t) => t.file || t.file_url || t.audio_url),
    );
    const toAdd = tracks.filter((t) => {
      const key = t.file || t.file_url || t.audio_url;
      return key && !existingFiles.has(key);
    });
    tracksData = tracksData.concat(toAdd);
  };

  // Supprime un titre de la file d'attente par son index
  window.removeFromPlayerQueue = function (index) {
    if (typeof index === "number" && index >= 0 && index < tracksData.length) {
      tracksData.splice(index, 1);
      // Si on supprime la track en cours de lecture, on passe à la suivante ou on arrête
      if (index === currentTrackIndex) {
        if (tracksData.length > 0) {
          if (currentTrackIndex >= tracksData.length)
            currentTrackIndex = tracksData.length - 1;
          playTrackByIndex(currentTrackIndex);
        } else {
          const audio = document.getElementById("audio-player");
          if (audio) {
            audio.pause();
            audio.src = "";
          }
        }
      } else if (index < currentTrackIndex) {
        currentTrackIndex--;
      }
    }
  };

  // Ajoute l'écoute automatique de la suivante à la fin de la track
  document.addEventListener("DOMContentLoaded", function () {
    const audio = document.getElementById("audio-player");
    if (audio) {
      audio.addEventListener("ended", function () {
        if (typeof window.playNextTrack === "function") window.playNextTrack();
      });
    }
  });
})();
