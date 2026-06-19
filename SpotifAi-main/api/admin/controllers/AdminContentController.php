<?php

/**
 * Classe AdminContentController
 *
 * Gère la modération du contenu par les admins (tracks, albums, playlists).
 * Permet de :
 *  - lister et rechercher le contenu avec filtres
 *  - modifier les métadonnées (titre, artiste, visibilité, etc.)
 *  - supprimer définitivement du contenu
 *
 * Toutes les actions sont tracées dans les logs d'audit.
 */

require_once __DIR__ . '/../utils/ApiResponse.php';
require_once __DIR__ . '/../../includes/request.php';

class AdminContentController
{
    private array $adminUser;

    public function __construct(array $adminUser)
    {
        $this->adminUser = $adminUser;
    }

    private function clampInt($value, $default, $min, $max): int
    {
        if (!isset($value) || $value === '') return $default;
        if (!is_numeric($value)) return $default;
        $v = (int)$value;
        if ($v < $min) return $min;
        if ($v > $max) return $max;
        return $v;
    }

    private function getJsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (!$raw) return [];
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private function audit(string $action, string $entityType, ?int $entityId, array $details = []): void
    {
        try {
            request_db(
                "INSERT INTO admin_audit_logs (admin_user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)",
                [
                    (int)$this->adminUser['user_id'],
                    $action,
                    $entityType,
                    $entityId,
                    json_encode($details, JSON_UNESCAPED_UNICODE)
                ],
                false
            );
        } catch (Throwable $e) {
            // ignore si table non créée
        }
    }

    // -------- TRACKS --------
    public function listTracks()
    {
        $limit  = $this->clampInt($_GET['limit'] ?? null, 10, 1, 50);
        $offset = $this->clampInt($_GET['offset'] ?? null, 0, 0, 1000000);

        $query = isset($_GET['query']) ? trim((string)$_GET['query']) : '';
        $artistId = isset($_GET['artist_id']) && is_numeric($_GET['artist_id']) ? (int)$_GET['artist_id'] : null;
        $albumId  = isset($_GET['album_id']) && is_numeric($_GET['album_id']) ? (int)$_GET['album_id'] : null;

        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(t.title LIKE ? OR t.genre LIKE ?)";
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }
        if ($albumId) {
            $where[] = "t.album_id = ?";
            $params[] = $albumId;
        }
        if ($artistId) {
            $where[] = "mapt.artist_id = ?";
            $params[] = $artistId;
        }

        $whereSql = count($where) ? ("WHERE " . implode(" AND ", $where)) : "";

        $sql = "
            SELECT
                t.track_id, t.title, t.duration, t.release_date, t.file_url, t.genre, t.album_id,
                al.title AS album_title,
                GROUP_CONCAT(DISTINCT ma.name ORDER BY ma.name SEPARATOR ', ') AS artists
            FROM tracks t
            LEFT JOIN albums al ON al.album_id = t.album_id
            LEFT JOIN music_artist_performs_track mapt ON mapt.track_id = t.track_id
            LEFT JOIN music_artists ma ON ma.artist_id = mapt.artist_id
            $whereSql
            GROUP BY t.track_id, t.title, t.duration, t.release_date, t.file_url, t.genre, t.album_id, al.title
            ORDER BY t.track_id DESC
            LIMIT $limit OFFSET $offset
        ";

        $rows = request_db($sql, $params, false);

        ApiResponseAdmin::success([
            'items' => array_map(function ($r) {
                return [
                    'track_id' => (int)$r['track_id'],
                    'title' => $r['title'],
                    'duration' => $r['duration'] !== null ? (int)$r['duration'] : null,
                    'release_date' => $r['release_date'],
                    'file_url' => $r['file_url'],
                    'genre' => $r['genre'],
                    'album_id' => $r['album_id'] !== null ? (int)$r['album_id'] : null,
                    'album_title' => $r['album_title'],
                    'artists' => $r['artists'] ? explode(', ', $r['artists']) : []
                ];
            }, $rows),
            'meta' => [
                'limit' => $limit,
                'offset' => $offset,
                'query' => $query !== '' ? $query : null,
                'artist_id' => $artistId,
                'album_id' => $albumId
            ]
        ]);
    }

    public function updateTrack(int $trackId)
    {
        $existing = request_db("SELECT track_id FROM tracks WHERE track_id = ?", [$trackId], false);
        if (!$existing) ApiResponseAdmin::notFound("Track non trouvée");

        $body = $this->getJsonBody();
        if (empty($body)) ApiResponseAdmin::badRequest("Body JSON requis");

        $allowedFields = ['title', 'duration', 'release_date', 'file_url', 'genre', 'album_id'];
        $set = [];
        $params = [];

        foreach ($body as $k => $v) {
            if (!in_array($k, $allowedFields, true)) continue;

            switch ($k) {
                case 'title':
                    if (!is_string($v) || trim($v) === '') ApiResponseAdmin::validationError("title invalide");
                    $set[] = "title = ?";
                    $params[] = trim($v);
                    break;

                case 'duration':
                    if ($v === null) {
                        $set[] = "duration = NULL";
                    } else {
                        if (!is_numeric($v) || (int)$v < 0) ApiResponseAdmin::validationError("duration invalide");
                        $set[] = "duration = ?";
                        $params[] = (int)$v;
                    }
                    break;

                case 'release_date':
                    if ($v === null || $v === '') {
                        $set[] = "release_date = NULL";
                    } else {
                        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                            ApiResponseAdmin::validationError("release_date invalide (YYYY-MM-DD)");
                        }
                        $set[] = "release_date = ?";
                        $params[] = $v;
                    }
                    break;

                case 'file_url':
                    if (!is_string($v) || trim($v) === '') ApiResponseAdmin::validationError("file_url invalide");
                    $set[] = "file_url = ?";
                    $params[] = trim($v);
                    break;

                case 'genre':
                    $set[] = "genre = ?";
                    $params[] = $v !== null ? (string)$v : null;
                    break;

                case 'album_id':
                    if ($v === null || $v === '') {
                        $set[] = "album_id = NULL";
                    } else {
                        if (!is_numeric($v) || (int)$v <= 0) ApiResponseAdmin::validationError("album_id invalide");
                        $set[] = "album_id = ?";
                        $params[] = (int)$v;
                    }
                    break;
            }
        }

        if (count($set) === 0) {
            ApiResponseAdmin::validationError("Aucun champ modifiable trouvé", ['allowed' => $allowedFields]);
        }

        $params[] = $trackId;
        request_db("UPDATE tracks SET " . implode(", ", $set) . " WHERE track_id = ?", $params, false);

        $this->audit('update_track', 'track', $trackId, ['updated_fields' => array_keys($body)]);

        $updated = request_db("SELECT * FROM tracks WHERE track_id = ?", [$trackId], false);
        ApiResponseAdmin::success($updated, "Track mise à jour");
    }

    public function deleteTrack(int $trackId)
    {
        $existing = request_db("SELECT track_id, title FROM tracks WHERE track_id = ?", [$trackId], false);
        if (!$existing) ApiResponseAdmin::notFound("Track non trouvée");

        request_db("DELETE FROM tracks WHERE track_id = ?", [$trackId], false);

        $this->audit('delete_track', 'track', $trackId, ['title' => $existing['title']]);

        ApiResponseAdmin::success(['deleted' => true, 'track_id' => $trackId], "Track supprimée");
    }

    // -------- ALBUMS --------
    public function listAlbums()
    {
        $limit  = $this->clampInt($_GET['limit'] ?? null, 10, 1, 50);
        $offset = $this->clampInt($_GET['offset'] ?? null, 0, 0, 1000000);

        $query = isset($_GET['query']) ? trim((string)$_GET['query']) : '';
        $artistId = isset($_GET['artist_id']) && is_numeric($_GET['artist_id']) ? (int)$_GET['artist_id'] : null;

        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(al.title LIKE ?)";
            $params[] = '%' . $query . '%';
        }
        if ($artistId) {
            $where[] = "al.artist_id = ?";
            $params[] = $artistId;
        }

        $whereSql = count($where) ? ("WHERE " . implode(" AND ", $where)) : "";

        $sql = "
            SELECT al.album_id, al.title, al.release_date, al.cover_url, al.artist_id, ma.name AS artist_name
            FROM albums al
            JOIN music_artists ma ON ma.artist_id = al.artist_id
            $whereSql
            ORDER BY al.album_id DESC
            LIMIT $limit OFFSET $offset
        ";

        $rows = request_db($sql, $params, false);

        ApiResponseAdmin::success([
            'items' => array_map(function ($r) {
                return [
                    'album_id' => (int)$r['album_id'],
                    'title' => $r['title'],
                    'release_date' => $r['release_date'],
                    'cover_url' => $r['cover_url'],
                    'artist' => [
                        'artist_id' => (int)$r['artist_id'],
                        'name' => $r['artist_name']
                    ]
                ];
            }, $rows),
            'meta' => [
                'limit' => $limit,
                'offset' => $offset,
                'query' => $query !== '' ? $query : null,
                'artist_id' => $artistId
            ]
        ]);
    }

    public function updateAlbum(int $albumId)
    {
        $existing = request_db("SELECT album_id FROM albums WHERE album_id = ?", [$albumId], false);
        if (!$existing) ApiResponseAdmin::notFound("Album non trouvé");

        $body = $this->getJsonBody();
        if (empty($body)) ApiResponseAdmin::badRequest("Body JSON requis");

        $allowedFields = ['title', 'release_date', 'cover_url', 'artist_id'];
        $set = [];
        $params = [];

        foreach ($body as $k => $v) {
            if (!in_array($k, $allowedFields, true)) continue;

            switch ($k) {
                case 'title':
                    if (!is_string($v) || trim($v) === '') ApiResponseAdmin::validationError("title invalide");
                    $set[] = "title = ?";
                    $params[] = trim($v);
                    break;

                case 'release_date':
                    if ($v === null || $v === '') {
                        $set[] = "release_date = NULL";
                    } else {
                        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                            ApiResponseAdmin::validationError("release_date invalide (YYYY-MM-DD)");
                        }
                        $set[] = "release_date = ?";
                        $params[] = $v;
                    }
                    break;

                case 'cover_url':
                    $set[] = "cover_url = ?";
                    $params[] = $v !== null ? (string)$v : null;
                    break;

                case 'artist_id':
                    if (!is_numeric($v) || (int)$v <= 0) ApiResponseAdmin::validationError("artist_id invalide");
                    $set[] = "artist_id = ?";
                    $params[] = (int)$v;
                    break;
            }
        }

        if (count($set) === 0) {
            ApiResponseAdmin::validationError("Aucun champ modifiable trouvé", ['allowed' => $allowedFields]);
        }

        $params[] = $albumId;
        request_db("UPDATE albums SET " . implode(", ", $set) . " WHERE album_id = ?", $params, false);

        $this->audit('update_album', 'album', $albumId, ['updated_fields' => array_keys($body)]);

        $updated = request_db("SELECT * FROM albums WHERE album_id = ?", [$albumId], false);
        ApiResponseAdmin::success($updated, "Album mis à jour");
    }

    public function deleteAlbum(int $albumId)
    {
        $existing = request_db("SELECT album_id, title FROM albums WHERE album_id = ?", [$albumId], false);
        if (!$existing) ApiResponseAdmin::notFound("Album non trouvé");

        request_db("DELETE FROM albums WHERE album_id = ?", [$albumId], false);

        $this->audit('delete_album', 'album', $albumId, ['title' => $existing['title']]);

        ApiResponseAdmin::success(['deleted' => true, 'album_id' => $albumId], "Album supprimé");
    }

    // -------- PLAYLISTS --------
    public function listPlaylists()
    {
        $limit  = $this->clampInt($_GET['limit'] ?? null, 10, 1, 50);
        $offset = $this->clampInt($_GET['offset'] ?? null, 0, 0, 1000000);

        $query = isset($_GET['query']) ? trim((string)$_GET['query']) : '';
        $userId = isset($_GET['user_id']) && is_numeric($_GET['user_id']) ? (int)$_GET['user_id'] : null;
        $isPublic = isset($_GET['is_public']) ? $_GET['is_public'] : null;

        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(p.title LIKE ?)";
            $params[] = '%' . $query . '%';
        }
        if ($userId) {
            $where[] = "p.user_id = ?";
            $params[] = $userId;
        }
        if ($isPublic !== null && $isPublic !== '') {
            // accepte 0/1, true/false
            $val = strtolower((string)$isPublic);
            if (in_array($val, ['1', 'true', 'yes'], true)) $val = 1;
            else if (in_array($val, ['0', 'false', 'no'], true)) $val = 0;
            else ApiResponseAdmin::validationError("is_public invalide (0/1)");
            $where[] = "p.is_public = ?";
            $params[] = $val;
        }

        $whereSql = count($where) ? ("WHERE " . implode(" AND ", $where)) : "";

        $sql = "
            SELECT p.playlist_id, p.user_id, p.title, p.is_public, p.date_created, u.username
            FROM playlists p
            JOIN users u ON u.user_id = p.user_id
            $whereSql
            ORDER BY p.playlist_id DESC
            LIMIT $limit OFFSET $offset
        ";

        $rows = request_db($sql, $params, false);

        ApiResponseAdmin::success([
            'items' => array_map(function ($r) {
                return [
                    'playlist_id' => (int)$r['playlist_id'],
                    'title' => $r['title'],
                    'is_public' => (bool)$r['is_public'],
                    'date_created' => $r['date_created'],
                    'owner' => [
                        'user_id' => (int)$r['user_id'],
                        'username' => $r['username']
                    ]
                ];
            }, $rows),
            'meta' => [
                'limit' => $limit,
                'offset' => $offset,
                'query' => $query !== '' ? $query : null,
                'user_id' => $userId,
                'is_public' => $isPublic !== '' ? $isPublic : null
            ]
        ]);
    }

    public function updatePlaylist(int $playlistId)
    {
        $existing = request_db("SELECT playlist_id FROM playlists WHERE playlist_id = ?", [$playlistId], false);
        if (!$existing) ApiResponseAdmin::notFound("Playlist non trouvée");

        $body = $this->getJsonBody();
        if (empty($body)) ApiResponseAdmin::badRequest("Body JSON requis");

        $allowedFields = ['title', 'is_public'];
        $set = [];
        $params = [];

        foreach ($body as $k => $v) {
            if (!in_array($k, $allowedFields, true)) continue;

            switch ($k) {
                case 'title':
                    if (!is_string($v) || trim($v) === '') ApiResponseAdmin::validationError("title invalide");
                    $set[] = "title = ?";
                    $params[] = trim($v);
                    break;

                case 'is_public':
                    $set[] = "is_public = ?";
                    $params[] = $v ? 1 : 0;
                    break;
            }
        }

        if (count($set) === 0) {
            ApiResponseAdmin::validationError("Aucun champ modifiable trouvé", ['allowed' => $allowedFields]);
        }

        $params[] = $playlistId;
        request_db("UPDATE playlists SET " . implode(", ", $set) . " WHERE playlist_id = ?", $params, false);

        $this->audit('update_playlist', 'playlist', $playlistId, ['updated_fields' => array_keys($body)]);

        $updated = request_db("SELECT * FROM playlists WHERE playlist_id = ?", [$playlistId], false);
        ApiResponseAdmin::success($updated, "Playlist mise à jour");
    }

    public function deletePlaylist(int $playlistId)
    {
        $existing = request_db("SELECT playlist_id, title FROM playlists WHERE playlist_id = ?", [$playlistId], false);
        if (!$existing) ApiResponseAdmin::notFound("Playlist non trouvée");

        request_db("DELETE FROM playlists WHERE playlist_id = ?", [$playlistId], false);

        $this->audit('delete_playlist', 'playlist', $playlistId, ['title' => $existing['title']]);

        ApiResponseAdmin::success(['deleted' => true, 'playlist_id' => $playlistId], "Playlist supprimée");
    }
}
