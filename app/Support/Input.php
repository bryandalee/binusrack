<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Merapikan input pengguna sebelum divalidasi, supaya pembeli tidak ditolak
 * hanya karena cara mengetik (huruf besar di email, spasi/strip di nomor HP).
 */
class Input
{
    /** "Budi@Gmail.com " jadi "budi@gmail.com". */
    public static function email(mixed $value): mixed
    {
        return is_string($value) ? Str::lower(trim($value)) : $value;
    }

    /** "0812-3456 7890" atau "(0812) 3456.7890" jadi "081234567890". */
    public static function phone(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/[\s\-\.\(\)]/', '', $value) : $value;
    }

    /**
     * Batas ukuran upload yang benar-benar bisa diterima server (KB): yang terkecil dari
     * batas aplikasi, upload_max_filesize, dan post_max_size di php.ini.
     * XAMPP bawaan hanya 2 MB, jadi tanpa ini foto HP 3 MB gagal tanpa pesan yang jelas.
     */
    public static function uploadLimitKb(int $appLimitKb = 4096): int
    {
        $limits = array_filter([
            $appLimitKb,
            self::iniBytes(ini_get('upload_max_filesize')) / 1024,
            self::iniBytes(ini_get('post_max_size')) / 1024,
        ], fn ($kb) => $kb > 0);

        return (int) floor(min($limits));
    }

    /** Batas upload dalam teks, mis. "2 MB". */
    public static function uploadLimitLabel(int $appLimitKb = 4096): string
    {
        $mb = self::uploadLimitKb($appLimitKb) / 1024;

        return (fmod($mb, 1.0) === 0.0 ? (int) $mb : number_format($mb, 1, ',', '')).' MB';
    }

    private static function iniBytes(string|false $value): float
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $number = (float) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
