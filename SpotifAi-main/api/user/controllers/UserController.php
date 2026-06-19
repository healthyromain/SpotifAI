<?php

/**
 * Classe UserController
 *
 * Gère les informations et profils des utilisateurs.
 * Permet de :
 *  - récupérer le profil d'un utilisateur (connecté ou par ID)
 *  - mettre à jour les informations du profil (username, email)
 *  - valider l'unicité des données (email, username)
 *
 * Les modifications d'email nécessitent une nouvelle vérification.
 */

class UserController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/user/profile ou GET /api/user/profile/{id}
    public function getProfile($userId = null)
    {
        if (!$userId) {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseUser::unauthorized('Authentification requise');
            }
            $userId = $user['user_id'];
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    user_id,
                    email,
                    username,
                    prenom,
                    nom,
                    date_created,
                    email_verified
                FROM users
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();

            if (!$profile) {
                ApiResponseUser::notFound('Utilisateur non trouvé');
            }

            ApiResponseUser::success(['profile' => $profile]);
        } catch (Exception $e) {
            error_log('Get profile error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la récupération du profil');
        }
    }


    // PUT /api/user/profile
    public function updateProfile()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseUser::unauthorized('Authentification requise');
        }

        $input = json_decode(file_get_contents('php://input'), true);

        try {
            $fields = [];
            $params = [];

            // Prénom
            if (isset($input['prenom'])) {
                $fields[] = 'prenom = ?';
                $params[] = $input['prenom'];
            }

            // Nom
            if (isset($input['nom'])) {
                $fields[] = 'nom = ?';
                $params[] = $input['nom'];
            }

            // Username
            if (!empty($input['username'])) {

                if (strlen($input['username']) < 3) {
                    ApiResponseUser::validationError('Le nom d\'utilisateur doit faire au moins 3 caractères');
                }

                $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ? AND user_id != ?");
                $stmt->execute([$input['username'], $user['user_id']]);
                if ($stmt->fetch()) {
                    ApiResponseUser::validationError('Ce nom d\'utilisateur est déjà utilisé');
                }

                $fields[] = 'username = ?';
                $params[] = $input['username'];
            }

            // Email
            if (!empty($input['email'])) {

                if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                    ApiResponseUser::validationError('Format d\'email invalide');
                }

                $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $stmt->execute([$input['email'], $user['user_id']]);
                if ($stmt->fetch()) {
                    ApiResponseUser::validationError('Cet email est déjà utilisé');
                }

                $fields[] = 'email = ?';
                $params[] = $input['email'];
                $fields[] = 'email_verified = FALSE';
            }

            if (empty($fields)) {
                ApiResponseUser::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $user['user_id'];

            $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE user_id = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponseUser::success(null, 'Profil mis à jour avec succès');
        } catch (Exception $e) {
            error_log('Update profile error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la mise à jour du profil');
        }
    }



    // DELETE /api/user/profile
    public function deleteProfile()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseUser::unauthorized();
        }

        $input = json_decode(file_get_contents('php://input'), true);

        // Demander confirmation par mot de passe
        if (empty($input['password'])) {
            ApiResponseUser::badRequest('Mot de passe requis pour confirmer la suppression');
        }

        try {
            // Vérifier le mot de passe
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $userRecord = $stmt->fetch();

            if (!password_verify($input['password'], $userRecord['password'])) {
                ApiResponseUser::unauthorized('Mot de passe incorrect');
            }

            // Suppression avec CASCADE (les données liées sont supprimées automatiquement par la BDD)
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);

            ApiResponseUser::success(null, 'Compte supprimé avec succès');
        } catch (Exception $e) {
            error_log('Delete profile error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la suppression du compte');
        }
    }

    // PUT /api/user/profile/password
    public function changePassword()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseUser::unauthorized();
        }

        $input = json_decode(file_get_contents('php://input'), true);

        $required = ['current_password', 'new_password', 'confirm_password'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                ApiResponseUser::badRequest("Le champ $field est requis");
            }
        }

        if ($input['new_password'] !== $input['confirm_password']) {
            ApiResponseUser::validationError('Les nouveaux mots de passe ne correspondent pas');
        }

        if (strlen($input['new_password']) < 8) {
            ApiResponseUser::validationError('Le nouveau mot de passe doit contenir au moins 8 caractères');
        }

        try {
            // Vérifier le mot de passe actuel
            $stmt = $this->pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $userRecord = $stmt->fetch();

            if (!password_verify($input['current_password'], $userRecord['password'])) {
                ApiResponseUser::unauthorized('Mot de passe actuel incorrect');
            }

            // Mettre à jour le mot de passe
            $hashedPassword = password_hash($input['new_password'], PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->execute([$hashedPassword, $user['user_id']]);

            ApiResponseUser::success(null, 'Mot de passe modifié avec succès');
        } catch (Exception $e) {
            error_log('Change password error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors du changement de mot de passe');
        }
    }

    // GET /api/user/profile/avatar/{id}
    public function getAvatar($userId = null)
    {
        if (!$userId) {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponseUser::unauthorized();
            }
            $userId = $user['user_id'];
        }

        try {
            $stmt = $this->pdo->prepare("SELECT avatar_url FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $result = $stmt->fetch();

            if (!$result) {
                ApiResponseUser::notFound('Utilisateur non trouvé');
            }

            $avatarUrl = $result['avatar_url'] ?? null;

            // Si pas d'avatar personnalisé, retourner l'URL d'un avatar par défaut
            if (!$avatarUrl) {
                $avatarUrl = '/assets/img/default-avatar.png';
            }

            ApiResponseUser::success(['avatar_url' => $avatarUrl], 'Avatar récupéré');
        } catch (Exception $e) {
            error_log('Get avatar error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la récupération de l\'avatar');
        }
    }

    // POST /api/user/profile/avatar
    public function uploadAvatar()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseUser::unauthorized();
        }

        // Vérifier qu'un fichier a été uploadé
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            ApiResponseUser::badRequest('Aucun fichier uploadé ou erreur lors de l\'upload');
        }

        $file = $_FILES['avatar'];

        // Vérifier le type de fichier
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            ApiResponseUser::validationError('Format de fichier non supporté. Utilisez JPG, PNG, GIF ou WebP');
        }

        // Vérifier la taille (max 5MB)
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            ApiResponseUser::validationError('Le fichier est trop volumineux (max 5MB)');
        }

        try {
            // Créer le dossier uploads/avatars s'il n'existe pas
            $uploadDir = __DIR__ . '/../../../assets/img/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Générer un nom de fichier unique
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = 'avatar_' . $user['user_id'] . '_' . time() . '.' . $extension;
            $targetPath = $uploadDir . $fileName;

            // Supprimer l'ancien avatar s'il existe
            $stmt = $this->pdo->prepare("SELECT avatar_url FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $oldAvatar = $stmt->fetch();

            if ($oldAvatar && $oldAvatar['avatar_url']) {
                $oldPath = __DIR__ . '/../../../' . ltrim($oldAvatar['avatar_url'], '/');
                if (file_exists($oldPath) && strpos($oldAvatar['avatar_url'], 'default-avatar') === false) {
                    @unlink($oldPath);
                }
            }

            // Déplacer le fichier uploadé
            if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
                ApiResponseUser::error('Erreur lors de l\'enregistrement du fichier');
            }

            // Mettre à jour la base de données
            $avatarUrl = '/assets/img/avatars/' . $fileName;
            $stmt = $this->pdo->prepare("UPDATE users SET avatar_url = ? WHERE user_id = ?");
            $stmt->execute([$avatarUrl, $user['user_id']]);

            ApiResponseUser::success(['avatar_url' => $avatarUrl], 'Avatar uploadé avec succès');
        } catch (Exception $e) {
            error_log('Upload avatar error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de l\'upload de l\'avatar');
        }
    }

    // DELETE /api/user/profile/avatar
    public function deleteAvatar()
    {
        $user = $this->getAuthenticatedUser();
        if (!$user) {
            ApiResponseUser::unauthorized();
        }

        try {
            // Récupérer l'avatar actuel
            $stmt = $this->pdo->prepare("SELECT avatar_url FROM users WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $result = $stmt->fetch();

            if (!$result || !$result['avatar_url']) {
                ApiResponseUser::success(null, 'Aucun avatar à supprimer');
            }

            $avatarUrl = $result['avatar_url'];

            // Ne pas supprimer les avatars par défaut
            if (strpos($avatarUrl, 'default-avatar') !== false) {
                ApiResponseUser::success(null, 'Avatar par défaut, rien à supprimer');
            }

            // Supprimer le fichier physique
            $filePath = __DIR__ . '/../../../' . ltrim($avatarUrl, '/');
            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            // Mettre à jour la base de données (NULL = avatar par défaut)
            $stmt = $this->pdo->prepare("UPDATE users SET avatar_url = NULL WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);

            ApiResponseUser::success(null, 'Avatar supprimé avec succès');
        } catch (Exception $e) {
            error_log('Delete avatar error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la suppression de l\'avatar');
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTUser::getUserFromToken($authHeader);
    }
}
