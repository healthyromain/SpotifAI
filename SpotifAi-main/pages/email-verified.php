<?php
// Nettoyer la session après affichage (pas de redirection automatique)
if (isset($_SESSION['email_verified'])) {
    unset($_SESSION['email_verified']);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Vérifié - SpotifAi</title>
</head>

<body>
    <main class="verification-container">
        <div class="success-icon"></div>
        <h1 class="verification-title">Email Vérifié !</h1>
        <p class="verification-message">
            Félicitations ! Votre adresse email a été vérifiée avec succès.
            Votre compte SpotifAi est maintenant actif et vous pouvez profiter
            de toutes nos fonctionnalités.
        </p>

        <div class="verification-details">
            <h3>Prochaines étapes</h3>
            <p>Votre compte est maintenant verifie</p>
            <p>Vous pouvez vous connecter normalement</p>
            <p>Acces complet a toutes les fonctionnalites</p>
            <p>Commencez a explorer votre musique</p>
        </div>

        <div class="action-buttons">
            <a href="/?page=connexion" class="btn-primary">
                Se connecter maintenant
            </a>
        </div>
    </main>
</body>

</html>