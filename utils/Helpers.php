<?php

declare(strict_types=1);

namespace app\utils;

use Yii;

class Helpers
{
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Превращает публичный путь файла в абсолютный путь внутри `@webroot`.
     * Возвращает null, если путь не относится к разрешённому каталогу.
     */
    public static function resolvePublicFilePath(?string $publicPath, string $allowedPrefix = '/uploads/posts/'): ?string
    {
        if (!is_string($publicPath) || $publicPath === '') {
            return null;
        }

        $normalized = '/' . ltrim(str_replace('\\', '/', $publicPath), '/');
        if (strpos($normalized, $allowedPrefix) !== 0) {
            return null;
        }

        $fileName = basename($normalized);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
            return null;
        }

        return Yii::getAlias('@webroot') . rtrim($allowedPrefix, '/') . '/' . $fileName;
    }
}
