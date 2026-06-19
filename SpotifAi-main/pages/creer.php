<main class="create-page">
  <div class="create-inner">
    <h1>Créer une playlist</h1>

    <div id="flash-container"></div>

    <section class="create-section" aria-labelledby="create-heading">
      <h2 id="create-heading">Nouvelle playlist</h2>

      <form id="create-playlist-form" class="create-form" autocomplete="off" novalidate>
        <div class="form-group">
          <label for="nom_playlist">Nom de la playlist *</label>
          <input
            id="nom_playlist"
            name="nom_playlist"
            type="text"
            placeholder="Ex: Mes musiques préférées"
            maxlength="100"
            required />
        </div>

        <div class="form-group">
          <label for="description">Description</label>
          <textarea
            id="description"
            name="description"
            placeholder="Décrivez votre playlist..."
            maxlength="500"
            rows="5"></textarea>
        </div>

        <div class="form-group">
          <label for="cover_image">Image de couverture *</label>
          <input
            id="cover_image"
            name="cover_image"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            required />
          <small>Formats acceptés: JPEG, PNG, WebP (max 5 MB)</small>
        </div>

        <div class="form-group">
          <label>
            <input type="checkbox" id="is_public" checked />
            Playlist publique
          </label>
        </div>

        <button type="submit" class="btn-primary">Créer la playlist</button>
      </form>
    </section>

    <section id="created-section" class="create-section" style="display:none;">
      <h2>Playlist créée</h2>
      <div class="playlist-info" id="created-info"></div>

      <div class="create-actions">
        <a href="<?= $base ?>/index.php?page=bibliotheque" class="btn-small btn-primary">Voir mes playlists</a>
        <button id="create-another" class="btn-small btn-primary">Créer une autre</button>
      </div>
    </section>
  </div>
</main>

<script src="/assets/js/creer.js"></script>