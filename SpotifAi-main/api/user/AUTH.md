# API Authentication - Documentation

Base URL: `http://localhost/SpotifAi/api/user/auth`

## Endpoints

### 1. Inscription (Register)

Crée un nouveau compte utilisateur et envoie un email de vérification.

**Endpoint:** `POST /api/user/auth/register`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
  "username": "john_doe",
  "email": "john@example.com",
  "password": "motdepasse123",
  "age": 25
}
```

**Réponse succès (201):**

```json
{
  "success": true,
  "data": {
    "user_id": "42",
    "email": "john@example.com",
    "username": "john_doe"
  },
  "message": "Compte créé avec succès. Vérifiez votre email."
}
```

**Réponses erreur:**

- `400` : Données invalides (validation échouée)
- `409` : Email ou username déjà utilisé
- `500` : Erreur serveur

---

### 2. Connexion (Login)

Authentifie un utilisateur et retourne un token JWT.

**Endpoint:** `POST /api/user/auth/login`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
  "email": "john@example.com",
  "password": "motdepasse123"
}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "user": {
      "user_id": "42",
      "email": "john@example.com",
      "username": "john_doe",
      "role": "user"
    }
  },
  "message": "Connexion réussie"
}
```

**Réponses erreur:**

- `400` : Email ou mot de passe manquant
- `401` : Identifiants incorrects
- `403` : Email non vérifié
- `500` : Erreur serveur

---

### 3. Déconnexion (Logout)

Déconnecte l'utilisateur (côté client, suppression du token).

**Endpoint:** `POST /api/user/auth/logout`

**Headers:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "message": "Déconnexion réussie"
}
```

---

### 4. Vérification Email

Vérifie l'adresse email d'un utilisateur avec le token reçu par email.

**Endpoint:** `POST /api/user/auth/verify-email`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6"
}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "message": "Email vérifié avec succès"
}
```

**Réponses erreur:**

- `400` : Token invalide ou expiré
- `500` : Erreur serveur

---

### 5. Mot de passe oublié

Génère un token de réinitialisation et envoie un email.

**Endpoint:** `POST /api/user/auth/forgot-password`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
  "email": "john@example.com"
}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "message": "Email de réinitialisation envoyé"
}
```

**Réponses erreur:**

- `400` : Email manquant
- `404` : Email non trouvé
- `500` : Erreur serveur

---

### 6. Réinitialisation du mot de passe

Réinitialise le mot de passe avec le token reçu par email.

**Endpoint:** `POST /api/user/auth/reset-password`

**Headers:**

```
Content-Type: application/json
```

**Body:**

```json
{
  "token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6",
  "new_password": "nouveaumotdepasse123"
}
```

**Réponse succès (200):**

```json
{
  "success": true,
  "message": "Mot de passe réinitialisé avec succès"
}
```

**Réponses erreur:**

- `400` : Token invalide, expiré ou mot de passe invalide
- `500` : Erreur serveur

---

## Règles de validation

### Username

- Requis
- Minimum 3 caractères
- Maximum 50 caractères
- Caractères alphanumériques et underscore uniquement

### Email

- Requis
- Format email valide

### Password

- Requis
- Minimum 6 caractères

### Age

- Requis
- Nombre entier
- Minimum 13 ans

---

## Authentification JWT

Après connexion, le token JWT doit être inclus dans les headers des requêtes authentifiées :

```
Authorization: Bearer {votre_token_jwt}
```

Le token contient :

- user_id
- email
- username
- role

Durée de validité : définie dans la configuration JWT.

---

## Gestion des emails

Les emails sont envoyés via Gmail SMTP pour :

- Vérification du compte (inscription)
- Réinitialisation du mot de passe

Configuration SMTP dans `config/secrets.php`.

---

## Codes de statut HTTP

- `200 OK` : Succès
- `201 Created` : Ressource créée
- `400 Bad Request` : Requête invalide
- `401 Unauthorized` : Non authentifié
- `403 Forbidden` : Accès refusé
- `404 Not Found` : Ressource non trouvée
- `409 Conflict` : Conflit (email/username existe)
- `500 Internal Server Error` : Erreur serveur
