<?php

/**
 * Classe AuthController
 *
 * Gère l'authentification et l'inscription des utilisateurs.
 * Permet de :
 *  - connexion avec email/mot de passe et génération de JWT
 *  - inscription de nouveaux utilisateurs
 *  - vérification d'email via token
 *  - réinitialisation de mot de passe
 *  - déconnexion
 *
 * Utilise JWT pour l'authentification et envoie des emails de confirmation.
 */

require_once __DIR__ . '/../utils/ApiResponse.php';
require_once __DIR__ . '/../utils/JWTUser.php';

class AuthController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // POST /api/user/auth/login
    public function login()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['email']) || empty($input['password'])) {
            ApiResponseUser::validationError('Email et mot de passe requis', [
                'email' => empty($input['email']) ? 'requis' : null,
                'password' => empty($input['password']) ? 'requis' : null
            ]);
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id, email, password, username, role, email_verified FROM users WHERE email = ?");
            $stmt->execute([$input['email']]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($input['password'], $user['password'])) {
                ApiResponseUser::unauthorized('Email ou mot de passe incorrect');
            }

            if (!$user['email_verified']) {
                ApiResponseUser::forbidden('Veuillez vérifier votre adresse email avant de vous connecter');
            }

            // Générer le token JWT
            $tokenPayload = [
                'user_id' => $user['user_id'],
                'email' => $user['email'],
                'username' => $user['username'],
                'role' => $user['role']
            ];

            $token = JWTUser::encode($tokenPayload);

            ApiResponseUser::success([
                'token' => $token,
                'user' => [
                    'user_id' => $user['user_id'],
                    'email' => $user['email'],
                    'username' => $user['username'],
                    'role' => $user['role']
                ]
            ], 'Connexion réussie');
        } catch (Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la connexion');
        }
    }

    // POST /api/user/auth/logout
    public function logout()
    {
        // Avec JWT, on peut simplement informer le client de supprimer le token
        // Dans une implémentation plus avancée, on pourrait blacklister le token
        ApiResponseUser::success(null, 'Déconnexion réussie');
    }

    // POST /api/user/auth/register
    public function register()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        $errors = $this->validateRegistration($input);
        if (!empty($errors)) {
            ApiResponseUser::validationError('Données invalides', $errors);
        }

        try {
            // Vérifier si l'email existe déjà
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$input['email']]);
            if ($stmt->fetch()) {
                ApiResponseUser::validationError('Cet email est déjà utilisé', ['email' => 'déjà utilisé']);
            }

            // Vérifier si le username existe déjà
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->execute([$input['username']]);
            if ($stmt->fetch()) {
                ApiResponseUser::validationError('Ce nom d\'utilisateur est déjà utilisé', ['username' => 'déjà utilisé']);
            }

            $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);
            $verificationToken = bin2hex(random_bytes(32));
            $tokenExpiry = date('Y-m-d H:i:s', strtotime('+2 hours'));

            $stmt = $this->pdo->prepare("
                INSERT INTO users (email, password, username, age, date_created, role, email_verified, verification_token, token_expiry) 
                VALUES (?, ?, ?, ?, NOW(), 'user', FALSE, ?, ?)
            ");

            if ($stmt->execute([$input['email'], $hashedPassword, $input['username'], $input['age'] ?? null, $verificationToken, $tokenExpiry])) {
                $userId = $this->pdo->lastInsertId();

                // Créer automatiquement la playlist "Titres likés"
                require_once __DIR__ . '/../../playlists/controllers/PlaylistController.php';
                PlaylistController::createLikedTitlesPlaylist($userId);

                // Envoyer l'email de vérification
                try {
                    require_once __DIR__ . '/../utils/EmailService.php';
                    $emailService = new EmailService();
                    $emailResult = $emailService->sendVerificationEmail(
                        $input['email'],
                        $input['username'],
                        $verificationToken
                    );

                    // Adapter le message selon le mode (dev ou production)
                    $successMessage = 'Compte créé avec succès. ';
                    $responseData = [
                        'user_id' => $userId,
                        'email' => $input['email'],
                        'username' => $input['username']
                    ];

                    if ($emailResult['success']) {
                        // Email envoyé (production) ou lien loggé (dev)
                        $successMessage .= $emailResult['message'] ?? 'Vérifiez votre email pour activer votre compte.';
                        // Ajouter le lien dans la réponse si mode dev
                        if (isset($emailResult['dev_link'])) {
                            $responseData['verification_link'] = $emailResult['dev_link'];
                        }
                    } else {
                        // Échec d'envoi
                        $successMessage .= 'Une erreur est survenue lors de l\'envoi de l\'email de vérification.';
                        error_log('Failed to send verification email: ' . json_encode($emailResult));
                    }
                } catch (Exception $emailError) {
                    error_log('Email service error: ' . $emailError->getMessage());
                    $successMessage = 'Compte créé avec succès. Une erreur est survenue lors de l\'envoi de l\'email de vérification.';
                }

                ApiResponseUser::created($responseData, $successMessage);
            }
        } catch (Exception $e) {
            error_log('Registration error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la création du compte');
        }
    }

    // POST /api/user/auth/verify-email
    public function verifyEmail()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['token'])) {
            ApiResponseUser::badRequest('Token de vérification requis');
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id, email, email_verified, token_expiry FROM users WHERE verification_token = ?");
            $stmt->execute([$input['token']]);
            $user = $stmt->fetch();

            if (!$user) {
                ApiResponseUser::badRequest('Token de vérification invalide');
            }

            if ($user['email_verified']) {
                ApiResponseUser::success(null, 'Email déjà vérifié');
            }

            if (strtotime($user['token_expiry']) < time()) {
                ApiResponseUser::badRequest('Token de vérification expiré');
            }

            $stmt = $this->pdo->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL, token_expiry = NULL WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);

            ApiResponseUser::success(null, 'Email vérifié avec succès');
        } catch (Exception $e) {
            error_log('Email verification error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la vérification');
        }
    }

    // POST /api/user/auth/forgot-password
    public function forgotPassword()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['email'])) {
            ApiResponseUser::badRequest('Email requis');
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$input['email']]);
            $user = $stmt->fetch();

            if ($user) {
                $resetToken = bin2hex(random_bytes(32));
                $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

                $stmt = $this->pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE user_id = ?");
                $stmt->execute([$resetToken, $tokenExpiry, $user['user_id']]);

                // Récupérer le username pour l'email
                $stmt = $this->pdo->prepare("SELECT username FROM users WHERE user_id = ?");
                $stmt->execute([$user['user_id']]);
                $userData = $stmt->fetch();

                // Envoyer l'email de réinitialisation
                try {
                    require_once __DIR__ . '/../utils/EmailService.php';
                    $emailService = new EmailService();
                    $emailResult = $emailService->sendPasswordResetEmail(
                        $input['email'],
                        $userData['username'],
                        $resetToken
                    );

                    // Adapter le message selon le mode (dev ou production)
                    $successMessage = 'Si cet email existe, ';
                    if (isset($emailResult['dev_link'])) {
                        // Mode développement : lien dans les logs
                        $successMessage .= 'le lien de réinitialisation est disponible dans les logs de la console.';
                    } else if ($emailResult['success']) {
                        // Mode production : email envoyé
                        $successMessage .= 'vous recevrez les instructions de réinitialisation par email.';
                    } else {
                        // Échec d'envoi : lien dans les logs en fallback
                        $successMessage .= 'le lien de réinitialisation est disponible dans les logs de la console.';
                        error_log('Failed to send password reset email: ' . json_encode($emailResult));
                    }
                } catch (Exception $emailError) {
                    error_log('Email service error: ' . $emailError->getMessage());
                    $successMessage = 'Si cet email existe, le lien de réinitialisation est disponible dans les logs de la console.';
                }
            } else {
                // Email n'existe pas, mais on garde le message vague pour la sécurité
                $successMessage = 'Si cet email existe, vous recevrez les instructions de réinitialisation.';
            }

            // Toujours renvoyer succès pour éviter l'énumération d'emails
            ApiResponseUser::success(null, $successMessage);
        } catch (Exception $e) {
            error_log('Forgot password error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la demande de réinitialisation');
        }
    }

    // POST /api/user/auth/reset-password
    public function resetPassword()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (empty($input['token']) || empty($input['password'])) {
            ApiResponseUser::badRequest('Token et nouveau mot de passe requis');
        }

        if (strlen($input['password']) < 8) {
            ApiResponseUser::validationError('Le mot de passe doit contenir au moins 8 caractères');
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id, reset_token_expiry FROM users WHERE reset_token = ?");
            $stmt->execute([$input['token']]);
            $user = $stmt->fetch();

            if (!$user) {
                ApiResponseUser::badRequest('Token de réinitialisation invalide');
            }

            if (strtotime($user['reset_token_expiry']) < time()) {
                ApiResponseUser::badRequest('Token de réinitialisation expiré');
            }

            $hashedPassword = password_hash($input['password'], PASSWORD_DEFAULT);
            $stmt = $this->pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE user_id = ?");
            $stmt->execute([$hashedPassword, $user['user_id']]);

            ApiResponseUser::success(null, 'Mot de passe réinitialisé avec succès');
        } catch (Exception $e) {
            error_log('Reset password error: ' . $e->getMessage());
            ApiResponseUser::error('Erreur lors de la réinitialisation');
        }
    }

    private function validateRegistration($input)
    {
        $errors = [];

        if (empty($input['email'])) {
            $errors['email'] = 'requis';
        } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'format invalide';
        }

        if (empty($input['password'])) {
            $errors['password'] = 'requis';
        } elseif (strlen($input['password']) < 8) {
            $errors['password'] = 'minimum 8 caractères';
        }

        if (empty($input['username'])) {
            $errors['username'] = 'requis';
        } elseif (strlen($input['username']) < 3) {
            $errors['username'] = 'minimum 3 caractères';
        }

        if (isset($input['age'])) {
            $age = intval($input['age']);
            if ($age < 13) {
                $errors['age'] = 'vous devez avoir au moins 13 ans';
            } elseif ($age > 120) {
                $errors['age'] = 'âge invalide';
            }
        }

        return $errors;
    }
}
