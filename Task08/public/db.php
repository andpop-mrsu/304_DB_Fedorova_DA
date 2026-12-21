<?php
declare(strict_types=1);

function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dataDirectory = dirname(__DIR__) . '/data';

    if (!is_dir($dataDirectory)) {
        mkdir($dataDirectory, 0777, true);
    }

    $dbPath = $dataDirectory . '/clinic.db';
    $initSqlPath = $dataDirectory . '/db_init.sql';

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $tableExists = (int) $pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'doctors'"
    )->fetchColumn();

    if ($tableExists === 0) {
        if (!file_exists($initSqlPath)) {
            throw new RuntimeException('Файл db_init.sql не найден.');
        }

        $initSql = file_get_contents($initSqlPath);

        if ($initSql === false) {
            throw new RuntimeException('Не удалось прочитать db_init.sql.');
        }

        $pdo->exec($initSql);
    }

    return $pdo;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}