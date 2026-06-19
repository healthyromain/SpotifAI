<main class="settings-page" id="parametres-page">
  <div class="settings-inner">
    <h1>Paramètres</h1>

    <!-- Conteneur pour messages JS -->
    <div id="flash-container"></div>

    <!-- SECTION COMPTE -->
    <section class="settings-section account" aria-labelledby="account-heading">
      <h2 id="account-heading">Compte</h2>

      <form class="settings-form" autocomplete="on" novalidate>
        <div class="row">
          <div class="col">

            <label for="pseudo">Pseudo</label>
            <input id="pseudo" type="text" />

            <label for="mail">Mail</label>
            <input id="mail" type="email" disabled />

            <label for="password">Mot de passe</label>
            <input id="password" type="password" value="********" disabled />

          </div>
        </div>

        <button type="button" id="saveBtn" class="btn-primary">Enregistrer</button>
      </form>
    </section>

    <!-- SECTION AUTRES OPTIONS -->
    <section class="settings-section display">
      <h2>Autres options</h2>
      <div class="settings-actions">

        <a href="<?= $base ?>/index.php?page=abonnement" class="btn-small btn-primary">Vos offres</a>

        <button id="logoutBtn" class="btn-small btn-primary">Déconnexion</button>

        <button id="deleteAccountBtn" class="btn-danger">Supprimer le compte</button>

      </div>
    </section>

  </div>
</main>