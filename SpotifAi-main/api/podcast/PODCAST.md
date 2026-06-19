# API Podcast Documentation - Architecture RESTful

L'API Podcast gère les podcasts, épisodes et podcasters dans le projet SpotifAi.

## Architecture

Point d'entrée unique : `/api/podcast/index.php`  
Routing automatique vers les contrôleurs selon les méthodes HTTP et ressources.

---

## Endpoints disponibles

### Podcasts

#### GET /api/podcast/podcasts

Récupère la liste de tous les podcasts.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts", {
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
      "podcast_id": 1,
      "title": "Mon Podcast",
      "podcaster_id": 1,
      "description": "Description du podcast",
      "cover_url": "/path/to/cover.jpg"
    }
  ]
}
```

---

#### GET /api/podcast/podcasts/{id}

Récupère les détails d'un podcast spécifique.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/podcast/podcasts/{id}/episodes

Récupère tous les épisodes d'un podcast.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts/1/episodes", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/podcast/podcasts

Crée un nouveau podcast.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Nouveau Podcast",
    podcaster_id: 1,
    description: "Description",
    cover_url: "/path/to/cover.jpg",
  }),
});
```

---

#### PUT /api/podcast/podcasts/{id}

Met à jour un podcast existant.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Podcast Modifié",
  }),
});
```

---

#### DELETE /api/podcast/podcasts/{id}

Supprime un podcast.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasts/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

### Episodes

#### GET /api/podcast/episodes

Récupère la liste de tous les épisodes.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/episodes", {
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
      "episode_id": 1,
      "title": "Episode 1",
      "podcast_id": 1,
      "duration": 3600,
      "release_date": "2024-12-11",
      "file_url": "/path/to/episode.mp3"
    }
  ]
}
```

---

#### GET /api/podcast/episodes/{id}

Récupère les détails d'un épisode.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/episodes/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/podcast/episodes

Crée un nouvel épisode.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/episodes", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Nouvel Episode",
    podcast_id: 1,
    duration: 3600,
    description: "Description de l'épisode",
    file_url: "/path/to/episode.mp3",
  }),
});
```

---

#### PUT /api/podcast/episodes/{id}

Met à jour un épisode.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/episodes/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    title: "Episode Modifié",
  }),
});
```

---

#### DELETE /api/podcast/episodes/{id}

Supprime un épisode.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/episodes/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

### Podcasters

#### GET /api/podcast/podcasters

Récupère la liste de tous les podcasters.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/podcast/podcasters/{id}

Récupère les détails d'un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### GET /api/podcast/podcasters/{id}/podcasts

Récupère tous les podcasts d'un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1/podcasts", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
  },
});
```

---

#### POST /api/podcast/podcasters/{id}/subscribe

S'abonner à un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1/subscribe", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

#### DELETE /api/podcast/podcasters/{id}/subscribe

Se désabonner d'un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1/subscribe", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

#### POST /api/podcast/podcasters

Crée un nouveau podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    name: "Nouveau Podcaster",
    bio: "Biographie",
    image_url: "/path/to/image.jpg",
  }),
});
```

---

#### PUT /api/podcast/podcasters/{id}

Met à jour un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    name: "Podcaster Modifié",
  }),
});
```

---

#### DELETE /api/podcast/podcasters/{id}

Supprime un podcaster.

```javascript
fetch("http://localhost/SpotifAi/api/podcast/podcasters/1", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

## Contrôleurs

- **PodcastController**: Gestion des podcasts
- **EpisodeController**: Gestion des épisodes
- **PodcasterController**: Gestion des podcasters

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
