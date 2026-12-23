<?php

declare(strict_types=1);

$dbPath = dirname(__DIR__) . '/data/sto.db';
$dbDir = dirname($dbPath);

if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
}

$isNew = !file_exists($dbPath);

$pdo = new PDO('sqlite:' . $dbPath);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
$pdo->exec('PRAGMA foreign_keys = ON');

if ($isNew) {
    $initSqlPath = dirname(__DIR__) . '/data/db_init.sql';
    if (file_exists($initSqlPath)) {
        $sql = file_get_contents($initSqlPath);
        $pdo->exec($sql);
    }
}
