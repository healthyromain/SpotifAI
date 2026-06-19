# API Music Documentation - Architecture RESTful

L'API Music gère les albums, morceaux et artistes dans le projet SpotifAi.

## Architecture

Point d'entrée unique : `/api/music/index.php`  
Routing automatique vers les contrôleurs selon les méthodes HTTP et ressources.

---

## Endpoints disponibles

### Albums

#### GET /api/music/albums

Récupère la liste de tous les albums.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

**Réponse:**

```json
{
  "success": true,
  "data": [
    {
      "album_id": 1,
      "title": "Album Name",
      "artist_id": 1,
      "release_date": "2024-01-01",
      "cover_url": "/path/to/cover.jpg"
    }
  ]
}
```

---

#### GET /api/music/albums/{id}

Récupère les détails d'un album spécifique.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/music/albums/{id}/tracks

Récupère tous les morceaux d'un album.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums/1/tracks", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/music/albums

Crée un nouvel album.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Nouvel Album",
    artist_id: 1,
    release_date: "2024-12-11",
    cover_url: "/path/to/cover.jpg",
  }),
});
```

---

#### PUT /api/music/albums/{id}

Met à jour un album existant.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Album Modifié",
  }),
});
```

---

#### DELETE /api/music/albums/{id}

Supprime un album.

```javascript
fetch("http://localhost/SpotifAi/api/music/albums/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

### Tracks (Morceaux)

#### GET /api/music/tracks

Récupère la liste de tous les morceaux.

```javascript
fetch("http://localhost/SpotifAi/api/music/tracks", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

**Réponse:**

```json
{
  "success": true,
  "data": [
    {
      "track_id": 1,
      "title": "Track Name",
      "album_id": 1,
      "artist_id": 1,
      "duration": 240,
      "file_url": "/path/to/track.mp3"
    }
  ]
}
```

---

#### GET /api/music/tracks/{id}

Récupère les détails d'un morceau.

```javascript
fetch("http://localhost/SpotifAi/api/music/tracks/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/music/tracks

Crée un nouveau morceau.

```javascript
fetch("http://localhost/SpotifAi/api/music/tracks", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Nouveau Morceau",
    album_id: 1,
    artist_id: 1,
    duration: 180,
    file_url: "/path/to/track.mp3",
  }),
});
```

---

#### PUT /api/music/tracks/{id}

Met à jour un morceau.

```javascript
fetch("http://localhost/SpotifAi/api/music/tracks/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Morceau Modifié",
  }),
});
```

---

#### DELETE /api/music/tracks/{id}

Supprime un morceau.

```javascript
fetch("http://localhost/SpotifAi/api/music/tracks/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

### Artists (Artistes)

#### GET /api/music/artists

Récupère la liste de tous les artistes.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/music/artists/{id}

Récupère les détails d'un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/music/artists/{id}/albums

Récupère tous les albums d'un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1/albums", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/music/artists/{id}/tracks

Récupère tous les morceaux d'un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1/tracks", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/music/artists/{id}/follow

Suivre un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1/follow", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

#### DELETE /api/music/artists/{id}/follow

Ne plus suivre un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1/follow", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

#### POST /api/music/artists

Crée un nouvel artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    name: "Nouvel Artiste",
    bio: "Biographie de l'artiste",
    image_url: "/path/to/image.jpg",
  }),
});
```

---

#### PUT /api/music/artists/{id}

Met à jour un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    name: "Artiste Modifié",
  }),
});
```

---

#### DELETE /api/music/artists/{id}

Supprime un artiste.

```javascript
fetch("http://localhost/SpotifAi/api/music/artists/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

## Contrôleurs

- **AlbumController**: Gestion des albums
- **TrackController**: Gestion des morceaux
- **ArtistController**: Gestion des artistes

## Réponses API

Toutes les réponses suivent le format standardisé:

**Succès:**

```json
{
  "success": true,
  "data": {},
  "message": "Message optionnel"
}
```

**Erreur:**

```json
{
  "success": false,
  "message": "Message d'erreur",
  "errors": {}
}
```

## Codes HTTP

- 200: Succès
- 201: Ressource créée
- 400: Requête invalide
- 401: Non authentifié
- 403: Accès refusé
- 404: Ressource non trouvée
- 405: Méthode non autorisée
- 500: Erreur serveur
