# PHP + SQLite ユニークID生成

PHPとSQLiteを使って、英数字12文字のIDを生成し、データベースの主キーとして登録するサンプルです。

## 特徴

-   PHPの `random_int()` を利用してIDを生成
-   数字 `0-9` と大文字 `A-Z` の36文字を使用
-   IDは12文字
-   SQLiteの `PRIMARY KEY` によって重複登録を防止
-   万一IDが重複した場合は、新しいIDを生成して再試行
-   最大100回まで再試行
-   SQLite接続、ID生成、ユーザー登録をファイルごとに分離

## ディレクトリ構成

``` text
project/
│
├─ index.php
│
├─ setup.php
│
├─ config/
│   └─ database.php
│
├─ functions/
│   └─ id.php
│
├─ models/
│   └─ User.php
│
└─ data/
    └─ data.db
```

### 各ファイルの役割

  ファイル                役割
  ----------------------- ----------------------------
  `index.php`             ユーザー登録の実行・登録データを表示
  `setup.php`             SQLiteのテーブルを初期作成
  `config/database.php`   SQLiteへの接続
  `functions/id.php`      英数字IDの生成
  `models/User.php`       usersテーブルへの登録
  `data/data.db`          SQLiteデータベース

## 1. SQLiteのテーブルを作成

`setup.php` を一度実行すると、`users` テーブルが作成されます。

``` php
<?php
declare(strict_types=1);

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
```

ブラウザで一度、
``` text
http://localhost/project/setup.php
```
を実行します。

## 2. SQLiteへの接続
`config/database.php`
``` php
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
```

## 3. ID生成
`functions/id.php`
``` php
<?php
declare(strict_types=1);
/**
 * 英数字のIDを生成する
 *
 * 例：
 * 8F2K91XAB7Q3
 */
function generateId(int $length = 12): string
{
    $chars =
        '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $max = strlen($chars) - 1;
    $id = '';
    for ($i = 0; $i < $length; $i++) {
        $id .= $chars[
            random_int(0, $max)
        ];
    }
    return $id;
}
```

使用する文字は36種類です。

``` text
0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ
```

12文字の場合、組み合わせは

``` text
36^12
```

となり、約4.74 × 10\^18通りあります。

## 4. ユーザー登録
`models/User.php`
``` php
<?php
declare(strict_types=1);
/**
 * ユーザーを登録する
 */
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
    for ($i = 0; $i < $maxRetry; $i++) {
        // IDを生成
        $id = generateId(12);
        try {
            $stmt->execute([
                ':id' => $id,
                ':name' => $name,
                ':created_at' => date('Y-m-d H:i:s')
            ]);
            // 登録成功
            return $id;
        } catch (PDOException $e) {
            // ID重複
            if ($e->getCode() === '23000') {
                // 新しいIDを作って再試行
                continue;
            }
            // その他のエラー
            throw $e;
        }
    }
    throw new RuntimeException(
        'ユニークIDの生成に失敗しました。'
    );
}
```

## 5. メイン処理

`index.php`

``` php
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
```

## 6. IDが重複しない仕組み
重要なのは、ID生成だけで「絶対に重複しない」と考えないことです。
次の2段階で重複を防ぎます。
``` text
random_int()
     ↓
英数字12文字を生成
     ↓
SQLiteへINSERT
     ↓
PRIMARY KEYで確認
     ↓
 ┌───────────────┐
 │               │
重複なし        重複あり
 │               │
 ↓               ↓
登録成功       IDを再生成
                 ↓
               再INSERT
```

### SQLite側
``` sql
id TEXT PRIMARY KEY
```
としているため、同じIDを登録しようとするとSQLiteが拒否します。

### PHP側
重複エラーを検出した場合、
``` php
if ($e->getCode() === '23000') {
    continue;
}
```
によって、新しいIDを生成して再試行します。
このため、**最終的にデータベースへ登録されるIDは重複しません**。

## 7. 実行例
`index.php` を実行すると、
``` text
登録成功
ID: 8F2K91XAB7Q3
```
例えばもう一度実行すると、
``` text
登録成功
ID: M7D4P2QCY8K1
```
のように異なるIDが生成されます。

## 8. 注意点
### `Math.random()`ではなく`random_int()`を使用
ID生成には、
``` php
random_int(0, $max)
```
を使用しています。
`Math.random()`はJavaScript用の単純な乱数であり、PHPでは今回の用途に適していません。
### PRIMARY KEYは必ず設定する
ID生成だけに頼らず、SQLite側でも、
``` sql
id TEXT PRIMARY KEY
```
としておくことが重要です。
### 最大試行回数
現在は、
``` php
$maxRetry = 100;
```
です。
12文字のBase36
IDでは通常、衝突する可能性は非常に低いため、100回に達することは通常ありません。

## 9. 今後の拡張
この構成を基礎として、次のような機能を追加できます。
-   IDの長さを変更
-   小文字を追加
-   `0` と `O` など紛らわしい文字を除外
-   チェックディジットを追加
-   作成日時をIDに組み込む
-   SHA-256を利用したID生成
-   APIからユーザー登録
-   CRUD処理
-   トランザクション処理
-   ID生成処理のクラス化

## 10. 設計の考え方
今回の構成では、それぞれの処理に責任を持たせています。
``` text
database.php
    ↓
データベース接続

id.php
    ↓
ID生成

User.php
    ↓
ユーザー登録

index.php
    ↓
処理の実行
```

処理を分離することで、後から機能を追加・変更するときに、影響範囲を小さくできます。
