console.log("parametres.js chargé !");

// =========================
// REMPLIR LES CHAMPS AVEC localStorage
// =========================
document.addEventListener("DOMContentLoaded", () => {
  const raw = localStorage.getItem("user_data");
  if (!raw) {
    console.warn("Aucun user_data trouvé dans localStorage");
    return;
  }

  let user;
  try {
    user = JSON.parse(raw);
  } catch (e) {
    console.error("Impossible de parser user_data :", e);
    return;
  }

  // Champs existants uniquement
  document.getElementById("pseudo").value = user.username || "";
  document.getElementById("mail").value = user.email || "";
  
  // Charger le vrai mot de passe
  if (user.password) {
    document.getElementById("password").value = user.password;
  }
});

// =========================
// SAUVEGARDE DU PROFIL
// =========================
document.addEventListener("click", async (e) => {
  if (e.target.id !== "saveBtn") return;

  const token = localStorage.getItem("auth_token");
  if (!token) {
    alert("Non connecté");
    return;
  }

  const payload = {
    username: document.getElementById("pseudo").value,
    email: document.getElementById("mail").value,
  };

  console.log("Payload envoyé :", payload);

  try {
    const response = await fetch("/api/user/profile", {
      method: "PUT",
      headers: {
        Authorization: "Bearer " + token,
        "Content-Type": "application/json",
      },
      body: JSON.stringify(payload),
    });

    const data = await response.json();
    console.log("Réponse API :", data);

    if (!data.success) {
      alert("Erreur : " + (data.message || "Impossible de mettre à jour"));
      return;
    }

    // Mise à jour localStorage
    const userData = JSON.parse(localStorage.getItem("user_data")) || {};
    userData.username = payload.username;
    userData.email = payload.email;

    localStorage.setItem("user_data", JSON.stringify(userData));

    alert("Profil mis à jour !");
  } catch (err) {
    console.error("Erreur réseau :", err);
    alert("Erreur réseau");
  }
});

// =========================
// DÉCONNEXION
// =========================
document.addEventListener("click", (e) => {
  if (e.target.id === "logoutBtn") {
    localStorage.removeItem("auth_token");
    localStorage.removeItem("user_data");
    window.location.href = "/?page=connexion";
  }
});
