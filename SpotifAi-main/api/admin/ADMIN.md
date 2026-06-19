# API Admin

Module `/api/admin` pour gérer les utilisateurs et modérer le contenu.

## Ce qu'il faut

Table `users` avec la colonne `role` : `ENUM('user','artist','creator','admin')`

Auth par JWT : `Authorization: Bearer <token>`
Pour le dev : `X-User-Id: <id>` ou `?user_id=<id>`

**Accès admin uniquement sur toutes les routes.**

## Routes

### Gestion users

```
GET  /api/admin/users?query=&role=&limit=10&offset=0
GET  /api/admin/users/{user_id}
PATCH /api/admin/users/{user_id}
```

PATCH body (JSON):

```json
{
  "role": "user|artist|creator|admin",
  "email_verified": true,
  "username": "...",
  "age": 25,
  "prenom": "...",
  "nom": "...",
  "photo": "..."
}
```

### Modération contenu

**Tracks**

```
GET    /api/admin/tracks?query=&artist_id=&album_id=&limit=10&offset=0
PATCH  /api/admin/tracks/{track_id}
DELETE /api/admin/tracks/{track_id}
```

**Albums**

```
GET    /api/admin/albums?query=&artist_id=&limit=10&offset=0
PATCH  /api/admin/albums/{album_id}
DELETE /api/admin/albums/{album_id}
```

**Playlists**

```
GET    /api/admin/playlists?query=&user_id=&is_public=&limit=10&offset=0
PATCH  /api/admin/playlists/{playlist_id}
DELETE /api/admin/playlists/{playlist_id}
```

## Notes

Les DELETE sont définitifs. Si t'as besoin de soft delete, ajoute un champ `is_deleted` ou `hidden` dans la DB.
