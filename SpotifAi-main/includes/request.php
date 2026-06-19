<?php

/**
 * Fonction request_db
 *
 * Execute une requête SQL préparée et retourne les résultats.
 * Simple et compatible avec toute l'API.
 *
 * @param string $sql Requête SQL avec placeholders (?)
 * @param array $params Paramètres à binder
 * @param bool $single Si true, retourne une seule ligne, sinon toutes les lignes
 * @return array|null Résultat(s) ou null si rien trouvé
 */

require_once __DIR__ . '/db.php';

function request_db(string $sql, array $params = [], bool $single = true)
{
    $pdo = get_db_connection();

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        // Si c'est un INSERT/UPDATE/DELETE, on retourne le nombre de lignes affectées
        if (
            stripos($sql, 'INSERT') === 0 ||
            stripos($sql, 'UPDATE') === 0 ||
            stripos($sql, 'DELETE') === 0
        ) {
            return $stmt->rowCount();
        }

        // Pour les SELECT
        if ($single) {
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } else {
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        error_log("SQL Error: " . $e->getMessage());
        throw $e;
    }
}
