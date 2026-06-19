<?php

/**
 * Classe PlayerController
 *
 * Gère le streaming audio et la lecture de contenu.
 * Permet de :
 *  - streamer des fichiers audio avec support du Range
 *  - gérer la lecture progressive (HTTP Range requests)
 *  - suivre les lectures et mettre à jour les compteurs
 *  - détecter automatiquement les types MIME audio
 *  - optimiser la bande passante avec partial content
 *
 * Cœur du système de lecture audio de la plateforme.
 */

class PlayerController
{
    private $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../../includes/db.php';
        $this->pdo = get_db_connection();
    }

    // GET /api/player/stream/{id}
    public function stream($trackId)
    {
        try {
            // Récupérer les informations du morceau
            $stmt = $this->pdo->prepare("
                SELECT t.track_id as id, t.title, t.duration, t.file_url as file_path,
                       'Podcast Fleur' as artist_name, 'Collection Podcast' as album_title 
                FROM tracks t 
                WHERE t.track_id = ?
            ");
            $stmt->execute([$trackId]);
            $track = $stmt->fetch();

            if (!$track) {
                ApiResponsePlayer::notFound('Morceau introuvable');
            }

            // Construire le chemin du fichier
            $filePath = __DIR__ . "/../../../uploads/music/" . $track['file_path'];

            if (!file_exists($filePath)) {
                ApiResponsePlayer::notFound('Fichier audio introuvable');
            }

            // Obtenir les informations du fichier
            $fileSize = filesize($filePath);
            $fileName = basename($filePath);
            $mimeType = $this->getAudioMimeType($filePath);

            // Gérer les requêtes Range pour le streaming
            $start = 0;
            $end = $fileSize - 1;
            $length = $fileSize;

            if (isset($_SERVER['HTTP_RANGE'])) {
                $range = $_SERVER['HTTP_RANGE'];
                if (preg_match('/bytes=(\d+)-(\d*)/', $range, $matches)) {
                    $start = (int)$matches[1];
                    if (!empty($matches[2])) {
                        $end = (int)$matches[2];
                    }
                }
                $length = $end - $start + 1;

                http_response_code(206);
                header('Accept-Ranges: bytes');
                header("Content-Range: bytes $start-$end/$fileSize");
            } else {
                http_response_code(200);
            }

            // Headers pour le streaming
            header('Content-Type: ' . $mimeType);
            header('Content-Length: ' . $length);
            header('Cache-Control: public, max-age=3600');
            header('Content-Disposition: inline; filename="' . $fileName . '"');

            // Ouvrir et streamer le fichier
            $file = fopen($filePath, 'rb');
            if ($file === false) {
                ApiResponsePlayer::error('Impossible de lire le fichier');
            }

            fseek($file, $start);

            // Streamer par chunks
            $chunkSize = 8192;
            $bytesRemaining = $length;

            while (!feof($file) && $bytesRemaining > 0) {
                $chunkSizeToRead = min($chunkSize, $bytesRemaining);
                $chunk = fread($file, $chunkSizeToRead);

                if ($chunk === false) break;

                echo $chunk;
                flush();

                $bytesRemaining -= strlen($chunk);

                if (connection_aborted()) break;
            }

            fclose($file);

            // Enregistrer dans l'historique si début du stream
            if ($start === 0) {
                $user = $this->getAuthenticatedUser();
                $userId = $user ? $user['user_id'] : 1;

                $historyStmt = $this->pdo->prepare("
                    INSERT INTO play_history (user_id, track_id, played_at, is_valid_play) 
                    VALUES (?, ?, NOW(), 1)
                ");
                $historyStmt->execute([$userId, $trackId]);
            }

            exit;
        } catch (Exception $e) {
            error_log('Stream error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors du streaming');
        }
    }

    // GET /api/player/queue
    public function getQueue()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $stmt = $this->pdo->prepare("
                SELECT pq.*, 
                       GROUP_CONCAT(qi.track_id ORDER BY qi.position) as track_ids,
                       COUNT(qi.track_id) as total_tracks
                FROM player_queue pq 
                LEFT JOIN queue_items qi ON pq.id = qi.queue_id 
                WHERE pq.user_id = ? 
                GROUP BY pq.id
                ORDER BY pq.created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$user['user_id']]);
            $queue = $stmt->fetch();

            if (!$queue) {
                ApiResponsePlayer::notFound('Aucune queue trouvée');
            }

            // Récupérer les détails des pistes
            $trackIds = explode(',', $queue['track_ids']);
            $tracks = [];

            foreach ($trackIds as $trackId) {
                $stmt = $this->pdo->prepare("
                    SELECT t.track_id as id, t.title, t.duration, t.file_url as file_path,
                           'Podcast Fleur' as artist_name, 'Collection Podcast' as album_title
                    FROM tracks t 
                    WHERE t.track_id = ?
                ");
                $stmt->execute([$trackId]);
                $track = $stmt->fetch();
                if ($track) {
                    $tracks[] = $track;
                }
            }

            ApiResponsePlayer::success([
                'queue_id' => $queue['id'],
                'current_index' => (int)$queue['current_index'],
                'shuffle_mode' => (bool)$queue['shuffle_mode'],
                'repeat_mode' => $queue['repeat_mode'],
                'total_tracks' => (int)$queue['total_tracks'],
                'tracks' => $tracks
            ]);
        } catch (Exception $e) {
            error_log('Get queue error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la récupération de la queue');
        }
    }

    // POST /api/player/queue
    public function createQueue()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['tracks'])) {
                ApiResponsePlayer::validationError('Liste de pistes requise', ['tracks' => 'requis']);
            }

            $tracks = $input['tracks'];
            $currentIndex = $input['current_index'] ?? 0;
            $shuffle = $input['shuffle'] ?? false;
            $repeat = $input['repeat'] ?? 'none';

            $this->pdo->beginTransaction();

            // Supprimer l'ancienne queue
            $stmt = $this->pdo->prepare("DELETE FROM player_queue WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);

            // Créer la nouvelle queue
            $queueId = uniqid('queue_');
            $stmt = $this->pdo->prepare("
                INSERT INTO player_queue (id, user_id, current_index, shuffle_mode, repeat_mode, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$queueId, $user['user_id'], $currentIndex, $shuffle, $repeat]);

            // Si shuffle activé, mélanger
            if ($shuffle) {
                shuffle($tracks);
            }

            // Ajouter les pistes
            foreach ($tracks as $index => $trackId) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO queue_items (queue_id, track_id, position) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$queueId, $trackId, $index]);
            }

            $this->pdo->commit();

            ApiResponsePlayer::created([
                'queue_id' => $queueId,
                'tracks' => $tracks,
                'current_index' => $currentIndex,
                'shuffle' => $shuffle,
                'repeat' => $repeat
            ], 'Queue créée avec succès');
        } catch (Exception $e) {
            $this->pdo->rollback();
            error_log('Create queue error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la création de la queue');
        }
    }

    // PUT /api/player/queue
    public function updateQueue()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            $fields = [];
            $params = [];

            if (isset($input['current_index'])) {
                $fields[] = 'current_index = ?';
                $params[] = $input['current_index'];
            }
            if (isset($input['shuffle_mode'])) {
                $fields[] = 'shuffle_mode = ?';
                $params[] = $input['shuffle_mode'];
            }
            if (isset($input['repeat_mode'])) {
                $fields[] = 'repeat_mode = ?';
                $params[] = $input['repeat_mode'];
            }

            if (empty($fields)) {
                ApiResponsePlayer::badRequest('Aucune donnée à mettre à jour');
            }

            $params[] = $user['user_id'];
            $sql = 'UPDATE player_queue SET ' . implode(', ', $fields) . ' WHERE user_id = ?';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            ApiResponsePlayer::success(null, 'Queue mise à jour avec succès');
        } catch (Exception $e) {
            error_log('Update queue error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la mise à jour de la queue');
        }
    }

    // DELETE /api/player/queue
    public function clearQueue()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $stmt = $this->pdo->prepare('DELETE FROM player_queue WHERE user_id = ?');
            $stmt->execute([$user['user_id']]);

            ApiResponsePlayer::success(null, 'Queue vidée avec succès');
        } catch (Exception $e) {
            error_log('Clear queue error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la suppression de la queue');
        }
    }

    // POST /api/player/play-count
    public function updatePlayCount()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (empty($input['track_id'])) {
                ApiResponsePlayer::validationError('ID de piste requis', ['track_id' => 'requis']);
            }

            $trackId = $input['track_id'];

            // Incrémenter le compteur de lecture
            $stmt = $this->pdo->prepare('UPDATE tracks SET play_count = play_count + 1 WHERE track_id = ?');
            $stmt->execute([$trackId]);

            // Ajouter à l'historique
            $stmt = $this->pdo->prepare("
                INSERT INTO play_history (user_id, track_id, played_at, is_valid_play) 
                VALUES (?, ?, NOW(), 1)
            ");
            $stmt->execute([$user['user_id'], $trackId]);

            ApiResponsePlayer::success(null, 'Compteur mis à jour');
        } catch (Exception $e) {
            error_log('Update play count error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la mise à jour du compteur');
        }
    }

    // GET /api/player/recently-played
    public function getRecentlyPlayed()
    {
        try {
            $user = $this->getAuthenticatedUser();
            if (!$user) {
                ApiResponsePlayer::unauthorized();
            }

            $limit = isset($_GET['limit']) ? min(50, max(1, intval($_GET['limit']))) : 20;

            $stmt = $this->pdo->prepare("
                SELECT DISTINCT t.track_id as id, t.title, t.duration, t.file_url as file_path,
                       'Podcast Fleur' as artist_name, 'Collection Podcast' as album_title,
                       ph.played_at
                FROM play_history ph
                JOIN tracks t ON ph.track_id = t.track_id
                WHERE ph.user_id = ?
                ORDER BY ph.played_at DESC
                LIMIT ?
            ");
            $stmt->execute([$user['user_id'], $limit]);
            $tracks = $stmt->fetchAll();

            ApiResponsePlayer::success(['tracks' => $tracks]);
        } catch (Exception $e) {
            error_log('Recently played error: ' . $e->getMessage());
            ApiResponsePlayer::error('Erreur lors de la récupération de l\'historique');
        }
    }

    private function getAudioMimeType($filePath)
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'mp3':
                return 'audio/mpeg';
            case 'wav':
                return 'audio/wav';
            case 'ogg':
                return 'audio/ogg';
            case 'm4a':
                return 'audio/mp4';
            case 'aac':
                return 'audio/aac';
            default:
                return 'audio/mpeg';
        }
    }

    private function getAuthenticatedUser()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        return JWTPlayer::getUserFromToken($authHeader);
    }
}
