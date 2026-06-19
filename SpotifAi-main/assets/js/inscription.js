// Page: inscription
(function () {
  document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector("form");

    if (!form) {
      console.error("Formulaire d'inscription introuvable");
      return;
    }

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      // Récupérer les champs du formulaire
      const usernameInput = document.querySelector('input[name="pseudo"]');
      const emailInput = document.querySelector('input[name="email"]');
      const passwordInput = document.querySelector('input[name="password"]');
      const ageInput = document.querySelector('input[name="age"]');
      const submitButton = form.querySelector('button[type="submit"]');

      // Validation des champs
      if (!usernameInput || !emailInput || !passwordInput || !ageInput) {
        showError("Erreur : tous les champs sont requis");
        return;
      }

      // Désactiver le bouton pendant le traitement
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = "Inscription en cours...";
      }

      // Chiffrer le mot de passe avec SHA-256
      const hashedPassword = CryptoJS.SHA256(passwordInput.value).toString();

      const formData = {
        username: usernameInput.value.trim(),
        email: emailInput.value.trim(),
        password: hashedPassword,
        age: parseInt(ageInput.value),
      };

      console.log("Envoi inscription:", formData);

      try {
        const response = await fetch("/api/user/auth/register", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify(formData),
        });

        console.log("Reponse HTTP:", response.status);

        const data = await response.json();
        console.log("Données reçues:", data);

        if (response.ok && data.success) {
          // Afficher le lien de vérification dans la console si disponible (mode dev)
          if (data.data && data.data.verification_link) {
            console.log("===================================================");
            console.log("LIEN DE VERIFICATION EMAIL (MODE DEV)");
            console.log("Pour:", data.data.email);
            console.log("Lien:", data.data.verification_link);
            console.log("===================================================");
          }

          showSuccess(
            data.message || "Inscription réussie ! Vérifiez votre email."
          );
          // Rediriger vers la page de connexion après 30 secondes
          setTimeout(() => {
            window.location.href = "/?page=connexion";
          }, 30000);
        } else {
          // Gérer les erreurs de validation
          let errorMessage = data.message || "Erreur lors de l'inscription";

          if (data.errors) {
            const errors = [];
            if (data.errors.email) errors.push("Email: " + data.errors.email);
            if (data.errors.password)
              errors.push("Mot de passe: " + data.errors.password);
            if (data.errors.username)
              errors.push("Nom d'utilisateur: " + data.errors.username);
            if (data.errors.age) errors.push("Âge: " + data.errors.age);

            if (errors.length > 0) {
              errorMessage = errors.join(" | ");
            }
          }

          showError(errorMessage);

          if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = "Confirmer";
          }
        }
      } catch (error) {
        console.error("Erreur:", error);
        showError("Erreur de connexion au serveur. Veuillez réessayer.");

        if (submitButton) {
          submitButton.disabled = false;
          submitButton.textContent = "Confirmer";
        }
      }
    });
  });

  /**
   * Affiche un message d'erreur
   */
  function showError(message) {
    removeMessages();

    const errorDiv = document.createElement("div");
    errorDiv.className = "message message-error";
    errorDiv.textContent = message;

    const form = document.querySelector("form");
    if (form) {
      form.insertBefore(errorDiv, form.firstChild);

      // Auto-suppression après 5 secondes
      setTimeout(() => errorDiv.remove(), 5000);
    }
  }

  /**
   * Affiche un message de succès
   */
  function showSuccess(message) {
    removeMessages();

    const successDiv = document.createElement("div");
    successDiv.className = "message message-success";
    successDiv.textContent = message;

    const form = document.querySelector("form");
    if (form) {
      form.insertBefore(successDiv, form.firstChild);
    }
  }

  /**
   * Supprime tous les messages affichés
   */
  function removeMessages() {
    const messages = document.querySelectorAll(".message");
    messages.forEach((msg) => msg.remove());
  }
})();
