// =========================
// PLAYER AUDIO
// =========================
const audio = document.getElementById("audio-player");
const playBtn = document.getElementById("play-pause-btn");
const playIcon = document.getElementById("play-icon");
const pauseIcon = document.getElementById("pause-icon");

const progressTrack = document.getElementById("progress-track");
const progressFilled = document.getElementById("progress-filled");
const progressHandle = document.getElementById("progress-handle");

const currentTimeEl = document.getElementById("current-time");
const totalTimeEl = document.getElementById("total-time");

const volumeTrack = document.getElementById("volume-track");
const volumeFilled = document.getElementById("volume-filled");
const volumeHandle = document.getElementById("volume-handle");

// =========================
// PLACEHOLDER RESPONSIVE
// =========================
function updateSearchPlaceholder() {
  const searchInput = document.getElementById("search-bar");
  if (!searchInput) return;

  const width = window.innerWidth;
  
  if (width <= 480) {
    searchInput.placeholder = "Rechercher";
  } else if (width <= 700) {
    searchInput.placeholder = "Rechercher...";
  } else if (width <= 900) {
    searchInput.placeholder = "Que souhaitez-vous...";
  } else {
    searchInput.placeholder = "Que souhaitez-vous écouter ?";
  }
}

// Appeler au chargement et au redimensionnement
window.addEventListener("load", updateSearchPlaceholder);
window.addEventListener("resize", updateSearchPlaceholder);

// =========================
// FONCTION GLOBALE : LIRE UNE MUSIQUE / ÉPISODE
// =========================
window.playMedia = function (file, title, artist, cover) {
  const audio = document.getElementById("audio-player");
  const footerTitle = document.getElementById("footer-title");
  const footerArtist = document.getElementById("footer-artist");
  const footerCover = document.getElementById("footer-cover");

  if (!audio) return;

  // Mise à jour du footer
  if (footerTitle) footerTitle.textContent = title || "Sans titre";
  if (footerArtist) footerArtist.textContent = artist || "Inconnu";
  if (footerCover && cover) footerCover.src = cover;

  // Lecture
  audio.src = file;

  // Ne joue que si l’appel vient d’un clic utilisateur
  document.addEventListener("click", () => {
    audio.play().catch(() => {});
  }, { once: true });



  // Sauvegarde immédiate
  localStorage.setItem("player_src", file);
  localStorage.setItem("player_title", title);
  localStorage.setItem("player_artist", artist);
  localStorage.setItem("player_cover", cover);
  localStorage.setItem("player_time", 0);
  localStorage.setItem("player_playing", true);
};

// Protection contre les éléments manquants
if (audio && playBtn && playIcon && pauseIcon) {
  // PLAY / PAUSE
  playBtn.addEventListener("click", () => {
    if (audio.paused) {
      audio.play();
      playIcon.style.display = "none";
      pauseIcon.style.display = "block";
    } else {
      audio.pause();
      playIcon.style.display = "block";
      pauseIcon.style.display = "none";
    }
  });

  // Quand une musique/podcast est chargée
  audio.addEventListener("loadedmetadata", () => {
    totalTimeEl.textContent = formatTime(audio.duration);
  });

  // Mise à jour de la barre d’avancement
  audio.addEventListener("timeupdate", () => {
    const percent = (audio.currentTime / audio.duration) * 100;
    progressFilled.style.width = percent + "%";
    progressHandle.style.left = percent + "%";
    currentTimeEl.textContent = formatTime(audio.currentTime);

    // Sauvegarde continue
    localStorage.setItem("player_time", audio.currentTime);
  });

  // Cliquer sur la barre pour avancer
  progressTrack.addEventListener("click", (e) => {
    const rect = progressTrack.getBoundingClientRect();
    const percent = (e.clientX - rect.left) / rect.width;
    audio.currentTime = percent * audio.duration;
  });

  // Volume - Cliquer sur la barre
  if (volumeTrack && volumeFilled && volumeHandle) {
    let volumeValue = 0.5; //Valeur par défaut 50% du volume
    
    const updateVolume = (percent) => {
      volumeValue = Math.max(0, Math.min(1, percent));
      audio.volume = volumeValue;
      volumeFilled.style.width = (volumeValue * 100) + "%";
      volumeHandle.style.left = (volumeValue * 100) + "%";
      localStorage.setItem("player_volume", volumeValue);
    };

    volumeTrack.addEventListener("click", (e) => {
      const rect = volumeTrack.getBoundingClientRect();
      const percent = (e.clientX - rect.left) / rect.width;
      updateVolume(percent);
    });

    // Glisser le handle
    let isDragging = false;
    
    volumeHandle.addEventListener("mousedown", (e) => {
      isDragging = true;
      e.preventDefault();
    });

    document.addEventListener("mousemove", (e) => {
      if (!isDragging) return;
      const rect = volumeTrack.getBoundingClientRect();
      const percent = (e.clientX - rect.left) / rect.width;
      updateVolume(percent);
    });

    document.addEventListener("mouseup", () => {
      isDragging = false;
    });

    // Restaurer le volume au chargement
    const savedVolume = localStorage.getItem("player_volume");
    if (savedVolume) {
      updateVolume(parseFloat(savedVolume));
    } else {
      updateVolume(0.5);
    }
  }

  // Format mm:ss
  function formatTime(sec) {
    const m = Math.floor(sec / 60);
    const s = Math.floor(sec % 60);
    return m + ":" + (s < 10 ? "0" + s : s);
  }
} // Fin de la protection audio

// =========================
// RESTAURATION DU PLAYER
// =========================
window.addEventListener("load", () => {
  const audio = document.getElementById("audio-player");
  if (!audio) return;

  const src = localStorage.getItem("player_src");
  const title = localStorage.getItem("player_title");
  const artist = localStorage.getItem("player_artist");
  const cover = localStorage.getItem("player_cover");
  const time = parseFloat(localStorage.getItem("player_time") || "0");
  const playing = localStorage.getItem("player_playing") === "true";

  if (src) audio.src = src;
  if (time) audio.currentTime = time;

  if (title) document.getElementById("footer-title").textContent = title;
  if (artist) document.getElementById("footer-artist").textContent = artist;
  if (cover) document.getElementById("footer-cover").src = cover;

  if (playing && src) audio.play();
});

// =========================
// NAVIGATION SPA
// =========================
document.addEventListener("click", async (e) => {
  const link = e.target.closest("a");
  if (!link) return;

  const url = link.getAttribute("href");
  if (!url || !url.startsWith("index.php?page=")) return;

  e.preventDefault();

  // Sauvegarde du player AVANT de changer de page
  if (audio) {
    localStorage.setItem("player_src", audio.src);
    localStorage.setItem("player_time", audio.currentTime);
    localStorage.setItem("player_playing", !audio.paused);
  }

  const response = await fetch(url);
  const text = await response.text();

  const parser = new DOMParser();
  const doc = parser.parseFromString(text, "text/html");
  const newMain = doc.querySelector("main");

  document.querySelector("main").innerHTML = newMain.innerHTML;

  const page = new URLSearchParams(url.split("?")[1]).get("page");
  const script = document.createElement("script");
  script.src = `/assets/js/${page}.js`;
  script.defer = true;
  document.body.appendChild(script);

  history.pushState({}, "", url);
});

window.addEventListener("popstate", async () => {
  const response = await fetch(location.href);
  const text = await response.text();

  const parser = new DOMParser();
  const doc = parser.parseFromString(text, "text/html");
  const newMain = doc.querySelector("main");

  document.querySelector("main").innerHTML = newMain.innerHTML;
});

// =========================
// PROTECTION DES PAGES
// =========================
document.addEventListener("DOMContentLoaded", () => {
  const publicPages = [
    "connexion",
    "inscription",
    "email-verified",
    "reset-password",
  ];
  const currentPage = new URLSearchParams(window.location.search).get("page");

  if (!publicPages.includes(currentPage)) {
    const token = localStorage.getItem("auth_token");

    if (!token) {
      window.location.href = "/?page=connexion";
    }
  }
});

// =========================
// DÉCONNEXION
// =========================
document.addEventListener("DOMContentLoaded", () => {
  const logoutBtn = document.getElementById("logoutBtn");

  if (logoutBtn) {
    logoutBtn.addEventListener("click", () => {
      localStorage.removeItem("auth_token");
      localStorage.removeItem("user_data");

      window.location.href = "/?page=connexion";
    });
  }
});

// =========================
// AFFICHAGE DU PSEUDO DANS LE HEADER
// =========================
document.addEventListener("DOMContentLoaded", () => {
  const pseudoSpan = document.getElementById("user-pseudo");
  if (!pseudoSpan) return;

  const userData = localStorage.getItem("user_data");
  if (!userData) return;

  try {
    const user = JSON.parse(userData);
    const pseudo = user.username || user.pseudo || user.name || null;

    if (pseudo) {
      pseudoSpan.textContent = pseudo;
      pseudoSpan.style.display = "inline-block";
    }
  } catch (e) {
    console.error("Impossible de lire user_data :", e);
  }
});

// =========================
// SIDEBAR
// =========================
function updateSidebarVisibility(page) {
  const sidebar = document.querySelector(".sidebar");

  if (!sidebar) return;

  if (page === "bibliotheque") {
    sidebar.style.display = "none";
  } else {
    sidebar.style.display = "block";
  }
}
