<?php
declare(strict_types=1);

/**
 * 英数字のユニークID候補を生成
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
