<div class="inscription-page">
  <div class="register-card">
    <form action="index.php?page=inscription" method="post" class="register-form">
      <label for="email">Mail</label>
      <input id="email" name="email" type="email" placeholder="" autocomplete="email" required>

      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" placeholder="" autocomplete="new-password" required>

      <label for="pseudo">Pseudo</label>
      <input id="pseudo" name="pseudo" type="text" placeholder="" autocomplete="username" required>

      <label for="age">Âge</label>
      <input id="age" name="age" type="number" min="0" placeholder="" autocomplete="off" required>

      <button type="submit" class="btn-primary">Confirmer</button>
    </form>
  </div>
</div>