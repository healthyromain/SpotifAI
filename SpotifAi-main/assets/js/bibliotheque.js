// Page: bibliotheque
document.addEventListener("DOMContentLoaded", () => {
  console.log("[Bibliotheque] DOM Content Loaded");
  const buttons = document.querySelectorAll(".filter-pills .pill");
  const sortBtn = document.querySelector(".btn-sort");
  const grid = document.querySelector(".library-grid");
  const searchInput = document.querySelector(".search-bar-biblio");
  const token = localStorage.getItem("auth_token");

  let currentFilter = "tout";
  let sortMode = 0; // 0 = plus récent, 1 = A>Z, 2 = Z>A

  // --- CHARGEMENT DES DONNÉES ---
  async function loadLibraryData() {
    if (!token) {
      grid.innerHTML =
        '<p style="color: white; margin: 2rem;">Connectez-vous pour voir votre bibliothèque.</p>';
      return;
    }

    try {
      // Charger les playlists de l'utilisateur
      const playlistsResponse = await fetch("/api/playlists/", {
        headers: {
          Authorization: `Bearer ${token}`,
        },
      });

      if (playlistsResponse.ok) {
        const playlistsData = await playlistsResponse.json();
        if (playlistsData.success && playlistsData.data) {
          allItems = playlistsData.data.map((playlist) => ({
            id: playlist.playlist_id,
            type: "playlist",
            title: playlist.title,
            subtitle: `${playlist.track_count || 0} titre${
              (playlist.track_count || 0) > 1 ? "s" : ""
            }`,
            coverUrl: playlist.cover_url || "/assets/img/default_cover.png",
            isPublic: playlist.is_public,
            dateCreated: playlist.date_created,
          }));
        }
      }

      renderLibrary();
    } catch (error) {
      console.error("Erreur lors du chargement de la bibliothèque:", error);
      grid.innerHTML =
        '<p style="color: white; margin: 2rem;">Erreur lors du chargement de la bibliothèque.</p>';
    }
  }

  // --- RENDU DE LA BIBLIOTHÈQUE ---
  function renderLibrary() {
    const filteredItems = allItems.filter((item) => {
      return currentFilter === "tout" || currentFilter === item.type;
    });

    // Recherche
    const query = searchInput.value.toLowerCase();
    const searchedItems = filteredItems.filter((item) => {
      return item.title.toLowerCase().includes(query);
    });

    // Tri
    let sortedItems = [...searchedItems];
    if (sortMode === 1) {
      sortedItems.sort((a, b) => a.title.localeCompare(b.title));
    } else if (sortMode === 2) {
      sortedItems.sort((a, b) => b.title.localeCompare(a.title));
    }
    // sortMode === 0 garde l'ordre par date (plus récent)

    // Affichage
    if (sortedItems.length === 0) {
      grid.innerHTML =
        '<p style="color: white; margin: 2rem;">Aucun élément trouvé.</p>';
      return;
    }

    grid.innerHTML = sortedItems
      .map(
        (item) => `
      <div class="album-card" data-type="${item.type}" data-id="${item.id}">
        <div class="album-cover">
          <img src="${item.coverUrl}" alt="${item.title}" />
          <div class="play-overlay">
            <button class="play-btn">▶</button>
          </div>
        </div>
        <div class="album-info">
          <h3 class="album-title">${item.title}</h3>
          <p class="album-subtitle">${item.subtitle}${
          item.isPublic !== undefined
            ? item.isPublic
              ? " • Public"
              : " • Privé"
            : ""
        }</p>
        </div>
      </div>
    `
      )
      .join("");

    // Ajouter les événements de clic
    document.querySelectorAll(".album-card").forEach((card) => {
      card.addEventListener("click", () => {
        const type = card.dataset.type;
        const id = card.dataset.id;
        if (type === "playlist") {
          window.location.href = `/index.php?page=playlist&id=${id}`;
        }
      });
    });
  }

  // --- FILTRES ---
  buttons.forEach((btn) => {
    btn.addEventListener("click", () => {
      buttons.forEach((b) => b.classList.remove("active"));
      btn.classList.add("active");
      currentFilter = btn.dataset.filter;
      renderLibrary();
    });
  });

  // --- TRI ---
  sortBtn.addEventListener("click", () => {
    sortMode = (sortMode + 1) % 3;

    if (sortMode === 0) {
      sortBtn.textContent = "Plus récent";
    } else if (sortMode === 1) {
      sortBtn.textContent = "Trier par (A > Z)";
    } else if (sortMode === 2) {
      sortBtn.textContent = "Trier par (Z > A)";
    }

    renderLibrary();
  });

  // --- RECHERCHE ---
  searchInput.addEventListener("input", () => {
    renderLibrary();
  });

  // Charger les données au démarrage
  loadLibraryData();
});
