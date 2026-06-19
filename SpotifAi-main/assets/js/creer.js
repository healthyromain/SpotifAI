document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("create-playlist-form");
  const flashContainer = document.getElementById("flash-container");
  const createdSection = document.getElementById("created-section");
  const createdInfo = document.getElementById("created-info");
  const createAnother = document.getElementById("create-another");
  const createFormSection = document.querySelector(
    '.create-section[aria-labelledby="create-heading"]'
  );

  let isSubmitting = false;
  let lastSubmitTime = 0;

  // Empêcher les listeners multiples
  form.addEventListener(
    "submit",
    async (e) => {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      const now = Date.now();
      if (isSubmitting || now - lastSubmitTime < 2000) {
        console.log(
          "Already submitting or too soon, ignoring duplicate request"
        );
        return;
      }

      isSubmitting = true;
      lastSubmitTime = now;
      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = "Création en cours...";
      }

      const title = document.getElementById("nom_playlist").value.trim();
      const isPublic = document.getElementById("is_public").checked;
      const coverFile = document.getElementById("cover_image").files[0];
      const token = localStorage.getItem("auth_token");

      if (!token) {
        showFlash(
          "danger",
          "Vous devez être connecté pour créer une playlist."
        );
        isSubmitting = false;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Créer la playlist";
        }
        return;
      }

      if (!title) {
        showFlash("danger", "Le nom de la playlist est requis.");
        isSubmitting = false;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Créer la playlist";
        }
        return;
      }

      if (!coverFile) {
        showFlash("danger", "L'image de couverture est requise.");
        isSubmitting = false;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Créer la playlist";
        }
        return;
      }

      try {
        // Étape 1: Créer la playlist
        const response = await fetch("/api/playlists/", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({
            title: title,
            is_public: isPublic,
          }),
        });

        const result = await response.json();

        if (!result.success) {
          showFlash("danger", result.message || "Erreur lors de la création.");
          isSubmitting = false;
          const submitBtn = form.querySelector('button[type="submit"]');
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = "Créer la playlist";
          }
          return;
        }

        const playlistId = result.data.playlist_id;

        // Étape 2: Upload de la cover si présente
        if (coverFile) {
          const formData = new FormData();
          formData.append("cover", coverFile);

          const coverResponse = await fetch(
            `/api/playlists/${playlistId}/cover`,
            {
              method: "POST",
              headers: {
                Authorization: `Bearer ${token}`,
              },
              body: formData,
            }
          );

          const coverResult = await coverResponse.json();
          if (coverResult.success && coverResult.data.cover_url) {
            result.data.cover_url = coverResult.data.cover_url;
          }
        }

        showFlash("success", "Playlist créée avec succès !");
        displayCreatedPlaylist(result.data);
        createFormSection.style.display = "none";
        createdSection.style.display = "block";
        form.reset();
        isSubmitting = false;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Créer la playlist";
        }
      } catch (err) {
        console.error("Catch error:", err);
        showFlash("danger", "Erreur réseau.");
        isSubmitting = false;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Créer la playlist";
        }
      }
    },
    { once: false, capture: true }
  );

  function showFlash(type, message) {
    flashContainer.innerHTML = `
            <div class="flash flash-${type}">
                ${message}
            </div>
        `;
    setTimeout(() => {
      flashContainer.innerHTML = "";
    }, 5000);
  }

  function displayCreatedPlaylist(data) {
    const coverImg = data.cover_url
      ? `<img src="${data.cover_url}" alt="Cover" style="max-width: 200px; border-radius: 8px; margin-bottom: 1rem;">`
      : "";

    createdInfo.innerHTML = `
            ${coverImg}
            <p><strong>Nom :</strong> ${data.title || "Nouvelle playlist"}</p>
            <p><strong>Publique :</strong> ${data.is_public ? "Oui" : "Non"}</p>
        `;
  }

  createAnother.addEventListener("click", () => {
    createdSection.style.display = "none";
    createFormSection.style.display = "block";
    form.reset();
    flashContainer.innerHTML = "";
  });
});
