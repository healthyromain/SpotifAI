// Accueil.js
// Gestion du défilement horizontal pour les sections de playlists/podcasts
(function () {
  function initRow(row) {
    const grid = row.querySelector(".playlist-grid.scrollable");
    const btnLeft = row.querySelector(".scroll-btn.left");
    const btnRight = row.querySelector(".scroll-btn.right");

    if (!grid || !btnLeft || !btnRight) return;

    const scrollAmount = () => {
      return Math.max(240, Math.round(grid.clientWidth * 0.6));
    };

    function updateButtons() {
      const hasOverflow = grid.scrollWidth > grid.clientWidth + 2;

      if (!hasOverflow) {
        btnLeft.style.display = "none";
        btnRight.style.display = "none";
        return;
      }

      btnLeft.style.display = grid.scrollLeft > 8 ? "flex" : "none";

      const atEnd = grid.scrollWidth - grid.clientWidth - grid.scrollLeft > 8;
      btnRight.style.display = atEnd ? "flex" : "none";
    }

    btnLeft.addEventListener("click", () => {
      grid.scrollBy({ left: -scrollAmount(), behavior: "smooth" });
    });

    btnRight.addEventListener("click", () => {
      grid.scrollBy({ left: scrollAmount(), behavior: "smooth" });
    });

    grid.addEventListener("scroll", updateButtons);
    window.addEventListener("resize", updateButtons);

    requestAnimationFrame(() => setTimeout(updateButtons, 50));
  }

  document.querySelectorAll(".playlist-row").forEach((row) => {
    if (row.querySelector(".playlist-grid.scrollable")) {
      initRow(row);
    }
  });
})();

// Charger le module player.js
import("./player.js");

// Fonction utilitaire pour générer la queue depuis la page d'accueil
function getAccueilTracksQueue() {
  // On récupère tous les boutons musicaux visibles (hors playlists)
  const btns = Array.from(document.querySelectorAll(".cover-btn[data-file]"));
  return btns.map((btn) => ({
    file: btn.dataset.file,
    title: btn.dataset.title,
    artist: btn.dataset.artist,
    cover: btn.dataset.cover,
    type: btn.dataset.type,
    podcast_id: btn.dataset.podcastId,
  }));
}

// Ajout à la file d'attente depuis un bouton spécifique
// (ex: bouton .cover-btn-add ou similaire à ajouter dans le HTML)
document.addEventListener("click", (e) => {
  const addBtn = e.target.closest(".cover-btn-add");
  if (addBtn && addBtn.dataset.file) {
    if (window.addToPlayerQueue) {
      window.addToPlayerQueue({
        file: addBtn.dataset.file,
        title: addBtn.dataset.title,
        artist: addBtn.dataset.artist,
        cover: addBtn.dataset.cover,
        type: addBtn.dataset.type,
        podcast_id: addBtn.dataset.podcastId,
      });
    }
    e.stopPropagation();
    e.preventDefault();
    return;
  }
});

// Gestion du clic sur une cover-btn musicale
document.addEventListener("click", (e) => {
  const btn = e.target.closest(".cover-btn");
  if (!btn) return;

  // Si c'est un lien <a>, laisser la navigation normale se faire
  if (btn.tagName === "A") {
    return;
  }

  // Si c'est une musique/podcast (pas une playlist)
  if (btn.dataset.file) {
    const queue = getAccueilTracksQueue();
    const index = queue.findIndex((t) => t.file === btn.dataset.file);
    if (window.setPlayerQueue && index !== -1) {
      window.setPlayerQueue(queue, index);
    } else {
      // fallback : lecture simple
      if (window.playMedia) {
        window.playMedia(
          btn.dataset.file,
          btn.dataset.title,
          btn.dataset.artist,
          btn.dataset.cover
        );
      }
    }
    // Redirection podcast si besoin
    if (btn.dataset.type === "podcast" && btn.dataset.podcastId) {
      setTimeout(() => {
        window.location.href = `/index.php?page=podcast&id=${btn.dataset.podcastId}`;
      }, 150);
    }
    return;
  }

  const title = btn.dataset.title;
  const artist = btn.dataset.artist;
  const cover = btn.dataset.cover;
  const file = btn.dataset.file;
  const type = btn.dataset.type || "music";
  const podcastId = btn.dataset.podcastId;

  const footerTitle = document.getElementById("footer-title");
  const footerArtist = document.getElementById("footer-artist");
  const footerCover = document.getElementById("footer-cover");

  if (footerTitle) footerTitle.textContent = title;
  if (footerArtist) footerArtist.textContent = artist;
  if (footerCover && cover) footerCover.src = cover;

  const audio = document.getElementById("audio-player");
  if (audio && file) {
    audio.src = file;
    audio.play();
  }

  if (type === "podcast" && podcastId) {
    setTimeout(() => {
      window.location.href = `/index.php?page=podcast&id=${podcastId}`;
    }, 150);
  }
});

// Gestion du clic droit (contextmenu) pour ajouter à la file d'attente

document.addEventListener("contextmenu", (e) => {
  const btn = e.target.closest(".cover-btn[data-file]");
  if (btn) {
    e.preventDefault();
    if (window.addToPlayerQueue) {
      window.addToPlayerQueue({
        file: btn.dataset.file,
        title: btn.dataset.title,
        artist: btn.dataset.artist,
        cover: btn.dataset.cover,
        type: btn.dataset.type,
        podcast_id: btn.dataset.podcastId,
      });
      // Optionnel : feedback visuel
      btn.classList.add("added-to-queue");
      setTimeout(() => btn.classList.remove("added-to-queue"), 800);
    }
  }
});

// Gestion du menu contextuel personnalisé pour ajouter à la file d'attente

// Création du menu contextuel
const customContextMenu = document.createElement("div");
customContextMenu.id = "custom-context-menu";
customContextMenu.style.position = "absolute";
customContextMenu.style.display = "none";
customContextMenu.style.zIndex = 9999;
customContextMenu.innerHTML = `<button id="add-to-queue-btn" style="padding:8px 16px;font-size:15px;cursor:pointer;width:100%;background:#222;color:#fff;border:none;border-radius:4px;">Ajouter à la file</button>`;
document.body.appendChild(customContextMenu);

let contextTargetBtn = null;

document.addEventListener("contextmenu", (e) => {
  const btn = e.target.closest(".cover-btn[data-file]");
  if (btn) {
    e.preventDefault();
    contextTargetBtn = btn;
    customContextMenu.style.left = e.pageX + "px";
    customContextMenu.style.top = e.pageY + "px";
    customContextMenu.style.display = "block";
  } else {
    customContextMenu.style.display = "none";
    contextTargetBtn = null;
  }
});

document.addEventListener("click", (e) => {
  // Clic hors menu => ferme
  if (!e.target.closest("#custom-context-menu")) {
    customContextMenu.style.display = "none";
    contextTargetBtn = null;
  }
});

document
  .getElementById("add-to-queue-btn")
  .addEventListener("click", function () {
    if (contextTargetBtn && window.addToPlayerQueue) {
      window.addToPlayerQueue({
        file: contextTargetBtn.dataset.file,
        title: contextTargetBtn.dataset.title,
        artist: contextTargetBtn.dataset.artist,
        cover: contextTargetBtn.dataset.cover,
        type: contextTargetBtn.dataset.type,
        podcast_id: contextTargetBtn.dataset.podcastId,
      });
      // Feedback visuel sécurisé
      if (contextTargetBtn) {
        contextTargetBtn.classList.add("added-to-queue");
        setTimeout(() => {
          if (contextTargetBtn)
            contextTargetBtn.classList.remove("added-to-queue");
        }, 800);
      }
    }
    customContextMenu.style.display = "none";
    contextTargetBtn = null;
  });

// File d'attente globale déplacée dans assets/js/queue.js
