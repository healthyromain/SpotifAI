// Page: reset-password
// Récupérer les paramètres de l'URL
const urlParams = new URLSearchParams(window.location.search);
const token = urlParams.get("token");
const email = urlParams.get("email");

// Vérifier si le token et l'email sont présents
const submitBtnInitial = document.querySelector(".submit-btn");
if (!token || !email) {
  showMessage(
    "Lien de réinitialisation invalide ou expiré. Le formulaire est affiché pour visualisation mais la soumission est désactivée.",
    "error"
  );
  // Ne pas cacher le formulaire : désactiver le bouton pour que l'utilisateur voie les champs
  if (submitBtnInitial) {
    submitBtnInitial.disabled = true;
    submitBtnInitial.title =
      "Soumission désactivée : lien invalide ou manquant.";
  }
} else {
  document.getElementById("token").value = token;
  document.getElementById("email").value = email;
  if (submitBtnInitial) submitBtnInitial.disabled = false;
}

// Fonction pour afficher les messages
function showMessage(message, type) {
  const container = document.getElementById("message-container");
  container.innerHTML = `<div class="${type}-message">${message}</div>`;
}

// Validation du mot de passe
function validatePassword(password) {
  const minLength = 8;
  const hasUpperCase = /[A-Z]/.test(password);
  const hasLowerCase = /[a-z]/.test(password);
  const hasNumbers = /\d/.test(password);

  return (
    password.length >= minLength && hasUpperCase && hasLowerCase && hasNumbers
  );
}

// Gestion du formulaire
document
  .getElementById("resetForm")
  .addEventListener("submit", async function (e) {
    e.preventDefault();

    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirm_password").value;
    const submitBtn = document.querySelector(".submit-btn");

    // Validation côté client
    if (!validatePassword(password)) {
      showMessage(
        "Le mot de passe ne respecte pas les critères de sécurité.",
        "error"
      );
      return;
    }

    if (password !== confirmPassword) {
      showMessage("Les mots de passe ne correspondent pas.", "error");
      return;
    }

    // Désactiver le bouton pendant la requête
    submitBtn.disabled = true;
    submitBtn.textContent = "Réinitialisation...";

    try {
      const response = await fetch("../api/user/forgot-password.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          token: document.getElementById("token").value,
          email: document.getElementById("email").value,
          password: password,
          confirm_password: confirmPassword,
        }),
      });

      const data = await response.json();

      if (data.success) {
        showMessage(data.message, "success");
        document.getElementById("resetForm").style.display = "none";

        // Rediriger vers la page de connexion après 3 secondes
        setTimeout(() => {
          window.location.href = "connexion.php";
        }, 3000);
      } else {
        showMessage(data.error, "error");
      }
    } catch (error) {
      showMessage("Erreur de connexion. Veuillez réessayer.", "error");
    } finally {
      // Réactiver le bouton
      submitBtn.disabled = false;
      submitBtn.textContent = "Réinitialiser le mot de passe";
    }
  });
