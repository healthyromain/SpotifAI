# SpotifAi

Projet réalisé par :

- Thomas Gonzalez (10emeDEV)
- Emmanuel Larose (MIWOUB)
- Romain Lecrot Gaulier (healtyromain)
- Lucas Midiere (Lucassssssssssssssssssssssssssssssss)

---

## Ressources du projet

- [Carnet de bord (Notion)](https://www.notion.so/Carnet-de-Bort-2632b98696ce804086f4fb18a9fa5718?source=copy_link)
- [Cahier des charges (Notion)](https://www.notion.so/2612b98696ce80029ea2d4a9ba953089?source=copy_link)
- [Wireframe (Figma)](https://www.figma.com/design/40U4fB2VU7L4tGW1HbV0aN/Untitled?node-id=0-1&p=f&t=xVfjGVd2hNeirdSV-0)
- [Maquettes (Figma)](https://www.figma.com/design/mGw0Gur7kUao2Kpwctb2K2/Maquette--SAE-1?node-id=0-1&t=AIdUNVFEm2w1eAO2-1)
- [Musique](https://suno.com/)
- [Podcast](https://www.wondercraft.ai/studio)

---

## Lancer le projet avec Docker

1. **Cloner le projet**

   ```bash
   git clone <ton-repo>
   cd SpotifAi
   ```

2. **Premier lancement (build des containers)**

   ```bash
   docker compose up --build
   ```

   > Cette commande crée et démarre les containers PHP/Apache et MySQL, et initialise la base.

3. **Lancer le projet**

   ```bash
   docker compose up -d
   ```

   > `-d` = détaché (en arrière-plan)

4. **Stopper le container**

   ```bash
   docker compose stop
   ```

5. **Supprimer les containers**

   ```bash
   docker compose down
   ```

6. **Réinitialiser la base**

   ```bash
   docker compose down -v
   docker compose up --build
   ```

7. **Accéder au site**
   - [http://localhost:8080](http://localhost:8080)

---

## Mode Développement - Email sans SMTP

**Pour les profs/testeurs** : Pas besoin de configurer SMTP !

- Dans `config/secret.php`, commentez ces 2 lignes :

  ```php
  // define('SMTP_USER', '');
  // define('SMTP_PASS', '');
  ```

- Les liens de vérification s'affichent dans la console (F12) :

  ```
  ===================================================
  EMAIL DE VERIFICATION (MODE DEV)
  Pour: test@example.com
  LIEN DE VERIFICATION:
  http://localhost:8080/index.php?page=email-verified&token=...
  ===================================================
  ```

  > Copiez-collez simplement le lien dans votre navigateur !

- Plus de détails → [config/config.md](config/config.md)

---

## Système d'Administration

SpotifAi dispose d'un système d'administration permettant aux utilisateurs autorisés de gérer tout le contenu de la plateforme.

### Fonctionnalités Admin

Les administrateurs (`is_admin=1`) peuvent :

- Modifier/supprimer toutes les playlists (même celles des autres utilisateurs)
- Ajouter/supprimer des tracks dans toutes les playlists
- Supprimer tous les tracks, podcasts et épisodes
- Accéder à toutes les playlists privées

## Données de test

- **Email** : 6j0ltqem4z@xkxkud.com
- **Mot de passe** : azertyuiop

---

## Import de la base de données

### ATTENTION : Les musiques, podcasts et covers sont dans le dossier uploads. NE RIEN Y SUPPRIMER !

Pour initialiser la base de données :

1. **Lancez les containers Docker** avec :

   ```bash
   docker compose up --build
   ```

2. **Importez les données du projet** :
   - Lorsque vous lancez le projet avec Docker (`docker compose up --build`), la base de données est automatiquement créée à l'initialisation du conteneur MySQL.
   - Pour ajouter toutes les données du projet, il suffit d'importer le fichier `spotifai_export.sql` (fourni dans le .zip) dans la base `spotifai`.
   - Pour cela, utilisez phpMyAdmin et choisir la base `spotifai` puis cliquer sur "Import" et sélectionner le fichier `spotifai_export.sql`.

3. **Accédez au site** sur [http://localhost:8080](http://localhost:8080).

---

## Arborescence du projet

```
SpotifAi/
├── create-session.php
├── docker-compose.yml
├── index.php
├── README.md
├── router.php
├── api/
│   ├── db.sql
│   ├── list_admins.php
│   ├── remove_admin.php
│   ├── set_admin.php
│   ├── admin/
│   │   ├── ADMIN.md
│   │   ├── index.php
│   │   ├── controllers/
│   │   │   ├── AdminContentController.php
│   │   │   └── ...
│   │   └── utils/
│   │       └── ...
│   ├── cover/
│   │   ├── COVER.md
│   │   ├── index.php
│   │   ├── controllers/
│   │   │   └── ...
│   │   └── utils/
│   ├── interactions/
│   │   ├── index.php
│   │   ├── INTER.md
│   │   ├── controllers/
│   │   └── utils/
│   ├── music/
│   │   ├── index.php
│   │   ├── MUSIC.md
│   │   ├── upload.php
│   │   ├── controllers/
│   │   └── utils/
│   ├── player/
│   │   ├── index.php
│   │   ├── PLAYER.md
│   │   ├── controllers/
│   │   └── utils/
│   ├── playlists/
│   │   ├── index.php
│   │   ├── controllers/
│   │   └── utils/
│   ├── podcast/
│   │   ├── index.php
│   │   ├── PODCAST.md
│   │   ├── controllers/
│   │   └── utils/
│   ├── search/
│   │   ├── search.md
│   │   ├── search.php
│   │   ├── controllers/
│   │   └── utils/
│   ├── stats/
│   │   ├── controllers/
│   │   └── utils/
│   └── user/
│       ├── AUTH.md
│       ├── index.php
│       ├── controllers/
│       └── utils/
├── assets/
│   ├── audio/
│   ├── cover/
│   ├── css/
│   │   ├── abonnement.css
│   │   ├── accueil.css
│   │   ├── artiste.css
│   │   ├── auth.css
│   │   ├── bibliotheque.css
│   │   ├── connexion_inscription.css
│   │   ├── creer.css
│   │   ├── email-verified.css
│   │   ├── footer.css
│   │   ├── header.css
│   │   ├── parametres.css
│   │   ├── playlist.css
│   │   ├── podcast.css
│   │   ├── recherche.css
│   │   ├── reset-password.css
│   │   ├── sidebar.css
│   │   ├── style.css
│   │   └── upload.css
│   ├── img/
│   └── js/
│       ├── abonnement.js
│       ├── accueil.js
│       ├── app.js
│       ├── artiste.js
│       ├── bibliotheque.js
│       ├── connexion.js
│       ├── creer.js
│       ├── email-verified.js
│       ├── footer.js
│       ├── inscription.js
│       ├── parametres.js
│       ├── player.js
│       ├── playlist-manager.js
│       ├── playlist.js
│       ├── podcast.js
│       ├── recherche.js
│       ├── reset-password.js
│       ├── sidebar.js
│       └── upload.js
├── config/
│   ├── config.md
│   └── secret.php
├── docker/
│   └── php/
│       └── Dockerfile
├── donnees/
│   ├── musiques.php
│   ├── playlists.php
│   └── podcasts.php
├── includes/
│   ├── db.php
│   ├── email.php
│   ├── footer.php
│   ├── header_connexion.php
│   ├── header_email_verif_reset.php
│   ├── header_inscription.php
│   ├── header.php
│   ├── insert.php
│   ├── request.php
│   ├── sidebar.php
│   ├── sort.php
│   ├── verif-ownership.php
│   └── templates-mail/
│       ├── email-password-reset.html
│       └── email-verification.html
├── pages/
│   ├── abonnement.php
│   ├── accueil.php
│   ├── artiste.php
│   ├── bibliotheque.php
│   ├── connexion.php
│   ├── creer.php
│   ├── email-verified.php
│   ├── inscription.php
│   ├── parametres.php
│   ├── playlist.php
│   ├── podcast.php
│   ├── recherche.php
│   ├── reset-password.php
│   └── upload.php
└── uploads/
    ├── coverPlaylist/
    ├── covers/
    └── music/
```
