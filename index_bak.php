<?php
declare(strict_types=1);

# PHP + SQLite 英数字ユニークID生成 完成版
// http://localhost/unique-code/

// ==================================================
// 設定
// ==================================================

$dbFile = __DIR__ . '/data.db';

// ==================================================
// SQLite接続
// ==================================================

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
    exit(
        'データベース接続エラー: '
        . $e->getMessage()
    );
}

// ==================================================
// テーブル作成
// ==================================================
$sql = <<<SQL
CREATE TABLE IF NOT EXISTS users (
    id TEXT PRIMARY KEY,
    name TEXT NOT NULL,
    created_at TEXT NOT NULL
);
SQL;

$pdo->exec($sql);

// ==================================================
// 英数字ID生成
// ==================================================
function generateId(int $length = 12): string
{
    // 使用する文字
    $chars =
        '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($chars) - 1;
    $id = '';
    for ($i = 0; $i < $length; $i++) {
        // 暗号学的に安全な乱数
        $index = random_int(0, $max);
        $id .= $chars[$index];
    }
    return $id;
}

// ==================================================
// ユーザー登録
// ==================================================
function insertUser(
    PDO $pdo,
    string $name
): string {
    // 最大試行回数
    $maxRetry = 100;
    $sql = <<<SQL
INSERT INTO users
(
    id,
    name,
    created_at
)
VALUES
(
    :id,
    :name,
    :created_at
)
SQL;

    $stmt = $pdo->prepare($sql);

    // ----------------------------------------------
    // ID生成 → INSERT
    // ----------------------------------------------
    for ($i = 0; $i < $maxRetry; $i++) {
        $id = generateId(12);
        try {
            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':created_at' => date('Y-m-d H:i:s')
            ]);
            // INSERT成功
            return $id;
        } catch (PDOException $e) {
            // PRIMARY KEY / UNIQUEの重複
            if ($e->getCode() === '23000') {
                // IDを再生成して再試行
                continue;
            }
            // その他のエラー
            throw $e;
        }
    }

    // 100回失敗した
    throw new RuntimeException(
        'ユニークIDの生成に失敗しました。'
    );
}

// ==================================================
// ユーザー登録
// ==================================================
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
