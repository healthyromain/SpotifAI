# API Player Documentation - Architecture RESTful

L'API Player gère la lecture des morceaux, le streaming et la file d'attente dans le projet SpotifAi.

## Architecture

Point d'entrée unique : `/api/player/index.php`  
Routing automatique vers PlayerController selon les méthodes HTTP et ressources.

---

## Endpoints disponibles

### Streaming

#### GET /api/player/stream/{track_id}

Stream un morceau audio avec support du range HTTP (lecture progressive).

```javascript
fetch("http://localhost/SpotifAi/api/player/stream/1", {
  method: "GET",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

**Fonctionnalités:**

- Support du Range HTTP pour la lecture progressive
- Réponse 206 Partial Content pour streaming
- Headers Accept-Ranges pour compatibilité lecteurs audio
- Lecture directe du fichier audio

---

### File d'attente (Queue)

#### GET /api/player/queue

Récupère la file d'attente actuelle de l'utilisateur.

```javascript
fetch("http://localhost/SpotifAi/api/player/queue", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

**Réponse:**

```json
{
  "success": true,
  "data": {
    "queue": [
      {
        "track_id": 1,
        "title": "Track Name",
        "artist": "Artist Name",
        "duration": 240,
        "position": 0
      }
    ]
  }
}
```

---

#### POST /api/player/queue

Crée ou ajoute des morceaux à la file d'attente.

```javascript
fetch("http://localhost/SpotifAi/api/player/queue", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    track_ids: [1, 2, 3],
    clear_existing: false,
  }),
});
```

**Paramètres:**

- `track_ids`: Tableau des IDs de morceaux à ajouter
- `clear_existing`: Si true, vide la queue avant d'ajouter (optionnel)

---

#### PUT /api/player/queue

Met à jour l'ordre de la file d'attente.

```javascript
fetch("http://localhost/SpotifAi/api/player/queue", {
  method: "PUT",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    queue_order: [3, 1, 2],
  }),
});
```

**Paramètres:**

- `queue_order`: Nouveau ordre des track_ids

---

#### DELETE /api/player/queue

Vide complètement la file d'attente.

```javascript
fetch("http://localhost/SpotifAi/api/player/queue", {
  method: "DELETE",
  headers: {
    Authorization: "Bearer YOUR_TOKEN",
  },
});
```

---

### Historique de lecture

#### GET /api/player/recently-played

Récupère les morceaux récemment écoutés par l'utilisateur.

```javascript
fetch("http://localhost/SpotifAi/api/player/recently-played", {
  method: "GET",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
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
      "artist": "Artist Name",
      "played_at": "2024-12-11 10:30:00"
    }
  ]
}
```

---

### Compteur de lectures

#### POST /api/player/play-count

Incrémente le compteur de lectures d'un morceau.

```javascript
fetch("http://localhost/SpotifAi/api/player/play-count", {
  method: "POST",
  headers: {
    "Content-Type": "application/json",
    Authorization: "Bearer YOUR_TOKEN",
  },
  body: JSON.stringify({
    track_id: 1,
  }),
});
```

**Utilisation:**

- Appeler quand un morceau atteint 30 secondes d'écoute ou 50% de la durée
- Enregistre dans l'historique de lecture
- Met à jour les statistiques

---

## Contrôleurs

- **PlayerController**: Gestion de la lecture, streaming et queue

## Fonctionnalités spéciales

### Streaming audio

- Support du HTTP Range pour lecture progressive
- Compatible avec les lecteurs HTML5 audio
- Gestion des headers Accept-Ranges
- Réponse 206 Partial Content

### Gestion de la queue

- File d'attente persistante par utilisateur
- Réorganisation de l'ordre
- Ajout/suppression de morceaux
- Vidage complet

### Historique

- Enregistrement automatique des lectures
- Horodatage de chaque écoute
- Liste des récemment joués

---

## Authentification

Tous les endpoints nécessitent un token JWT dans le header:

```
Authorization: Bearer YOUR_JWT_TOKEN
```

---

## Réponses API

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
  "message": "Message d'erreur"
}
```

---

## Codes HTTP

- 200: Succès
- 206: Partial Content (streaming)
- 400: Requête invalide
- 401: Non authentifié
- 404: Ressource non trouvée
- 405: Méthode non autorisée
- 416: Range non satisfiable
- 500: Erreur serveur
