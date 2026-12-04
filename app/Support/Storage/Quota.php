<?php

namespace App\Support\Storage;

use App\Models\User;

/** How much room readers have for their own PDFs and EPUBs (free vs Pro). */
class Quota
{
    public const FREE_MB = 500;

    public const PRO_MB = 10240;

    public static function limitBytes(User $user): int
    {
        return ($user->isPro() ? self::PRO_MB : self::FREE_MB) * 1024 * 1024;
    }

    public static function usedBytes(User $user): int
    {
        return (int) $user->bookPdfs()->sum('size_bytes');
    }

    public static function label(bool $pro): string
    {
        $mb = $pro ? self::PRO_MB : self::FREE_MB;

        return $mb >= 1024 ? round($mb / 1024) . ' GB' : $mb . ' MB';
    }

    public static function human(int $bytes): string
    {
        return $bytes >= 1024 ** 3 ? round($bytes / 1024 ** 3, 1) . ' GB' : max(1, (int) round($bytes / 1024 ** 2)) . ' MB';
    }
}
