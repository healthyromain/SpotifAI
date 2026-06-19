<?php

/**
 * Classe CoverController
 *
 * Gère l'upload et la gestion des images de profil (covers) des utilisateurs.
 * Permet de :
 *  - uploader une nouvelle photo de profil
 *  - valider le format et la taille des images
 *  - gérer le stockage sécurisé des fichiers
 *
 * Authentification JWT requise pour toutes les actions.
 */

require_once __DIR__ . '/../utils/ApiResponse.php';
require_once __DIR__ . '/../../user/utils/JWTUser.php';
require_once __DIR__ . '/../../../includes/db.php';

class CoverController
{
    private $db;
    private $userId = null;
    private $userRole = null;

    private $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    private $maxFileSize = 5 * 1024 * 1024; // 5 MB
    private $uploadDir = __DIR__ . '/../../../assets/img/profiles/';

    public function __construct()
    {
        $this->db = get_db_connection();
        $this->authenticateUser();
    }

    private function authenticateUser()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? null;

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            ApiResponseCover::unauthorized('Token manquant ou invalide');
        }

        $token = $matches[1];

        try {
            $payload = JWTUser::decode($token);
        } catch (Exception $e) {
            ApiResponseCover::unauthorized('Token invalide ou expiré');
        }

        $this->userId = $payload['user_id'];
        $this->userRole = $payload['role'];
    }

    /**
     * Upload une nouvelle cover (profile picture)
     * POST /api/cover/upload
     * Requires: multipart/form-data avec file
     */
    public function upload()
    {
        if (empty($_FILES['file'])) {
            ApiResponseCover::badRequest('Aucun fichier uploadé');
        }

        $file = $_FILES['file'];

        // Validation
        if ($file['error'] !== UPLOAD_ERR_OK) {
            ApiResponseCover::badRequest('Erreur lors de l\'upload du fichier');
        }

        if ($file['size'] > $this->maxFileSize) {
            ApiResponseCover::badRequest('Fichier trop volumineux (max 5 MB)');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $this->allowedTypes)) {
            ApiResponseCover::badRequest('Type de fichier non autorisé. Formats acceptés: JPEG, PNG, WebP');
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'profile_' . $this->userId . '_' . time() . '.' . $extension;
        $targetPath = $this->uploadDir . $filename;

        // Create directory if not exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            ApiResponseCover::error('Échec du déplacement du fichier');
        }

        // Delete old profile picture if exists
        try {
            $stmt = $this->db->prepare("SELECT photo FROM users WHERE id = ?");
            $stmt->execute([$this->userId]);
            $oldPhoto = $stmt->fetchColumn();

            if ($oldPhoto && file_exists($this->uploadDir . $oldPhoto)) {
                unlink($this->uploadDir . $oldPhoto);
            }
        } catch (Exception $e) {
            error_log('Error deleting old profile picture: ' . $e->getMessage());
        }

        // Update database
        try {
            $stmt = $this->db->prepare("UPDATE users SET photo = ? WHERE id = ?");
            $stmt->execute([$filename, $this->userId]);

            ApiResponseCover::success([
                'filename' => $filename,
                'url' => '/assets/img/profiles/' . $filename
            ], 'Cover uploadée avec succès', 201);
        } catch (Exception $e) {
            // Cleanup uploaded file on database error
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            error_log('Database error: ' . $e->getMessage());
            ApiResponseCover::error('Erreur lors de la mise à jour de la base de données');
        }
    }

    /**
     * Get all covers (admin only)
     * GET /api/cover/covers
     */
    public function index()
    {
        if ($this->userRole !== 'admin') {
            ApiResponseCover::forbidden('Accès réservé aux administrateurs');
        }

        try {
            $stmt = $this->db->query("
                SELECT id, username, email, photo, created_at 
                FROM users 
                WHERE photo IS NOT NULL
                ORDER BY created_at DESC
            ");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Add full URL to photos
            foreach ($users as &$user) {
                $user['photo_url'] = '/assets/img/profiles/' . $user['photo'];
            }

            ApiResponseCover::success($users, 'Liste des covers récupérée avec succès');
        } catch (Exception $e) {
            error_log('Database error: ' . $e->getMessage());
            ApiResponseCover::error('Erreur lors de la récupération des covers');
        }
    }

    /**
     * Get a specific user's cover
     * GET /api/cover/covers/:id
     */
    public function show($id)
    {
        if ($this->userRole !== 'admin' && $this->userId != $id) {
            ApiResponseCover::forbidden('Vous ne pouvez consulter que votre propre cover');
        }

        try {
            $stmt = $this->db->prepare("
                SELECT id, username, email, photo, created_at 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                ApiResponseCover::notFound('Utilisateur non trouvé');
            }

            if ($user['photo']) {
                $user['photo_url'] = '/assets/img/profiles/' . $user['photo'];
            }

            ApiResponseCover::success($user, 'Cover récupérée avec succès');
        } catch (Exception $e) {
            error_log('Database error: ' . $e->getMessage());
            ApiResponseCover::error('Erreur lors de la récupération de la cover');
        }
    }

    /**
     * Delete a cover
     * DELETE /api/cover/covers/:id
     */
    public function destroy($id)
    {
        if ($this->userRole !== 'admin' && $this->userId != $id) {
            ApiResponseCover::forbidden('Vous ne pouvez supprimer que votre propre cover');
        }

        try {
            // Get current photo
            $stmt = $this->db->prepare("SELECT photo FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $photo = $stmt->fetchColumn();

            if (!$photo) {
                ApiResponseCover::notFound('Aucune cover trouvée pour cet utilisateur');
            }

            // Delete file
            $filePath = $this->uploadDir . $photo;
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            // Update database
            $stmt = $this->db->prepare("UPDATE users SET photo = NULL WHERE id = ?");
            $stmt->execute([$id]);

            ApiResponseCover::success(null, 'Cover supprimée avec succès');
        } catch (Exception $e) {
            error_log('Database error: ' . $e->getMessage());
            ApiResponseCover::error('Erreur lors de la suppression de la cover');
        }
    }
}
