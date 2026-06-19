// assets/js/connexion.js
document.addEventListener("DOMContentLoaded", function () {
  const loginForm = document.querySelector(".login-form");

  if (!loginForm) {
    console.error("Formulaire de connexion introuvable");
    return;
  }

  loginForm.addEventListener("submit", async function (e) {
    e.preventDefault();

    const userInput = document.getElementById("user");
    const passwordInput = document.getElementById("password");
    const submitButton = loginForm.querySelector('button[type="submit"]');

    // Validation basique
    if (!userInput.value.trim() || !passwordInput.value.trim()) {
      showError("Veuillez remplir tous les champs");
      return;
    }

    // Désactiver le bouton pendant le traitement
    submitButton.disabled = true;
    submitButton.textContent = "Connexion en cours...";

    // Chiffrer le mot de passe avec SHA-256
    const hashedPassword = CryptoJS.SHA256(passwordInput.value).toString();

    try {
      const response = await fetch(
        `${window.BASE_URL || ""}/api/user/auth/login`,
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            email: userInput.value.trim(),
            password: hashedPassword,
          }),
        }
      );

      console.log("Réponse API:", response.status);

      const data = await response.json();

      if (data.success) {
        // Stocker le token JWT
        localStorage.setItem("auth_token", data.data.token);
        localStorage.setItem("user_data", JSON.stringify(data.data.user));

        // Créer la session PHP
        await createSession(data.data.user);

        // Afficher message de succès
        showSuccess(data.message || "Connexion réussie");

        // Redirection vers la page d'accueil
        setTimeout(() => {
          window.location.href = `${
            window.BASE_URL || ""
          }/index.php?page=accueil`;
        }, 1000);
      } else {
        // Gérer les erreurs de l'API selon le code HTTP
        let errorMessage = data.message || "Erreur lors de la connexion";

        // Erreur 401 : identifiants incorrects
        if (response.status === 401) {
          errorMessage = "Email ou mot de passe incorrect";
        }
        // Erreur 403 : compte non vérifié
        else if (response.status === 403) {
          errorMessage =
            "Votre compte n'est pas encore vérifié. Veuillez vérifier votre boîte email.";
        }
        // Erreur 422 : validation
        else if (response.status === 422 && data.errors) {
          if (data.errors.email) {
            errorMessage = "Email requis ou invalide";
          } else if (data.errors.password) {
            errorMessage = "Mot de passe requis";
          }
        }

        showError(errorMessage);
        submitButton.disabled = false;
        submitButton.textContent = "Confirmer";
      }
    } catch (error) {
      console.error("Erreur de connexion:", error);
      showError("Erreur de connexion au serveur. Veuillez réessayer.");
      submitButton.disabled = false;
      submitButton.textContent = "Confirmer";
    }
  });
});

/**
 * Crée la session PHP côté serveur
 */
async function createSession(userData) {
  try {
    const response = await fetch(
      `${window.BASE_URL || ""}/create-session.php`,
      {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "same-origin",
        body: JSON.stringify({
          user_id: userData.user_id,
          email: userData.email,
          username: userData.username,
          role: userData.role,
        }),
      }
    );

    if (!response.ok) {
      console.error("Erreur création session PHP");
    }
  } catch (error) {
    console.error("Erreur création session:", error);
  }
}

/**
 * Affiche un message d'erreur
 */
function showError(message) {
  // Supprimer les messages existants
  removeMessages();

  const errorDiv = document.createElement("div");
  errorDiv.className = "message message-error";
  errorDiv.textContent = message;

  const form = document.querySelector(".login-form");
  form.insertBefore(errorDiv, form.firstChild);

  // Auto-suppression après 5 secondes
  setTimeout(() => errorDiv.remove(), 5000);
}

/**
 * Affiche un message de succès
 */
function showSuccess(message) {
  // Supprimer les messages existants
  removeMessages();

  const successDiv = document.createElement("div");
  successDiv.className = "message message-success";
  successDiv.textContent = message;

  const form = document.querySelector(".login-form");
  form.insertBefore(successDiv, form.firstChild);
}

/**
 * Supprime tous les messages affichés
 */
function removeMessages() {
  const messages = document.querySelectorAll(".message");
  messages.forEach((msg) => msg.remove());
}

/**
 * Vérifie si l'utilisateur est déjà connecté
 */
function checkIfLoggedIn() {
  const token = localStorage.getItem("auth_token");
  if (token) {
    // Vérifier la validité du token (optionnel)
    // Rediriger vers l'accueil si déjà connecté
    window.location.href = `${window.BASE_URL || ""}/index.php?page=accueil`;
  }
}

// Vérifier si déjà connecté au chargement de la page
checkIfLoggedIn();
