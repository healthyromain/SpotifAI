/**
 * Gestionnaire des playlists - Fonctionnalités d'ajout de musiques aux playlists
 */

class PlaylistManager {
  constructor(baseUrl) {
    this.baseUrl = baseUrl;
    this.init();
  }

  /**
   * Initialise le gestionnaire de playlists
   */
  init() {
    console.log(
      "[PlaylistManager] Initialisation du gestionnaire de playlists"
    );
    // Délégation d'événements pour les boutons d'ajout
    document.addEventListener("click", (e) => {
      console.log("[PlaylistManager] Clic détecté sur:", e.target);
      if (e.target.closest(".t-add")) {
        console.log("[PlaylistManager] Clic sur bouton t-add détecté");
        this.handleAddButtonClick(e);
      } else if (e.target.closest(".playlist-item")) {
        console.log("[PlaylistManager] Clic sur playlist-item détecté");
        this.handlePlaylistItemClick(e);
      } else if (!e.target.closest(".t-add-container")) {
        // Fermer les dropdowns quand on clique ailleurs
        this.closeAllDropdowns();
      }
    });
  }

  /**
   * Gère le clic sur le bouton d'ajout
   */
  async handleAddButtonClick(e) {
    console.log("[PlaylistManager] handleAddButtonClick appelée");
    e.preventDefault();
    const button = e.target.closest(".t-add");
    const trackId = button.getAttribute("data-track-id");
    console.log("[PlaylistManager] Track ID:", trackId);
    const dropdown = document.getElementById(`dropdown-${trackId}`);
    console.log("[PlaylistManager] Dropdown trouvé:", !!dropdown);

    if (dropdown && dropdown.style.display === "none") {
      console.log("[PlaylistManager] Chargement des playlists...");
      await this.loadUserPlaylists(trackId);
      dropdown.style.display = "block";
      this.closeOtherDropdowns(dropdown);
    } else if (dropdown) {
      console.log("[PlaylistManager] Fermeture du dropdown");
      dropdown.style.display = "none";
    }
  }

  /**
   * Gère le clic sur un élément de playlist
   */
  handlePlaylistItemClick(e) {
    const playlistItem = e.target.closest(".playlist-item");
    const playlistId = playlistItem.getAttribute("data-playlist-id");
    const trackId = playlistItem.getAttribute("data-track-id");
    const playlistName =
      playlistItem.querySelector(".playlist-name").textContent;

    this.addTrackToPlaylist(trackId, playlistId, playlistName);
  }

  /**
   * Charge les playlists de l'utilisateur
   */
  async loadUserPlaylists(trackId) {
    try {
      console.log(
        "[PlaylistManager] loadUserPlaylists appelée pour track:",
        trackId
      );
      const userId = window.USER_ID;
      console.log("[PlaylistManager] USER_ID:", userId);

      if (!userId) {
        this.showNotification(
          "Vous devez être connecté pour ajouter des musiques à vos playlists",
          "error"
        );
        return;
      }

      console.log(
        "[PlaylistManager] Appel API playlists avec baseUrl:",
        this.baseUrl
      );
      const response = await fetch(`${this.baseUrl}/api/playlists/`, {
        headers: {
          "X-User-ID": userId,
        },
      });

      console.log(
        "[PlaylistManager] Réponse API:",
        response.status,
        response.ok
      );

      if (!response.ok) {
        throw new Error("Erreur lors du chargement des playlists");
      }

      const result = await response.json();
      console.log("[PlaylistManager] Résultat JSON:", result);

      const dropdown = document.getElementById(`dropdown-${trackId}`);
      const content = dropdown.querySelector(".playlist-dropdown-content");

      if (result.data && result.data.length > 0) {
        console.log(
          "[PlaylistManager] Nombre de playlists:",
          result.data.length
        );
        content.innerHTML = result.data
          .map(
            (playlist) => `
          <div class="playlist-item" data-playlist-id="${
            playlist.playlist_id
          }" data-track-id="${trackId}">
            <span class="playlist-name">${this.escapeHtml(
              playlist.title
            )}</span>
            <span class="playlist-count">${playlist.track_count} titres</span>
          </div>
        `
          )
          .join("");
        console.log("[PlaylistManager] HTML généré pour dropdown");
      } else {
        console.log("[PlaylistManager] Aucune playlist trouvée");
        content.innerHTML =
          '<div class="no-playlists">Aucune playlist trouvée</div>';
      }
    } catch (error) {
      console.error("Erreur lors du chargement des playlists:", error);
      const dropdown = document.getElementById(`dropdown-${trackId}`);
      const content = dropdown.querySelector(".playlist-dropdown-content");
      content.innerHTML = '<div class="error">Erreur de chargement</div>';
    }
  }

  /**
   * Ajoute une track à une playlist
   */
  async addTrackToPlaylist(trackId, playlistId, playlistName) {
    try {
      const userId = window.USER_ID;
      if (!userId) {
        this.showNotification("Vous devez être connecté", "error");
        return;
      }

      const response = await fetch(
        `${this.baseUrl}/api/playlists/${playlistId}/tracks`,
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-User-ID": userId,
          },
          body: JSON.stringify({
            track_id: trackId,
          }),
        }
      );

      const result = await response.json();

      if (response.ok && result.success) {
        // Fermer le dropdown
        document.getElementById(`dropdown-${trackId}`).style.display = "none";

        // Afficher un message de succès
        this.showNotification(`Ajouté à "${playlistName}"`, "success");
      } else {
        throw new Error(result.error?.message || "Erreur lors de l'ajout");
      }
    } catch (error) {
      console.error("Erreur lors de l'ajout à la playlist:", error);
      this.showNotification("Erreur lors de l'ajout", "error");
    }
  }

  /**
   * Ferme tous les dropdowns
   */
  closeAllDropdowns() {
    document.querySelectorAll(".playlist-dropdown").forEach((dropdown) => {
      dropdown.style.display = "none";
    });
  }

  /**
   * Ferme tous les dropdowns sauf celui spécifié
   */
  closeOtherDropdowns(exceptDropdown) {
    document.querySelectorAll(".playlist-dropdown").forEach((dropdown) => {
      if (dropdown !== exceptDropdown) {
        dropdown.style.display = "none";
      }
    });
  }

  /**
   * Génère le HTML pour le conteneur d'ajout de playlist
   */
  generateAddContainer(trackId) {
    return `
      <div class="t-add-container">
        <button class="t-add" data-track-id="${trackId}">
          <img src="${this.baseUrl}/assets/img/Creer.png" alt="Ajouter">
        </button>
        <div class="playlist-dropdown" id="dropdown-${trackId}" style="display: none;">
          <div class="playlist-dropdown-content">
            <div class="loading">Chargement des playlists...</div>
          </div>
        </div>
      </div>
    `;
  }

  /**
   * Affiche une notification temporaire
   */
  showNotification(message, type = "info") {
    const notification = document.createElement("div");
    notification.className = `notification notification-${type}`;
    notification.textContent = message;
    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      background: ${
        type === "success"
          ? "#4CAF50"
          : type === "error"
          ? "#f44336"
          : "#2196F3"
      };
      color: white;
      padding: 12px 24px;
      border-radius: 4px;
      z-index: 10000;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
      animation: slideIn 0.3s ease;
    `;

    document.body.appendChild(notification);

    setTimeout(() => {
      if (notification.parentNode) {
        notification.style.animation = "slideOut 0.3s ease";
        setTimeout(() => {
          if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
          }
        }, 300);
      }
    }, 3000);
  }

  /**
   * Échappe les caractères HTML
   */
  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }
}

// Initialiser automatiquement
console.log("[PlaylistManager] Script chargé");
document.addEventListener("DOMContentLoaded", () => {
  console.log("[PlaylistManager] DOMContentLoaded déclenché");
  console.log("[PlaylistManager] BASE_URL:", window.BASE_URL);

  if (window.BASE_URL !== undefined) {
    console.log(
      "[PlaylistManager] Initialisation avec BASE_URL:",
      window.BASE_URL
    );
    window.playlistManager = new PlaylistManager(window.BASE_URL || "");
    console.log(
      "[PlaylistManager] Gestionnaire initialisé:",
      !!window.playlistManager
    );
  } else {
    console.warn("[PlaylistManager] BASE_URL non défini, retry dans 100ms");
    setTimeout(() => {
      if (window.BASE_URL !== undefined) {
        window.playlistManager = new PlaylistManager(window.BASE_URL);
        console.log(
          "[PlaylistManager] Gestionnaire initialisé (retry):",
          !!window.playlistManager
        );
      } else {
        console.error("[PlaylistManager] BASE_URL toujours non défini");
      }
    }, 100);
  }
});
