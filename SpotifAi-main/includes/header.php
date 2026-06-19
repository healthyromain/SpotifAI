<?php
// Le formulaire de recherche utilise désormais la méthode GET et l'API RESTful.
// On n'exécute plus de recherche au niveau de l'en-tête pour éviter d'inclure
// des contrôleurs/DB sur chaque chargement de page. La valeur de l'input
// est lue directement depuis la query string (`q`).
?>

<header class="topbar">
  <div class="top-left">
    <div class="icon-img-wrapper">
      <img class="icon-img" src="<?= $base ?>/assets/img/icon.jpg" alt="Menu">
    </div>
  </div>

  <div class="search-container">
    <a href="<?= $base ?>/index.php?page=accueil" class="icon-btn" aria-label="Accueil">
      <img src="<?= $base ?>/assets/img/Accueil.png" alt="Accueil">
    </a>
    <form method="GET" action="<?= $base ?>/index.php" class="search-bar" role="search">
      <input type="hidden" name="page" value="recherche">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" aria-hidden="true">
        <circle cx="11" cy="11" r="6" />
        <line x1="21" y1="21" x2="16.65" y2="16.65" />
      </svg>
      <input id="search-bar" name="q" type="text" placeholder="Que souhaitez-vous écouter ?" aria-label="Recherche" value="<?php echo htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES); ?>">
    </form>
  </div>

  <div class="top-right">
    <span id="user-pseudo" class="user-pseudo"></span>

    <a href="<?= $base ?>/index.php?page=upload" class="icon-btn upload-blue" aria-label="Ajouter">
      <img src="<?= $base ?>/assets/img/Upload.png" alt="Ajouter">
    </a>

    <a href="<?= $base ?>/index.php?page=parametres" class="icon-btn" aria-label="Profil">
      <img src="<?= $base ?>/assets/img/Profil.png" alt="Profil">
    </a>
  </div>
</header>

<?php if (isset($_SESSION['user'])): ?>
  <script>
    window.USER_ID = <?= (int)$_SESSION['user']['user_id'] ?>;
    console.log('[SESSION] USER_ID défini depuis $_SESSION[user]:', <?= (int)$_SESSION['user']['user_id'] ?>);
  </script>
<?php elseif (isset($_SESSION['user_id'])): ?>
  <script>
    window.USER_ID = <?= (int)$_SESSION['user_id'] ?>;
    console.log('[SESSION] USER_ID défini depuis $_SESSION[user_id]:', <?= (int)$_SESSION['user_id'] ?>);
  </script>
<?php else: ?>
  <script>
    console.log('[SESSION] Aucune session utilisateur trouvée');
  </script>
<?php endif; ?>