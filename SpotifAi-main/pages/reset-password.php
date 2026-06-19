<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialisation du mot de passe - SpotifAi</title>
</head>

<body>
    <div class="reset-container">
        <div class="reset-header">
            <h1>SpotifAi</h1>
            <p>Définissez votre nouveau mot de passe</p>
        </div>

        <div id="message-container"></div>
        <form id="resetForm">
            <input type="hidden" id="token" name="token" value="">
            <input type="hidden" id="email" name="email" value="">

            <div class="form-group">
                <label for="password">Nouveau mot de passe</label>
                <input type="password" id="password" name="password" required>
                <div class="password-requirements">
                    Le mot de passe doit contenir au moins 8 caractères avec au moins une majuscule, une minuscule et un chiffre.
                </div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirmez le mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" class="submit-btn">Réinitialiser le mot de passe</button>
        </form>

    </div>

    <div class="back-link">
        <button type="button" class="back-btn" onclick="window.location.href='<?= $base ?>/index.php?page=connexion'">Retour à la connexion</button>
    </div>
</body>

</html>