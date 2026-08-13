<?php
declare(strict_types=1);

// http://localhost/unique-code/setup.php

require_once __DIR__ . '/config/database.php';

$sql = <<<SQL
CREATE TABLE IF NOT EXISTS users
(
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    created_at TEXT NOT NULL
)
SQL;

$pdo->exec($sql);

echo 'テーブルを作成しました。';
