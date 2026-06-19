<?php

/**
 * Classe AdminUsersController
 *
 * Gère les utilisateurs depuis l'interface d'administration.
 * Permet de :
 *  - lister et rechercher les comptes
 *  - consulter les détails d'un utilisateur
 *  - modifier les infos (rôle, email vérifié, username, etc.)
 *
 * Les changements critiques (promotion admin, etc.) sont loggés.
 */

require_once __DIR__ . '/../utils/ApiResponse.php';
require_once __DIR__ . '/../../includes/request.php';

class AdminUsersController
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
        }
    }

    public function listUsers()
    {
        $limit  = $this->clampInt($_GET['limit'] ?? null, 10, 1, 50);
        $offset = $this->clampInt($_GET['offset'] ?? null, 0, 0, 1000000);

        $query = isset($_GET['query']) ? trim((string)$_GET['query']) : '';
        $role  = isset($_GET['role']) ? trim((string)$_GET['role']) : '';

        $where = [];
        $params = [];

        if ($query !== '') {
            $where[] = "(u.username LIKE ? OR u.email LIKE ?)";
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }

        if ($role !== '') {
            $allowed = ['user', 'artist', 'creator', 'admin'];
            if (!in_array($role, $allowed, true)) {
                ApiResponseAdmin::validationError("Role invalide", ['allowed' => $allowed]);
            }
            $where[] = "u.role = ?";
            $params[] = $role;
        }

        $whereSql = count($where) ? ("WHERE " . implode(" AND ", $where)) : "";

        $sql = "
            SELECT u.user_id, u.email, u.username, u.age, u.prenom, u.nom,
                   u.date_created, u.role, u.email_verified, u.photo
            FROM users u
            $whereSql
            ORDER BY u.user_id DESC
            LIMIT $limit OFFSET $offset
        ";

        $rows = request_db($sql, $params, false);

        ApiResponseAdmin::success([
            'items' => array_map(function ($r) {
                return [
                    'user_id' => (int)$r['user_id'],
                    'email' => $r['email'],
                    'username' => $r['username'],
                    'age' => $r['age'] !== null ? (int)$r['age'] : null,
                    'prenom' => $r['prenom'],
                    'nom' => $r['nom'],
                    'date_created' => $r['date_created'],
                    'role' => $r['role'],
                    'email_verified' => (bool)$r['email_verified'],
                    'photo' => $r['photo'],
                ];
            }, $rows),
            'meta' => [
                'limit' => $limit,
                'offset' => $offset,
                'query' => $query !== '' ? $query : null,
                'role' => $role !== '' ? $role : null,
            ]
        ]);
    }

    public function getUser(int $userId)
    {
        $u = request_db("
            SELECT user_id, email, username, age, prenom, nom, date_created, role, email_verified, photo
            FROM users
            WHERE user_id = ?
        ", [$userId], false);

        if (!$u) ApiResponseAdmin::notFound("Utilisateur non trouvé");

        ApiResponseAdmin::success([
            'user_id' => (int)$u['user_id'],
            'email' => $u['email'],
            'username' => $u['username'],
            'age' => $u['age'] !== null ? (int)$u['age'] : null,
            'prenom' => $u['prenom'],
            'nom' => $u['nom'],
            'date_created' => $u['date_created'],
            'role' => $u['role'],
            'email_verified' => (bool)$u['email_verified'],
            'photo' => $u['photo'],
        ]);
    }

    public function updateUser(int $userId)
    {
        $existing = request_db("SELECT user_id, role FROM users WHERE user_id = ?", [$userId], false);
        if (!$existing) ApiResponseAdmin::notFound("Utilisateur non trouvé");

        $body = $this->getJsonBody();
        if (empty($body)) ApiResponseAdmin::badRequest("Body JSON requis");

        $allowedFields = ['role', 'email_verified', 'username', 'age', 'prenom', 'nom', 'photo'];
        $set = [];
        $params = [];

        foreach ($body as $k => $v) {
            if (!in_array($k, $allowedFields, true)) continue;

            switch ($k) {
                case 'role':
                    $allowedRoles = ['user', 'artist', 'creator', 'admin'];
                    if (!is_string($v) || !in_array($v, $allowedRoles, true)) {
                        ApiResponseAdmin::validationError("role invalide", ['allowed' => $allowedRoles]);
                    }
                    $set[] = "role = ?";
                    $params[] = $v;
                    break;

                case 'email_verified':
                    $set[] = "email_verified = ?";
                    $params[] = $v ? 1 : 0;
                    break;

                case 'username':
                    if (!is_string($v) || trim($v) === '') ApiResponseAdmin::validationError("username invalide");
                    $set[] = "username = ?";
                    $params[] = trim($v);
                    break;

                case 'age':
                    if ($v === null) {
                        $set[] = "age = NULL";
                    } else {
                        if (!is_numeric($v) || (int)$v <= 0) ApiResponseAdmin::validationError("age invalide");
                        $set[] = "age = ?";
                        $params[] = (int)$v;
                    }
                    break;

                case 'prenom':
                    $set[] = "prenom = ?";
                    $params[] = $v !== null ? (string)$v : null;
                    break;

                case 'nom':
                    $set[] = "nom = ?";
                    $params[] = $v !== null ? (string)$v : null;
                    break;

                case 'photo':
                    $set[] = "photo = ?";
                    $params[] = $v !== null ? (string)$v : null;
                    break;
            }
        }

        if (count($set) === 0) {
            ApiResponseAdmin::validationError("Aucun champ modifiable trouvé", ['allowed' => $allowedFields]);
        }

        $params[] = $userId;

        try {
            request_db("UPDATE users SET " . implode(", ", $set) . " WHERE user_id = ?", $params, false);
        } catch (Throwable $e) {
            // Cas typique: username unique / email unique
            ApiResponseAdmin::error("Impossible de mettre à jour l'utilisateur", 409, ['details' => $e->getMessage()]);
        }

        $this->audit('update_user', 'user', $userId, ['updated_fields' => array_keys($body)]);

        $updated = request_db("
            SELECT user_id, email, username, age, prenom, nom, date_created, role, email_verified, photo
            FROM users WHERE user_id = ?
        ", [$userId], false);

        ApiResponseAdmin::success([
            'user_id' => (int)$updated['user_id'],
            'email' => $updated['email'],
            'username' => $updated['username'],
            'age' => $updated['age'] !== null ? (int)$updated['age'] : null,
            'prenom' => $updated['prenom'],
            'nom' => $updated['nom'],
            'date_created' => $updated['date_created'],
            'role' => $updated['role'],
            'email_verified' => (bool)$updated['email_verified'],
            'photo' => $updated['photo'],
        ], "Utilisateur mis à jour");
    }
}
