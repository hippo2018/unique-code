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
