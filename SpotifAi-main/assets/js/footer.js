const audio = document.getElementById("audio-player");
const playBtn = document.getElementById("play-pause-btn");
const playIcon = document.getElementById("play-icon");
const pauseIcon = document.getElementById("pause-icon");
const nextBtn = document.getElementById("next-btn");
const prevBtn = document.getElementById("prev-btn");
const repeatBtn = document.getElementById("repeat-btn");
const shuffleBtn = document.getElementById("shuffle-btn");

const titleEl = document.getElementById("footer-title");
const artistEl = document.getElementById("footer-artist");
const coverEl = document.getElementById("footer-cover");

const progressTrack = document.getElementById("progress-track");
const progressFilled = document.getElementById("progress-filled");
const progressHandle = document.getElementById("progress-handle");
const currentTimeEl = document.getElementById("current-time");
const totalTimeEl = document.getElementById("total-time");

const volumeTrack = document.getElementById("volume-track");
const volumeFilled = document.getElementById("volume-filled");
const volumeHandle = document.getElementById("volume-handle");

let playlist = [];
let index = 0;
let isRepeat = false;
let isShuffle = false;

// =======================
// RÉCUPÉRATION PLAYLIST VIA API
// =======================
const userId = window.CURRENT_USER_ID || null;

// adapte l’URL à ton API réelle : /api/music, /api/player, etc.
fetch("http://localhost:8080/api/music", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
    ...(userId ? { "X-User-ID": userId } : {})
  }
})
  .then(res => res.json())
  .then(json => {
    if (!json || !Array.isArray(json.data)) {
      console.warn("Réponse API inattendue pour /api/music", json);
      return;
    }

    // Adapte les noms de champs à ta vraie API
    playlist = json.data.map(t => ({
      id: t.id,
      title: t.title || t.name || "Titre inconnu",
      artist: t.artist || t.creator || "Artiste inconnu",
      src: t.file_path
        ? "uploads/music/" + t.file_path
        : t.src, // si l’API renvoie déjà l’URL complète
      cover: t.cover_path
        ? "uploads/covers/" + t.cover_path
        : "assets/img/default_cover.png"
    }));

    if (playlist.length > 0) {
      loadTrack(index);
    } else {
      console.warn("Playlist vide depuis l’API.");
    }
  })
  .catch(err => {
    console.error("Erreur fetch /api/music :", err);
  });

// =======================
// FONCTIONS PLAYER
// =======================
function loadTrack(i) {
  if (!playlist[i]) return;
  const t = playlist[i];
  audio.src = t.src;
  titleEl.textContent = t.title;
  artistEl.textContent = window.CURRENT_USERNAME || "Utilisateur";
  coverEl.src = t.cover;
  audio.load();
}

function togglePlay() {
  if (!audio.src && playlist.length > 0) {
    loadTrack(index);
  }
  if (audio.paused) {
    audio.play().then(() => {
      playIcon.style.display = "none";
      pauseIcon.style.display = "block";
    }).catch(err => console.error("Erreur lecture:", err));
  } else {
    audio.pause();
    playIcon.style.display = "block";
    pauseIcon.style.display = "none";
  }
}

function nextTrack() {
  if (playlist.length === 0) return;
  if (isShuffle) {
    index = Math.floor(Math.random() * playlist.length);
  } else {
    index = (index + 1) % playlist.length;
  }
  loadTrack(index);
}

function prevTrack() {
  if (playlist.length === 0) return;
  index = (index - 1 + playlist.length) % playlist.length;
  loadTrack(index);
}

// Auto-next
audio.addEventListener("ended", () => {
  if (isRepeat) {
    audio.currentTime = 0;
    audio.play();
  } else {
    nextTrack();
    audio.play();
  }
});

// Boutons
playBtn.addEventListener("click", togglePlay);
nextBtn.addEventListener("click", nextTrack);
prevBtn.addEventListener("click", prevTrack);

repeatBtn.addEventListener("click", () => {
  isRepeat = !isRepeat;
  repeatBtn.style.color = isRepeat ? "#0765c3" : "white";
});

shuffleBtn.addEventListener("click", () => {
  isShuffle = !isShuffle;
  shuffleBtn.style.color = isShuffle ? "#0765c3" : "white";
});

// Progression
audio.addEventListener("timeupdate", () => {
  if (!audio.duration) return;
  const pct = (audio.currentTime / audio.duration) * 100;
  progressFilled.style.width = pct + "%";
  progressHandle.style.left = pct + "%";
  currentTimeEl.textContent = formatTime(audio.currentTime);
  totalTimeEl.textContent = formatTime(audio.duration);
});

progressTrack.addEventListener("click", (e) => {
  if (!audio.duration) return;
  const rect = progressTrack.getBoundingClientRect();
  const pct = (e.clientX - rect.left) / rect.width;
  audio.currentTime = pct * audio.duration;
});

// Volume
volumeTrack.addEventListener("click", (e) => {
  const rect = volumeTrack.getBoundingClientRect();
  const pct = (e.clientX - rect.left) / rect.width;
  const vol = Math.min(Math.max(pct, 0), 1);
  audio.volume = vol;
  volumeFilled.style.width = (vol * 100) + "%";
  volumeHandle.style.left = (vol * 100) + "%";
});

function formatTime(sec) {
  if (isNaN(sec)) return "0:00";
  const m = Math.floor(sec / 60);
  const s = Math.floor(sec % 60).toString().padStart(2, "0");
  return `${m}:${s}`;
}
