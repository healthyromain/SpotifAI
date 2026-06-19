# API Search - Documentation

## Vue d'ensemble

L'API Search permet d'effectuer des recherches sur différents types de ressources de la plateforme SpotifAi : tracks, albums, artists, playlists, podcasts et episodes.

Cette API suit les principes **RESTful** et retourne des réponses au format JSON.

## Endpoint de base

```
GET /api/search/{resource}
```

## Ressources disponibles

| Ressource   | Description                                       |
| ----------- | ------------------------------------------------- |
| `tracks`    | Recherche dans les pistes musicales               |
| `albums`    | Recherche dans les albums                         |
| `artists`   | Recherche dans les artistes (musique et podcasts) |
| `playlists` | Recherche dans les playlists                      |
| `podcasts`  | Recherche dans les podcasts                       |
| `episodes`  | Recherche dans les épisodes de podcasts           |
| `all`       | Recherche dans toutes les ressources              |

## Paramètres

### Paramètres obligatoires

- **q** (string) : Terme de recherche
  - Minimum : 2 caractères
  - Maximum : 100 caractères

### Paramètres optionnels

- **limit** (integer) : Nombre de résultats par page

  - Par défaut : `50`
  - Valeur min : `1`
  - Valeur max : `200`

- **offset** (integer) : Position de départ pour la pagination
  - Par défaut : `0`
  - Valeur min : `0`

## Exemples d'utilisation

### Rechercher des tracks

```bash
GET /api/search/tracks?q=love&limit=10&offset=0
```

### Rechercher des albums

```bash
GET /api/search/albums?q=greatest+hits
```

### Rechercher dans toutes les ressources

```bash
GET /api/search/all?q=queen&limit=20
```

### Utilisation avec query parameters

```bash
GET /api/search?type=artists&q=michael
GET /api/search?resource=playlists&q=rock
```

## Format de réponse

### Réponse réussie (200)

```json
{
  "resource": "tracks",
  "query": "love",
  "pagination": {
    "total": 150,
    "count": 50,
    "limit": 50,
    "offset": 0,
    "has_more": true,
    "next": "/api/search/tracks?q=love&offset=50&limit=50"
  },
  "data": [
    {
      "id": 1,
      "title": "Love Story",
      "artist_id": 5,
      "album_id": 12,
      "duration": 240,
      "file_path": "/data/music/...",
      "play_count": 1523,
      "created_at": "2024-01-15 10:30:00"
    }
  ]
}
```

### Structure de pagination

- **total** : Nombre total de résultats trouvés
- **count** : Nombre de résultats dans cette page
- **limit** : Limite appliquée
- **offset** : Position actuelle
- **has_more** : `true` s'il reste des résultats
- **next** : URL pour la page suivante (si disponible)

## Codes de statut HTTP

| Code | Description                                  |
| ---- | -------------------------------------------- |
| 200  | Succès - Résultats retournés                 |
| 400  | Bad Request - Paramètre manquant ou invalide |
| 404  | Not Found - Ressource inconnue               |
| 405  | Method Not Allowed - Seul GET est accepté    |
| 500  | Internal Server Error - Erreur serveur       |

## Gestion des erreurs

### Format de réponse d'erreur

```json
{
  "error": {
    "message": "Le terme de recherche doit contenir au moins 2 caractères",
    "status": 400,
    "details": {
      "parameter": "q",
      "min_length": 2
    }
  }
}
```

### Exemples d'erreurs

#### Paramètre manquant

```json
{
  "error": {
    "message": "Paramètre de recherche manquant. Utilisez ?q=...",
    "status": 400,
    "details": {
      "parameter": "q"
    }
  }
}
```

#### Recherche trop courte

```json
{
  "error": {
    "message": "Le terme de recherche doit contenir au moins 2 caractères",
    "status": 400,
    "details": {
      "parameter": "q",
      "min_length": 2
    }
  }
}
```

#### Ressource inconnue

```json
{
  "error": {
    "message": "Ressource inconnue",
    "status": 404,
    "details": {
      "resource": "videos",
      "available_resources": [
        "tracks",
        "albums",
        "artists",
        "playlists",
        "podcasts",
        "episodes",
        "all"
      ]
    }
  }
}
```

#### Méthode non autorisée

```json
{
  "error": {
    "message": "Méthode non autorisée. Utilisez GET.",
    "status": 405,
    "details": {
      "allowed": ["GET"]
    }
  }
}
```

## Détails des données retournées

### Tracks

```json
{
  "id": 1,
  "title": "Song Title",
  "artist_id": 5,
  "album_id": 12,
  "duration": 240,
  "file_path": "/data/music/...",
  "play_count": 1523,
  "created_at": "2024-01-15 10:30:00"
}
```

### Albums

```json
{
  "id": 1,
  "title": "Album Title",
  "artist_id": 5,
  "release_date": "2024-01-01",
  "cover_path": "/data/covers/...",
  "created_at": "2024-01-15 10:30:00"
}
```

### Artists

```json
{
  "id": 1,
  "name": "Artist Name",
  "bio": "Biography...",
  "profile_image": "/data/profiles/...",
  "created_at": "2024-01-15 10:30:00",
  "type": "music_artist"
}
```

### Playlists

```json
{
  "id": 1,
  "title": "Playlist Title",
  "user_id": 10,
  "description": "Description...",
  "cover_path": "/data/covers/...",
  "is_public": 1,
  "created_at": "2024-01-15 10:30:00"
}
```

### Podcasts

```json
{
  "id": 1,
  "title": "Podcast Title",
  "creator_id": 5,
  "description": "Description...",
  "cover_path": "/data/covers/...",
  "created_at": "2024-01-15 10:30:00"
}
```

### Episodes

```json
{
  "id": 1,
  "title": "Episode Title",
  "podcast_id": 5,
  "description": "Description...",
  "duration": 3600,
  "file_path": "/data/podcasts/...",
  "published_at": "2024-01-15 10:30:00"
}
```

## Headers HTTP

### Headers de réponse

- **Content-Type** : `application/json; charset=utf-8`
- **Cache-Control** : `no-cache, no-store, must-revalidate`
- **X-Content-Type-Options** : `nosniff`

## Pagination

La pagination utilise le système offset/limit :

1. **Première page** : `?q=test&limit=50&offset=0`
2. **Deuxième page** : `?q=test&limit=50&offset=50`
3. **Troisième page** : `?q=test&limit=50&offset=100`

Le champ `next` dans la réponse fournit automatiquement l'URL pour la page suivante.

## Notes techniques

### Performance

- Les requêtes SQL sont optimisées pour ne sélectionner que les colonnes nécessaires
- La recherche utilise l'opérateur `LIKE` avec indexation
- Les résultats sont triés alphabétiquement

### Sécurité

- Protection contre les injections SQL via requêtes préparées
- Validation stricte des paramètres d'entrée
- Headers de sécurité appropriés

### Recherche "all"

Lorsque la ressource `all` est utilisée, l'API :

- Effectue des recherches dans toutes les tables
- Ajoute un champ `type` à chaque résultat
- Trie tous les résultats alphabétiquement ensemble
- Retourne une liste unifiée

## Architecture

```
api/search/
├── search.php              # Point d'entrée principal
├── search.md               # Cette documentation
├── controllers/            # Contrôleurs par ressource
│   ├── MusicController.php
│   ├── AlbumController.php
│   ├── ArtistController.php
│   ├── PlaylistController.php
│   ├── PodcastController.php
│   ├── EpisodeController.php
│   └── AllController.php
└── utils/
    └── ApiResponse.php     # Utilitaire de formatage des réponses
```

## Exemples d'intégration

### JavaScript (Fetch API)

```javascript
async function searchTracks(query, limit = 50, offset = 0) {
  const url = `/api/search/tracks?q=${encodeURIComponent(
    query
  )}&limit=${limit}&offset=${offset}`;

  try {
    const response = await fetch(url);
    const data = await response.json();

    if (response.ok) {
      return data;
    } else {
      console.error("Error:", data.error.message);
      return null;
    }
  } catch (error) {
    console.error("Network error:", error);
    return null;
  }
}

// Utilisation
const results = await searchTracks("love", 10, 0);
console.log(results.data);
```

### PHP (cURL)

```php
function searchAPI($resource, $query, $limit = 50, $offset = 0) {
    $url = "http://localhost/api/search/{$resource}?" . http_build_query([
        'q' => $query,
        'limit' => $limit,
        'offset' => $offset
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return json_decode($response, true);
}

// Utilisation
$results = searchAPI('tracks', 'love', 10, 0);
print_r($results['data']);
```

## Principes RESTful respectés

- **URLs coherentes** : Utilisation du pluriel uniquement
- **Methodes HTTP** : GET pour la lecture
- **Codes de statut** : Utilisation appropriee des codes HTTP
- **Format standard** : JSON avec UTF-8
- **Stateless** : Chaque requete est independante
- **Pagination** : Support complet avec metadonnees
- **Gestion d'erreurs** : Format coherent et informatif
- **Headers HTTP** : Headers appropries et securises

## Support et contribution

Pour toute question ou suggestion concernant cette API, veuillez contacter l'équipe de développement.
