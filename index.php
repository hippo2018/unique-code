<?php
declare(strict_types=1);
// http://localhost/unique-code/

// ================================================
// 必要なファイルを読み込む
// ================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/id.php';
require_once __DIR__ . '/models/User.php';

// ================================================
// ユーザー登録
// ================================================
try {
    $id = insertUser(
        $pdo,
        '田中太郎'
    );
    echo '登録成功<br>';
    echo 'ID: ';
    echo htmlspecialchars(
        $id,
        ENT_QUOTES,
        'UTF-8'
    );
    echo '<br>';
} catch (Throwable $e) {
    echo '登録エラー: ';
    echo htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==================================================
// 登録データを表示
// ==================================================
echo '<hr>';
echo '<h3>登録データ</h3>';
$stmt = $pdo->query(
    'SELECT id, name, created_at
     FROM users
     ORDER BY created_at DESC'
);
$users = $stmt->fetchAll();

foreach ($users as $user) {
    echo htmlspecialchars(
        $user['id'],
        ENT_QUOTES,
        'UTF-8'
    );
    echo ' / ';
    echo htmlspecialchars(
        $user['name'],
        ENT_QUOTES,
        'UTF-8'
    );
    echo ' / ';
    echo htmlspecialchars(
        $user['created_at'],
        ENT_QUOTES,
        'UTF-8'
    );
    echo '<br>';
}
