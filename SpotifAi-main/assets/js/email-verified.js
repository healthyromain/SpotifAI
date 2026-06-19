// Page: email-verified
(function () {
  document.addEventListener("DOMContentLoaded", function () {
    // Vérifier si on a un token dans l'URL
    const urlParams = new URLSearchParams(window.location.search);
    const token = urlParams.get("token");

    if (token) {
      // Appeler l'API pour vérifier l'email
      console.log("Token trouvé:", token);
      verifyEmail(token);
    } else {
      // Si pas de token, juste afficher la page sans redirection
      console.log("Pas de token, page affichée");
    }
  });

  async function verifyEmail(token) {
    try {
      const response = await fetch("/api/user/auth/verify-email", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ token: token }),
      });

      const data = await response.json();
      console.log("Réponse vérification:", data);

      if (data.success) {
        // Email vérifié avec succès, afficher message et masquer le compte à rebours
        console.log("Email vérifié avec succès");
        showSuccessMessage(
          "Votre email a été vérifié ! Vous pouvez maintenant vous connecter."
        );
      } else {
        // Erreur lors de la vérification
        alert(data.message || "Erreur lors de la vérification");
        setTimeout(() => {
          window.location.href = "/index.php?page=connexion";
        }, 2000);
      }
    } catch (error) {
      console.error("Erreur de vérification:", error);
      alert("Erreur lors de la vérification de l'email");
      // Rediriger quand même vers connexion après erreur
      setTimeout(() => {
        window.location.href = "/index.php?page=connexion";
      }, 2000);
    }
  }

  function showSuccessMessage(message) {
    const container = document.querySelector(".verification-message");
    if (container) {
      container.textContent = message;
      container.style.color = "#22c55e";
      container.style.fontWeight = "bold";
    }
  }
})();
