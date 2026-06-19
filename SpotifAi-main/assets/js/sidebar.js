document.addEventListener("DOMContentLoaded", async () => {
  const container = document.getElementById("sidebar-playlists");
  const token = localStorage.getItem("auth_token");

  if (!token) {
    container.innerHTML = "";
    return;
  }

  try {
    const response = await fetch("/api/playlists/", {
      headers: {
        Authorization: `Bearer ${token}`,
      },
    });

    if (!response.ok) {
      container.innerHTML = "";
      return;
    }

    const data = await response.json();

    if (!data.success || !data.data) {
      container.innerHTML = "";
      return;
    }

    const playlists = data.data;

    container.innerHTML = playlists
      .map((p) => {
        const cover = p.cover_url || "/assets/img/default_cover.png";

        return `
          <a href="/index.php?page=playlist&id=${p.playlist_id}" class="cover">
            <img 
              src="${cover}" 
              alt="${p.title}"
              onerror="this.onerror=null; this.src='/assets/img/default_cover.png';"
            >
          </a>
        `;
      })
      .join("");

  } catch (err) {
    console.error("Erreur sidebar:", err);
    container.innerHTML = "";
  }
});
