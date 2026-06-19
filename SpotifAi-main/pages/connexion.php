<div class="connexion-page">
  <div class="login-card">
    <form id="login-form" class="login-form">
      <label for="user">Mail</label>
      <input id="user" name="user" type="text" placeholder="Mail" required>

      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" placeholder="Mot de passe" required>

      <button type="submit" class="btn-primary btn-block">Confirmer</button>
      <a href="<?= $base ?>/index.php?page=reset-password" class="forgot-password">Mot de passe oublié ?</a>
    </form>
  </div>
</div>

<script>
  window.BASE_URL = '<?= $base ?>';
</script>
<script src="<?= $base ?>/assets/js/connexion.js"></script>