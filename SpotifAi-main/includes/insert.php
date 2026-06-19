<?php
require_once __DIR__ . '/db.php';

function insert_db(string $table, array $data)
{
    if (empty($table) || !preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }
    if (empty($data)) {
        return false;
    }

    foreach (array_keys($data) as $col) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $col)) {
            return false;
        }
    }

    $pdo = get_db_connection();

    $cols = array_keys($data);
    $columns_sql = '`' . implode('`,`', $cols) . '`';
    $placeholders = implode(', ', array_fill(0, count($cols), '?'));
    $sql = "INSERT INTO `$table` ($columns_sql) VALUES ($placeholders)";

    $stmt = $pdo->prepare($sql);
    $ok = $stmt->execute(array_values($data));

    return $ok ? $pdo->lastInsertId() : false;
}
