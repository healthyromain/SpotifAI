<?php

/**
 * Classe PlaylistController
 *
 * Gère les playlists utilisateur de la plateforme.
 * Permet de :
 *  - créer, modifier et supprimer des playlists
 *  - gérer la visibilité (publique/privée)
 *  - lister les playlists de l'utilisateur
 *  - créer automatiquement la playlist "Titres likés"
 *  - obtenir le nombre de tracks par playlist
 *
 * Authentification requise pour toutes les opérations.
 */

require_once __DIR__ . '/../../../includes/request.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../utils/ApiResponse.php';
require_once __DIR__ . '/../utils/AdminHelper.php';

class PlaylistController
{
    /**
     * Crée automatiquement la playlist "Titres likés" pour un nouvel utilisateur
     */
    public static function createLikedTitlesPlaylist($userId)
    {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare("INSERT INTO playlists (user_id, title, is_public, date_created) VALUES (?, ?, 0, NOW())");
            $stmt->execute([$userId, 'Titres likés']);
        } catch (Exception $e) {
            error_log('Erreur création playlist Titres likés: ' . $e->getMessage());
        }
    }
    private $userId;

    public function __construct()
    {
        $this->userId = $_SERVER['HTTP_USER_ID'] ?? null;
        if (!$this->userId) {
            ApiResponsePlaylists::unauthorized('Authentification requise');
        }
    }

    /**
     * GET /api/playlists - Récupérer toutes les playlists de l'utilisateur
     */
    public function index()
    {
        try {
            $playlists = request_db(
                "SELECT p.playlist_id, p.title, p.is_public, p.date_created, p.cover_url,
                        COUNT(pi.track_id) as track_count
                 FROM playlists p
                 LEFT JOIN playlist_items pi ON p.playlist_id = pi.playlist_id
                 WHERE p.user_id = ?
                 GROUP BY p.playlist_id, p.title, p.is_public, p.date_created, p.cover_url
                 ORDER BY p.date_created DESC",
                [$this->userId],
                false
            );

            ApiResponsePlaylists::success($playlists ?: []);
        } catch (Exception $e) {
            error_log('PlaylistController::index Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la récupération des playlists');
        }
    }

    /**
     * GET /api/playlists/{id} - Récupérer une playlist spécifique
     */
    public function show($id)
    {
        try {
            $playlist = request_db(
                "SELECT p.playlist_id, p.title, p.is_public, p.date_created, p.user_id, p.cover_url,
                        u.username,
                        COUNT(pi.track_id) as track_count
                 FROM playlists p
                 JOIN users u ON p.user_id = u.user_id
                 LEFT JOIN playlist_items pi ON p.playlist_id = pi.playlist_id
                 WHERE p.playlist_id = ?
                 GROUP BY p.playlist_id, p.title, p.is_public, p.date_created, p.user_id, p.cover_url, u.username",
                [$id],
                true
            );

            if (!$playlist) {
                ApiResponsePlaylists::notFound('Playlist non trouvée');
            }

            // Vérifier les permissions (admins peuvent accéder à tout)
            if (!$playlist['is_public'] && !AdminHelper::canModify($this->userId, $playlist['user_id'])) {
                ApiResponsePlaylists::forbidden('Accès refusé à cette playlist privée');
            }

            $playlist['is_public'] = (bool)$playlist['is_public'];
            $playlist['is_owner'] = $playlist['user_id'] == $this->userId;

            ApiResponsePlaylists::success($playlist);
        } catch (Exception $e) {
            error_log('PlaylistController::show Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la récupération de la playlist');
        }
    }

    /**
     * POST /api/playlists - Créer une nouvelle playlist
     */
    public function store()
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        $title = $data['title'] ?? null;
        $isPublic = $data['is_public'] ?? true;

        if (!$title || trim($title) === '') {
            ApiResponsePlaylists::badRequest('Le titre de la playlist est requis');
        }

        try {
            $pdo = get_db_connection();

            $stmt = $pdo->prepare("INSERT INTO playlists (user_id, title, is_public, date_created) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$this->userId, $title, $isPublic ? 1 : 0]);

            $playlistId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("SELECT playlist_id, title, is_public, cover_url, date_created FROM playlists WHERE playlist_id = ?");
            $stmt->execute([$playlistId]);
            $playlist = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($playlist) {
                $playlist['is_public'] = (bool)$playlist['is_public'];
            }

            ApiResponsePlaylists::created($playlist, 'Playlist créée avec succès');
        } catch (Exception $e) {
            error_log('PlaylistController::store Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la création de la playlist');
        }
    }

    /**
     * PUT /api/playlists/{id} - Mettre à jour une playlist
     */
    public function update($id)
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];

        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id FROM playlists WHERE playlist_id = ?",
            [$id],
            true
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
        }

        if (!AdminHelper::canModify($this->userId, $playlist['user_id'])) {
            ApiResponsePlaylists::forbidden('Vous n\'êtes pas autorisé à modifier cette playlist');
        }

        $title = $data['title'] ?? null;
        $isPublic = $data['is_public'] ?? null;

        if ($title === null && $isPublic === null) {
            ApiResponsePlaylists::badRequest('Au moins un champ à modifier requis');
        }

        try {
            $updates = [];
            $params = [];

            if ($title !== null) {
                $updates[] = 'title = ?';
                $params[] = $title;
            }
            if ($isPublic !== null) {
                $updates[] = 'is_public = ?';
                $params[] = $isPublic ? 1 : 0;
            }

            $params[] = $id;

            request_db(
                "UPDATE playlists SET " . implode(', ', $updates) . " WHERE playlist_id = ?",
                $params,
                true
            );

            $updated = request_db(
                "SELECT playlist_id, title, is_public, date_created FROM playlists WHERE playlist_id = ?",
                [$id],
                true
            );

            if ($updated) {
                $updated['is_public'] = (bool)$updated['is_public'];
            }

            ApiResponsePlaylists::success($updated, 'Playlist mise à jour avec succès');
        } catch (Exception $e) {
            error_log('PlaylistController::update Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la mise à jour');
        }
    }

    /**
     * DELETE /api/playlists/{id} - Supprimer une playlist
     */
    public function destroy($id)
    {
        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id, title FROM playlists WHERE playlist_id = ?",
            [$id],
            true
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
        }

        if (!AdminHelper::canModify($this->userId, $playlist['user_id'])) {
            ApiResponsePlaylists::forbidden('Vous n\'êtes pas autorisé à supprimer cette playlist');
        }

        $pdo = null;
        try {
            $pdo = get_db_connection();
            $pdo->beginTransaction();

            // Supprimer les items
            request_db(
                "DELETE FROM playlist_items WHERE playlist_id = ?",
                [$id],
                true
            );

            // Supprimer la playlist
            request_db(
                "DELETE FROM playlists WHERE playlist_id = ?",
                [$id],
                true
            );

            $pdo->commit();

            ApiResponsePlaylists::success(['message' => 'Playlist supprimée avec succès']);
        } catch (Exception $e) {
            if ($pdo) $pdo->rollBack();
            error_log('PlaylistController::destroy Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la suppression');
        }
    }

    /**
     * POST /api/playlists/{id}/duplicate - Dupliquer une playlist
     */
    public function duplicate($id)
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $newTitle = $data['new_title'] ?? null;
        $isPublic = $data['is_public'] ?? true;

        try {
            $pdo = get_db_connection();

            // Récupérer la playlist source
            $source = request_db(
                "SELECT user_id, title, is_public FROM playlists WHERE playlist_id = ?",
                [$id],
                true
            );

            if (!$source) {
                ApiResponsePlaylists::notFound('Playlist source non trouvée');
            }

            // Vérifier l'accès
            if (!$source['is_public'] && $source['user_id'] != $this->userId) {
                ApiResponsePlaylists::forbidden('Accès refusé à cette playlist privée');
            }

            if (!$newTitle) {
                $newTitle = $source['title'] . ' (Copie)';
            }

            $pdo->beginTransaction();

            // Créer la nouvelle playlist
            request_db(
                "INSERT INTO playlists (user_id, title, is_public, date_created) VALUES (?, ?, ?, NOW())",
                [$this->userId, $newTitle, $isPublic ? 1 : 0],
                true
            );

            $newId = $pdo->lastInsertId();

            // Copier les tracks
            $tracks = request_db(
                "SELECT track_id, position FROM playlist_items WHERE playlist_id = ? ORDER BY position",
                [$id],
                false
            );

            if ($tracks) {
                foreach ($tracks as $track) {
                    request_db(
                        "INSERT INTO playlist_items (playlist_id, track_id, position) VALUES (?, ?, ?)",
                        [$newId, $track['track_id'], $track['position']],
                        true
                    );
                }
            }

            $pdo->commit();

            $newPlaylist = request_db(
                "SELECT playlist_id, title, is_public, date_created FROM playlists WHERE playlist_id = ?",
                [$newId],
                true
            );

            if ($newPlaylist) {
                $newPlaylist['is_public'] = (bool)$newPlaylist['is_public'];
                $newPlaylist['tracks_copied'] = count($tracks ?: []);
            }

            ApiResponsePlaylists::created($newPlaylist, 'Playlist dupliquée avec succès');
        } catch (Exception $e) {
            if (isset($pdo)) $pdo->rollBack();
            error_log('PlaylistController::duplicate Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors de la duplication');
        }
    }

    /**
     * PUT /api/playlists/{id}/reorder - Réorganiser les pistes
     */
    public function reorder($id)
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $newOrder = $data['new_order'] ?? null;

        if (!$newOrder || !is_array($newOrder)) {
            ApiResponsePlaylists::badRequest('Nouvel ordre requis (new_order)');
        }

        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id FROM playlists WHERE playlist_id = ?",
            [$id],
            true
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
        }

        if ($playlist['user_id'] != $this->userId) {
            ApiResponsePlaylists::forbidden('Accès refusé');
        }

        try {
            $pdo = get_db_connection();
            $pdo->beginTransaction();

            $position = 1;
            foreach ($newOrder as $trackId) {
                request_db(
                    "UPDATE playlist_items SET position = ? WHERE playlist_id = ? AND track_id = ?",
                    [$position, $id, $trackId],
                    true
                );
                $position++;
            }

            $pdo->commit();

            ApiResponsePlaylists::success(['message' => 'Ordre mis à jour avec succès']);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('PlaylistController::reorder Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur lors du réordonnancement');
        }
    }

    /**
     * GET /api/playlists/user/{id}/playlists - Récupérer les playlists d'un utilisateur
     */
    public function getUserPlaylists()
    {
        $targetUserId = $_GET['user_id'] ?? $this->userId;
        $includePrivate = $_GET['include_private'] ?? 'false';

        try {
            $pdo = get_db_connection();

            $user = request_db(
                "SELECT user_id, username FROM users WHERE user_id = ?",
                [$targetUserId],
                true
            );

            if (!$user) {
                ApiResponsePlaylists::notFound('Utilisateur non trouvé');
            }

            $sql = "SELECT p.playlist_id, p.title, p.is_public, p.date_created, 
                           COUNT(pi.track_id) as track_count
                    FROM playlists p
                    LEFT JOIN playlist_items pi ON p.playlist_id = pi.playlist_id
                    WHERE p.user_id = ?";

            $params = [$targetUserId];

            if ($targetUserId != $this->userId || $includePrivate !== 'true') {
                $sql .= ' AND p.is_public = 1';
            }

            $sql .= ' GROUP BY p.playlist_id ORDER BY p.date_created DESC';

            $playlists = request_db($sql, $params, true);

            $formatted = [];
            foreach ($playlists ?: [] as $playlist) {
                $formatted[] = [
                    'playlist_id' => $playlist['playlist_id'],
                    'title' => $playlist['title'],
                    'is_public' => (bool)$playlist['is_public'],
                    'date_created' => $playlist['date_created'],
                    'track_count' => (int)$playlist['track_count'],
                    'is_owner' => $targetUserId == $this->userId
                ];
            }

            ApiResponsePlaylists::success([
                'user' => $user,
                'playlists' => $formatted,
                'total_playlists' => count($formatted)
            ]);
        } catch (Exception $e) {
            error_log('PlaylistController::getUserPlaylists Error: ' . $e->getMessage());
            ApiResponsePlaylists::error('Erreur serveur');
        }
    }

    /**
     * GET /api/playlists/{id}/tracks - Récupérer les tracks
     */
    public function getTracks($id)
    {
        require_once __DIR__ . '/PlaylistTrackController.php';
        $result = PlaylistTrackController::index($id);
        ApiResponsePlaylists::success($result);
    }

    /**
     * POST /api/playlists/{id}/tracks - Ajouter une track
     */
    public function addTrack($id)
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        require_once __DIR__ . '/PlaylistTrackController.php';
        $result = PlaylistTrackController::add($id, $data, $this->userId);
        ApiResponsePlaylists::success($result);
    }

    /**
     * DELETE /api/playlists/{id}/tracks - Retirer une track
     */
    public function removeTrack($id)
    {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $trackId = $data['track_id'] ?? null;

        if (!$trackId) {
            ApiResponsePlaylists::badRequest('track_id requis');
        }

        require_once __DIR__ . '/PlaylistTrackController.php';
        PlaylistTrackController::remove($id, $trackId, $this->userId);
    }

    /**
     * POST /api/playlists/{id}/cover - Upload une cover pour la playlist
     */
    public function uploadCover($id)
    {
        // Vérifier la propriété
        $playlist = request_db(
            "SELECT user_id FROM playlists WHERE playlist_id = ?",
            [$id],
            true
        );

        if (!$playlist) {
            ApiResponsePlaylists::notFound('Playlist non trouvée');
        }

        if ($playlist['user_id'] != $this->userId) {
            ApiResponsePlaylists::forbidden('Vous n\'êtes pas autorisé à modifier cette playlist');
        }

        if (empty($_FILES['cover'])) {
            ApiResponsePlaylists::badRequest('Aucun fichier uploadé');
        }

        $file = $_FILES['cover'];

        // Validation
        if ($file['error'] !== UPLOAD_ERR_OK) {
            ApiResponsePlaylists::badRequest('Erreur lors de l\'upload du fichier');
        }

        $maxFileSize = 5 * 1024 * 1024; // 5 MB
        if ($file['size'] > $maxFileSize) {
            ApiResponsePlaylists::badRequest('Fichier trop volumineux (max 5 MB)');
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            ApiResponsePlaylists::badRequest('Type de fichier non autorisé. Formats acceptés: JPEG, PNG, WebP');
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'playlist_' . $id . '_' . time() . '.' . $extension;
        $uploadDir = __DIR__ . '/../../../uploads/coverPlaylist/';
        $targetPath = $uploadDir . $filename;

        // Create directory if not exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            ApiResponsePlaylists::error('Échec du déplacement du fichier');
        }

        // Update database
        $coverUrl = '/uploads/coverPlaylist/' . $filename;
        request_db(
            "UPDATE playlists SET cover_url = ? WHERE playlist_id = ?",
            [$coverUrl, $id],
            true
        );

        ApiResponsePlaylists::success([
            'cover_url' => $coverUrl,
            'message' => 'Cover uploadée avec succès'
        ]);
    }
}
