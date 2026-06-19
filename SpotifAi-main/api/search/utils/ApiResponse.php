<?php

/**
 * Classe ApiResponse
 *
 * Cette classe centralise la génération des réponses JSON de l'API.
 * Elle fournit :
 *  - une méthode générique `json()` pour envoyer une réponse JSON standardisée,
 *  - une méthode `error()` pour formater et renvoyer les erreurs API,
 *  - une méthode `success()` pour renvoyer des données paginées avec métadonnées.
 *
 * L'objectif est d'assurer une structure cohérente et uniforme pour toutes
 * les réponses de l'API, tout en gérant les en-têtes HTTP et les codes de statut.
 */

class ApiResponseSearch
{
    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public static function error(string $message, int $status = 500, array $extra = []): void
    {
        $payload = [
            'error' => [
                'message' => $message,
                'status' => $status
            ]
        ];

        if (!empty($extra)) {
            $payload['error']['details'] = $extra;
        }

        self::json($payload, $status);
    }

    public static function success(string $resource, string $query, array $data, int $total, int $limit, int $offset, string $baseUrl = ''): void
    {
        $count = count($data);
        $hasMore = ($offset + $count) < $total;

        $response = [
            'resource' => $resource,
            'query' => $query,
            'pagination' => [
                'total' => $total,
                'count' => $count,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => $hasMore
            ],
            'data' => $data
        ];

        if ($hasMore && $baseUrl) {
            $nextOffset = $offset + $limit;
            $response['pagination']['next'] = $baseUrl . '?q=' . urlencode($query) . '&offset=' . $nextOffset . '&limit=' . $limit;
        }

        self::json($response, 200);
    }
}
