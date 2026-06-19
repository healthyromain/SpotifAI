# API Interactions - Documentation

Base URL: `http://localhost/SpotifAi/api/interactions`

## Endpoints

---

## 1. FAVORIS

### 1.1. Récupérer tous les favoris

Récupère la liste des tracks et épisodes mis en favoris par l'utilisateur.

**Endpoint:** `GET /api/interactions/favorites`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": [
    {
      "favorite_id": 1,
      "added_at": "2024-01-15 10:30:00",
      "content_type": "track",
      "track": {
        "id": 42,
        "title": "Bohemian Rhapsody",
        "duration": 354,
        "file_path": "/audio/tracks/bohemian.mp3",
        "artist": {
          "id": 5,
          "name": "Queen"
        },
        "album": {
          "id": 3,
          "title": "A Night at the Opera",
          "cover_image": "/covers/opera.jpg"
        }
      }
    },
    {
      "favorite_id": 2,
      "added_at": "2024-01-14 15:20:00",
      "content_type": "episode",
      "episode": {
        "id": 15,
        "title": "Introduction au JavaScript",
        "duration": 1800,
        "file_path": "/audio/episodes/js-intro.mp3",
        "episode_number": 1,
        "season_number": 1,
        "podcast": {
          "id": 7,
          "title": "Dev Web Academy"
        }
      }
    }
  ],
  "message": "2 favori(s) récupéré(s) avec succès"
}
```

**Réponses erreur:**

- `401` : Token manquant ou invalide
- `500` : Erreur serveur

---

### 1.2. Ajouter un favori

Ajoute un track ou un épisode aux favoris.

**Endpoint:** `POST /api/interactions/favorites`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Body:**

```json
{
  "content_type": "track",
  "content_id": 42
}
```

**Réponse succès (201):**

```json
{
  "success": true,
  "data": {
    "favorite_id": 123,
    "content_type": "track",
    "content_id": 42
  },
  "message": "Favori ajouté avec succès"
}
```

**Réponses erreur:**

- `400` : Données invalides (content_type doit être "track" ou "episode")
- `401` : Token manquant ou invalide
- `404` : Contenu non trouvé
- `409` : Contenu déjà en favori
- `500` : Erreur serveur

---

### 1.3. Supprimer un favori

Retire un élément des favoris.

**Endpoint:** `DELETE /api/interactions/favorites/{favoriteId}`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": null,
  "message": "Favori supprimé avec succès"
}
```

**Réponses erreur:**

- `400` : ID du favori invalide
- `401` : Token manquant ou invalide
- `404` : Favori non trouvé ou accès refusé
- `500` : Erreur serveur

---

## 2. FOLLOWS (Abonnements artistes)

### 2.1. Récupérer tous les follows

Récupère la liste des artistes musicaux et créateurs de podcasts suivis.

**Endpoint:** `GET /api/interactions/follows`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": [
    {
      "type": "artist",
      "id": 5,
      "name": "Queen",
      "bio": "Legendary British rock band",
      "profile_image": "/images/queen.jpg",
      "followed_at": "2024-01-10 12:00:00"
    },
    {
      "type": "podcast_creator",
      "id": 12,
      "name": "John Doe",
      "bio": "Tech podcast host",
      "profile_image": "/images/john.jpg",
      "followed_at": "2024-01-09 14:30:00"
    }
  ],
  "message": "2 artiste(s)/créateur(s) suivi(s) récupéré(s)"
}
```

**Réponses erreur:**

- `401` : Token manquant ou invalide
- `500` : Erreur serveur

---

### 2.2. Suivre un artiste

Suit un artiste musical ou un créateur de podcast.

**Endpoint:** `POST /api/interactions/follows`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Body:**

```json
{
  "artist_type": "music",
  "artist_id": 5
}
```

**Réponse succès (201):**

```json
{
  "success": true,
  "data": {
    "follow_id": 78,
    "artist_type": "music",
    "artist_id": 5
  },
  "message": "Artiste suivi avec succès"
}
```

**Réponses erreur:**

- `400` : Données invalides (artist_type doit être "music" ou "podcast")
- `401` : Token manquant ou invalide
- `404` : Artiste non trouvé
- `409` : Artiste déjà suivi
- `500` : Erreur serveur

---

### 2.3. Ne plus suivre un artiste

Arrête de suivre un artiste ou créateur.

**Endpoint:** `DELETE /api/interactions/follows/{artistId}?type={music|podcast}`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Query Parameters:**

- `type` (required): "music" ou "podcast"

**Exemple:** `DELETE /api/interactions/follows/5?type=music`

**Réponse succès (200):**

```json
{
  "success": true,
  "data": null,
  "message": "Artiste retiré de vos abonnements avec succès"
}
```

**Réponses erreur:**

- `400` : ID ou type invalide
- `401` : Token manquant ou invalide
- `404` : Follow non trouvé
- `500` : Erreur serveur

---

## 3. LIKES

### 3.1. Récupérer tous les likes

Récupère la liste des playlists et tracks likés.

**Endpoint:** `GET /api/interactions/likes`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": [
    {
      "type": "playlist",
      "id": 25,
      "name": "Chill Vibes",
      "description": "Relaxing music for studying",
      "cover_image": "/covers/chill.jpg",
      "creator_name": "john_doe",
      "liked_at": "2024-01-12 16:45:00"
    },
    {
      "type": "track",
      "id": 42,
      "name": "Bohemian Rhapsody",
      "description": null,
      "cover_image": "/covers/opera.jpg",
      "creator_name": "Queen",
      "liked_at": "2024-01-11 10:20:00"
    }
  ],
  "message": "2 like(s) récupéré(s)"
}
```

**Réponses erreur:**

- `401` : Token manquant ou invalide
- `500` : Erreur serveur

---

### 3.2. Liker un contenu

Like une playlist ou un track.

**Endpoint:** `POST /api/interactions/likes`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Body:**

```json
{
  "content_type": "playlist",
  "content_id": 25
}
```

**Réponse succès (201):**

```json
{
  "success": true,
  "data": {
    "like_id": 156,
    "content_type": "playlist",
    "content_id": 25
  },
  "message": "Like ajouté avec succès"
}
```

**Réponses erreur:**

- `400` : Données invalides (content_type doit être "playlist" ou "track")
- `401` : Token manquant ou invalide
- `404` : Contenu non trouvé
- `409` : Contenu déjà liké
- `500` : Erreur serveur

---

### 3.3. Unliker un contenu

Retire un like d'une playlist ou d'un track.

**Endpoint:** `DELETE /api/interactions/likes/{contentId}?type={playlist|track}`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Query Parameters:**

- `type` (required): "playlist" ou "track"

**Exemple:** `DELETE /api/interactions/likes/25?type=playlist`

**Réponse succès (200):**

```json
{
  "success": true,
  "data": null,
  "message": "Like retiré avec succès"
}
```

**Réponses erreur:**

- `400` : ID ou type invalide
- `401` : Token manquant ou invalide
- `404` : Like non trouvé
- `500` : Erreur serveur

---

## 4. SUBSCRIPTIONS (Abonnements podcasts)

### 4.1. Récupérer tous les abonnements

Récupère la liste des podcasts auxquels l'utilisateur est abonné.

**Endpoint:** `GET /api/interactions/subscriptions`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": [
    {
      "podcast_id": 7,
      "title": "Dev Web Academy",
      "description": "Podcast sur le développement web",
      "cover_image": "/covers/devweb.jpg",
      "creator": {
        "id": 12,
        "name": "John Doe"
      },
      "subscribed_at": "2024-01-08 09:15:00"
    }
  ],
  "message": "1 abonnement(s) podcast récupéré(s)"
}
```

**Réponses erreur:**

- `401` : Token manquant ou invalide
- `500` : Erreur serveur

---

### 4.2. S'abonner à un podcast

Ajoute un abonnement à un podcast.

**Endpoint:** `POST /api/interactions/subscriptions`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Body:**

```json
{
  "podcast_id": 7
}
```

**Réponse succès (201):**

```json
{
  "success": true,
  "data": {
    "subscription_id": 89,
    "podcast_id": 7
  },
  "message": "Abonnement au podcast ajouté avec succès"
}
```

**Réponses erreur:**

- `400` : Données invalides
- `401` : Token manquant ou invalide
- `404` : Podcast non trouvé
- `409` : Déjà abonné à ce podcast
- `500` : Erreur serveur

---

### 4.3. Se désabonner d'un podcast

Retire un abonnement à un podcast.

**Endpoint:** `DELETE /api/interactions/subscriptions/{podcastId}`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Exemple:** `DELETE /api/interactions/subscriptions/7`

**Réponse succès (200):**

```json
{
  "success": true,
  "data": null,
  "message": "Désabonnement du podcast effectué avec succès"
}
```

**Réponses erreur:**

- `400` : ID du podcast invalide
- `401` : Token manquant ou invalide
- `404` : Abonnement non trouvé
- `500` : Erreur serveur

---

## Codes de statut HTTP

| Code | Description                        |
| ---- | ---------------------------------- |
| 200  | Succès                             |
| 201  | Créé avec succès                   |
| 400  | Données invalides                  |
| 401  | Non authentifié                    |
| 404  | Ressource non trouvée              |
| 409  | Conflit (ressource déjà existante) |
| 500  | Erreur serveur                     |

---

## Notes d'authentification

Tous les endpoints nécessitent un token JWT valide dans le header `Authorization: Bearer {token}`.

Le token est obtenu via l'endpoint `/api/user/auth/login` (voir [AUTH.md](../user/AUTH.md)).
