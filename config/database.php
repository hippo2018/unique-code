<?php
declare(strict_types=1);
$dbFile = __DIR__ . '/../data/data.db';

try {
    $pdo = new PDO(
        'sqlite:' . $dbFile
    );
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );
    $pdo->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );
} catch (PDOException $e) {
    throw new RuntimeException(
        'データベース接続エラー: '
        . $e->getMessage(),
        0,
        $e
    );
}
