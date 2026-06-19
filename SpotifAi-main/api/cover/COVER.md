# COVER API

API RESTful pour la gestion des photos de profil (covers) des utilisateurs.

## Base URL

```
/api/cover
```

## Authentication

Tous les endpoints nécessitent un token JWT valide dans le header Authorization :

```
Authorization: Bearer <token>
```

---

## Endpoints

### 1. Upload Cover

Upload une nouvelle photo de profil pour l'utilisateur connecté.

**URL** : `/api/cover/upload`  
**Méthode** : `POST`  
**Auth requise** : Oui  
**Content-Type** : `multipart/form-data`

**Paramètres de la requête** :
| Champ | Type | Requis | Description |
|-------|------|--------|-------------|
| file | File | Oui | Fichier image (JPEG, PNG, WebP, max 5 MB) |

**Exemple de requête (JavaScript)** :

```javascript
const formData = new FormData();
formData.append("file", fileInput.files[0]);

fetch("http://localhost/SpotifAi/api/cover/upload", {
  method: "POST",
  headers: {
    Authorization: `Bearer ${token}`,
  },
  body: formData,
})
  .then((response) => response.json())
  .then((data) => console.log(data));
```

**Réponse de succès** :

- **Code** : `201 CREATED`
- **Contenu** :

```json
{
  "success": true,
  "message": "Cover uploadée avec succès",
  "data": {
    "filename": "profile_42_1678901234.jpg",
    "url": "/assets/img/profiles/profile_42_1678901234.jpg"
  }
}
```

**Réponses d'erreur** :

- **Code** : `400 BAD REQUEST` - Aucun fichier, type invalide ou taille excessive
- **Code** : `401 UNAUTHORIZED` - Token manquant ou invalide
- **Code** : `500 INTERNAL SERVER ERROR` - Erreur serveur

---

### 2. Get All Covers (Admin)

Récupère la liste de tous les utilisateurs ayant une photo de profil.

**URL** : `/api/cover/covers`  
**Méthode** : `GET`  
**Auth requise** : Oui (Admin uniquement)

**Exemple de requête** :

```javascript
fetch("http://localhost/SpotifAi/api/cover/covers", {
  headers: {
    Authorization: `Bearer ${adminToken}`,
  },
})
  .then((response) => response.json())
  .then((data) => console.log(data));
```

**Réponse de succès** :

- **Code** : `200 OK`
- **Contenu** :

```json
{
  "success": true,
  "message": "Liste des covers récupérée avec succès",
  "data": [
    {
      "id": "42",
      "username": "john_doe",
      "email": "john@example.com",
      "photo": "profile_42_1678901234.jpg",
      "photo_url": "/assets/img/profiles/profile_42_1678901234.jpg",
      "created_at": "2024-01-15 10:30:00"
    }
  ]
}
```

**Réponses d'erreur** :

- **Code** : `401 UNAUTHORIZED` - Token invalide
- **Code** : `403 FORBIDDEN` - Utilisateur non admin
- **Code** : `500 INTERNAL SERVER ERROR` - Erreur serveur

---

### 3. Get User Cover

Récupère la photo de profil d'un utilisateur spécifique.

**URL** : `/api/cover/covers/:id`  
**Méthode** : `GET`  
**Auth requise** : Oui  
**Permissions** : Admin ou propriétaire du profil

**Paramètres URL** :
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | Integer | ID de l'utilisateur |

**Exemple de requête** :

```javascript
fetch("http://localhost/SpotifAi/api/cover/covers/42", {
  headers: {
    Authorization: `Bearer ${token}`,
  },
})
  .then((response) => response.json())
  .then((data) => console.log(data));
```

**Réponse de succès** :

- **Code** : `200 OK`
- **Contenu** :

```json
{
  "success": true,
  "message": "Cover récupérée avec succès",
  "data": {
    "id": "42",
    "username": "john_doe",
    "email": "john@example.com",
    "photo": "profile_42_1678901234.jpg",
    "photo_url": "/assets/img/profiles/profile_42_1678901234.jpg",
    "created_at": "2024-01-15 10:30:00"
  }
}
```

**Réponses d'erreur** :

- **Code** : `401 UNAUTHORIZED` - Token invalide
- **Code** : `403 FORBIDDEN` - Accès non autorisé
- **Code** : `404 NOT FOUND` - Utilisateur non trouvé
- **Code** : `500 INTERNAL SERVER ERROR` - Erreur serveur

---

### 4. Delete Cover

Supprime la photo de profil d'un utilisateur.

**URL** : `/api/cover/covers/:id`  
**Méthode** : `DELETE`  
**Auth requise** : Oui  
**Permissions** : Admin ou propriétaire du profil

**Paramètres URL** :
| Paramètre | Type | Description |
|-----------|------|-------------|
| id | Integer | ID de l'utilisateur |

**Exemple de requête** :

```javascript
fetch("http://localhost/SpotifAi/api/cover/covers/42", {
  method: "DELETE",
  headers: {
    Authorization: `Bearer ${token}`,
  },
})
  .then((response) => response.json())
  .then((data) => console.log(data));
```

**Réponse de succès** :

- **Code** : `200 OK`
- **Contenu** :

```json
{
  "success": true,
  "message": "Cover supprimée avec succès",
  "data": null
}
```

**Réponses d'erreur** :

- **Code** : `401 UNAUTHORIZED` - Token invalide
- **Code** : `403 FORBIDDEN` - Accès non autorisé
- **Code** : `404 NOT FOUND` - Aucune cover trouvée
- **Code** : `500 INTERNAL SERVER ERROR` - Erreur serveur

---

## Codes d'erreur communs

| Code | Signification                                   |
| ---- | ----------------------------------------------- |
| 200  | OK - Requête réussie                            |
| 201  | CREATED - Ressource créée avec succès           |
| 400  | BAD REQUEST - Paramètres invalides              |
| 401  | UNAUTHORIZED - Token manquant ou invalide       |
| 403  | FORBIDDEN - Permissions insuffisantes           |
| 404  | NOT FOUND - Ressource non trouvée               |
| 405  | METHOD NOT ALLOWED - Méthode HTTP non supportée |
| 500  | INTERNAL SERVER ERROR - Erreur serveur          |

---

## Contraintes

### Upload de fichiers

- **Types acceptés** : JPEG, PNG, WebP
- **Taille maximale** : 5 MB
- **Nommage** : Automatique - `profile_{user_id}_{timestamp}.{extension}`
- **Stockage** : `/assets/img/profiles/`
- **Comportement** : L'ancienne photo est automatiquement supprimée lors d'un nouvel upload

### Permissions

- **Upload** : Tout utilisateur authentifié peut uploader sa propre cover
- **Get All** : Réservé aux administrateurs
- **Get One** : Administrateur ou propriétaire du profil
- **Delete** : Administrateur ou propriétaire du profil

---

## Exemples d'utilisation

### Upload complet avec preview

```javascript
const fileInput = document.getElementById("profile-pic");
const token = localStorage.getItem("jwt_token");

fileInput.addEventListener("change", async (e) => {
  const file = e.target.files[0];

  // Validation côté client
  if (!file.type.match("image/(jpeg|png|webp)")) {
    alert("Format non supporté");
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    alert("Fichier trop volumineux (max 5 MB)");
    return;
  }

  const formData = new FormData();
  formData.append("file", file);

  try {
    const response = await fetch("http://localhost/SpotifAi/api/cover/upload", {
      method: "POST",
      headers: {
        Authorization: `Bearer ${token}`,
      },
      body: formData,
    });

    const data = await response.json();

    if (data.success) {
      // Update UI with new profile picture
      document.getElementById("current-profile").src = data.data.url;
      alert("Photo de profil mise à jour !");
    } else {
      alert(data.message);
    }
  } catch (error) {
    console.error("Erreur:", error);
    alert("Erreur lors de l'upload");
  }
});
```

### Supprimer sa photo de profil

```javascript
async function deleteProfilePicture() {
  const token = localStorage.getItem("jwt_token");
  const userId = getCurrentUserId(); // Function to get current user ID

  if (!confirm("Supprimer votre photo de profil ?")) {
    return;
  }

  try {
    const response = await fetch(
      `http://localhost/SpotifAi/api/cover/covers/${userId}`,
      {
        method: "DELETE",
        headers: {
          Authorization: `Bearer ${token}`,
        },
      }
    );

    const data = await response.json();

    if (data.success) {
      // Reset to default profile picture
      document.getElementById("current-profile").src =
        "/assets/img/default-avatar.png";
      alert("Photo supprimée");
    }
  } catch (error) {
    console.error("Erreur:", error);
  }
}
```
