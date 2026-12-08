<?php

namespace App\Support;

class Fmt
{
    /** Contoh: 100000 -> "Rp100.000" */
    public static function rupiah(int|float $nominal): string
    {
        return 'Rp'.number_format($nominal, 0, ',', '.');
    }

    /** Contoh: 18 -> "18:00" */
    public static function jam(int $jam): string
    {
        return sprintf('%02d:00', $jam);
    }

    /** Samakan format nomor HP Indonesia (628xxx -> 08xxx, hapus spasi/tanda baca). */
    public static function normalizePhone(string $value): string
    {
        $clean = preg_replace('/[^0-9]/', '', $value) ?? '';
        if (str_starts_with($clean, '62')) {
            $clean = '0'.substr($clean, 2);
        }

        return $clean;
    }

    /** Buat tautan WhatsApp (https://wa.me/62...) dari nomor telepon Indonesia. */
    public static function whatsappUrl(?string $phone, string $pesan = ''): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $url = 'https://wa.me/'.$digits;
        if (trim($pesan) !== '') {
            $url .= '?text='.rawurlencode(trim($pesan));
        }

        return $url;
    }

    /** URL publik untuk file media di storage (tidak bergantung symlink /storage di hosting). */
    public static function mediaUrl(?string $path): ?string
    {
        $relative = ltrim(trim((string) $path), '/');
        if ($relative === '' || ! str_contains($relative, '/')) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$relative);
        $version = is_file($fullPath) ? '?v='.filemtime($fullPath) : '';

        return '/media/'.$relative.$version;
    }
}
