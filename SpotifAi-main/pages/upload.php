<main class="upload-page">
  <div class="upload-inner">
    <h1>Publier un contenu</h1>

    <!-- Feedback -->
    <?php if (isset($_GET['success'])): ?>
      <div class="alert-success">
        Upload <?php echo htmlspecialchars($_GET['success']); ?> effectue avec succes !
      </div>
    <?php elseif (isset($_GET['error'])): ?>
      <div class="alert-error">
        Une erreur est survenue lors de l'upload.
        <?php
        if ($_GET['error'] === 'missing') {
          echo "Champs requis manquants (titre, artiste ou fichier audio).";
        } else {
          echo "Une erreur est survenue.";
        }
        ?>
      </div>
    <?php endif; ?>

    <!-- Formulaire qui envoie vers l'API -->
    <form method="POST" enctype="multipart/form-data" action="/api/music/upload">
      <section class="upload-section">
        <h2>Ajouter une musique ou un podcast</h2>
        <div class="type-selector">
          <label><input type="radio" name="type" value="musique" checked> Musique</label>
          <label><input type="radio" name="type" value="podcast"> Podcast</label>
        </div>

        <div class="form-group">
          <label for="title">Titre</label>
          <input type="text" name="title" id="title" required>
        </div>

        <div class="form-group">
          <label for="artist_name">Nom de l'artiste / créateur</label>
          <input type="text" name="artist_name" id="artist_name" required>
        </div>

        <div class="form-group">
          <label for="genre">Genre</label>
          <input type="text" name="genre" id="genre" placeholder="Pop, Techno, Jazz ..." required>
        </div>

        <div class="form-group">
          <label for="description">Description</label>
          <textarea name="description" id="description" rows="3"></textarea>
        </div>

        <div class="form-group">
          <label for="cover">Cover (image)</label>
          <input type="file" name="cover" id="cover" accept="image/*">
        </div>

        <div class="form-group">
          <label for="audio_file">Fichier audio</label>
          <input type="file" name="audio_file" id="audio_file" accept="audio/*" required>
        </div>

        <button type="submit" class="upload-btn">Uploader</button>
      </section>
    </form>
  </div>
</main>