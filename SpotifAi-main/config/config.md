# Configuration SpotifAi

## Mode Développement - Vérification d'email sans SMTP

Pour faciliter les tests sans avoir à configurer un serveur SMTP, le système peut fonctionner en **mode développement**.

### Activation du mode développement

Dans `config/secret.php`, commentez les lignes `SMTP_USER` et `SMTP_PASS` :

```php
// Configuration email - MODE DÉVELOPPEMENT
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
// define('SMTP_USER', 'votre-email@gmail.com');  // ← Commenté
// define('SMTP_PASS', 'votre-mot-de-passe');      // ← Commenté
```

### Fonctionnement

Quand le mode développement est actif :

1. **Lors de l'inscription** : Au lieu d'envoyer un email, le système affiche le lien de vérification dans les logs PHP
2. **Lors de la réinitialisation** : Le lien de reset est également affiché dans les logs

### Où trouver les liens ?

Les liens sont affichés dans **error_log** de PHP. Selon votre configuration :

#### Sur Windows (XAMPP)

- Fichier : `C:\xampp\apache\logs\error.log`
- Ou regardez dans la console PHP si vous utilisez le serveur intégré

#### Sur Docker

```bash
docker logs spotifai-php -f
```

#### Exemple de log

```
===================================================
EMAIL DE VERIFICATION
Pour: test@example.com
Username: testuser
LIEN DE VERIFICATION:
http://localhost:8080/index.php?page=email-verified&token=abc123def456...
===================================================
```

---

## Sécurisation des clés API

### Installation :

1. Modifiez `config/secrets.php` avec vos vraies clés API
2. **NE JAMAIS** commit ce fichier (il est dans .gitignore)
3. Sur le serveur de production, créez le même fichier avec les clés de production

### Clés à configurer :

- **database** : Paramètres de connexion BDD

### Structure de déploiement :

```
SpotifAi/
├── config/
│   └── secrets.php          ← Fichier local (non versionné)
├── includes/
│   ├── email.php             ← Charge secrets.php
│   └── db.php                ← Utilise secrets.php
└── .gitignore                ← Protège secrets.php
```

### Sécurité :

Clés API protégées  
Pas de commit accidentel  
Configuration par environnement  
Gestion d'erreurs si clé manquante

### Code secrets.php :

```php
<?php
// config/secret.php - Configuration Docker

// Configuration base de données
define('DB_HOST', 'db');  // Nom du service dans docker-compose
define('DB_NAME', 'spotifai');
define('DB_USER', 'spotifai_user');
define('DB_PASS', 'spotifai_pass');
define('DB_PORT', 3306);

// Configuration email
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');

// Configuration app
define('FROM_EMAIL', '');
define('FROM_NAME', 'SpotifAi');
define('APP_URL', 'http://localhost:8080');
define('DEBUG_MODE', true);

// JWT Secret
define('JWT_SECRET', 'your-super-secret-jwt-key-change-this-in-production');

?>
```

### En production :

- Créer `config/secrets.php` sur le serveur
- Utiliser les vraies clés de production
- Permissions fichier : 600 (lecture propriétaire uniquement)
