<?php

namespace App\Support;

use App\Models\Lapangan;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PaymentConfig
{
    public const METODE = [
        'transfer_bank' => 'Transfer Bank',
        'qris' => 'QRIS',
        'ewallet' => 'E-Wallet',
        'tunai' => 'Tunai di Kasir',
    ];

    public const BANK_KANAL = [
        'bca' => 'BCA',
        'bri' => 'BRI',
        'bni' => 'BNI',
        'mandiri' => 'Mandiri',
    ];

    public const EWALLET_KANAL = [
        'dana' => 'DANA',
        'ovo' => 'OVO',
        'gopay' => 'GoPay',
    ];

    /**
     * Prefix key pengaturan untuk setiap lapangan.
     * Lapangan pertama (Lapangan Utama) memakai key global agar pengaturan lama tetap aktif otomatis;
     * Lapangan 2 dan seterusnya memakai prefix "lap_{id}_" agar memiliki rekening/QRIS/e-wallet terpisah.
     */
    public static function keyPrefix(?int $lapanganId = null): string
    {
        if ($lapanganId === null || $lapanganId <= 0) {
            return '';
        }

        if (Schema::hasTable('lapangan')) {
            $firstId = Lapangan::orderBy('id')->value('id');
            if ($firstId !== null && (int) $firstId === $lapanganId) {
                return '';
            }
        }

        return "lap_{$lapanganId}_";
    }

    /**
     * Ambil nilai pengaturan mentah (unprefixed) untuk mengisi form admin per-lapangan.
     */
    public static function settingsFor(?int $lapanganId = null): Collection
    {
        $all = Setting::pluck('value', 'key');
        $prefix = self::keyPrefix($lapanganId);

        if ($prefix === '') {
            return $all;
        }

        $scoped = collect();
        foreach (self::paymentKeys() as $baseKey) {
            $fullKey = $prefix.$baseKey;
            if ($all->has($fullKey)) {
                $scoped->put($baseKey, $all->get($fullKey));
            }
        }

        return $scoped;
    }

    /**
     * Daftar seluruh key pengaturan pembayaran.
     *
     * @return array<int, string>
     */
    private static function paymentKeys(): array
    {
        $keys = ['qris_nama_merchant', 'qris_gambar', 'tunai_aktif', 'tunai_catatan'];

        foreach (array_keys(self::BANK_KANAL) as $kode) {
            $keys[] = "bank_{$kode}_rekening";
            $keys[] = "bank_{$kode}_atas_nama";
        }

        foreach (array_keys(self::EWALLET_KANAL) as $kode) {
            $keys[] = "ewallet_{$kode}_nomor";
            $keys[] = "ewallet_{$kode}_atas_nama";
        }

        return $keys;
    }

    /**
     * Ambil seluruh konfigurasi metode pembayaran dari tabel settings (per-lapangan jika $lapanganId diberikan).
     */
    public static function channels(?int $lapanganId = null): array
    {
        $settings = self::settingsFor($lapanganId);

        $banks = [];
        foreach (self::BANK_KANAL as $kode => $nama) {
            $rekening = trim((string) $settings->get("bank_{$kode}_rekening", ''));
            $atasNama = trim((string) $settings->get("bank_{$kode}_atas_nama", ''));

            $banks[$kode] = [
                'kode' => $kode,
                'nama' => $nama,
                'rekening' => $rekening,
                'atas_nama' => $atasNama,
                'tersedia' => $rekening !== '' && $atasNama !== '',
            ];
        }

        $ewallets = [];
        foreach (self::EWALLET_KANAL as $kode => $nama) {
            $nomor = trim((string) $settings->get("ewallet_{$kode}_nomor", ''));
            $atasNama = trim((string) $settings->get("ewallet_{$kode}_atas_nama", ''));

            $ewallets[$kode] = [
                'kode' => $kode,
                'nama' => $nama,
                'nomor' => $nomor,
                'atas_nama' => $atasNama,
                'tersedia' => $nomor !== '' && $atasNama !== '',
            ];
        }

        $qrisPath = trim((string) $settings->get('qris_gambar', ''));
        $qrisExists = $qrisPath !== '' && Storage::disk('public')->exists($qrisPath);

        return [
            'transfer_bank' => $banks,
            'qris' => [
                'merchant' => trim((string) $settings->get('qris_nama_merchant', '')),
                'gambar_url' => $qrisExists ? '/storage/'.ltrim($qrisPath, '/') : null,
                'tersedia' => $qrisExists,
            ],
            'ewallet' => $ewallets,
            'tunai' => [
                'aktif' => $settings->get('tunai_aktif', '1') === '1',
                'catatan' => trim((string) $settings->get('tunai_catatan', '')),
            ],
        ];
    }

    /**
     * Pastikan metode + kanal valid dan sudah dikonfigurasi oleh admin untuk lapangan terkait.
     */
    public static function isChannelAvailable(string $metode, ?string $kanal, ?int $lapanganId = null): bool
    {
        $channels = self::channels($lapanganId);

        return match ($metode) {
            'transfer_bank' => $kanal !== null && ($channels['transfer_bank'][$kanal]['tersedia'] ?? false),
            'ewallet' => $kanal !== null && ($channels['ewallet'][$kanal]['tersedia'] ?? false),
            'qris' => $channels['qris']['tersedia'],
            'tunai' => $channels['tunai']['aktif'],
            default => false,
        };
    }

    public static function formatLabel(string $metode, ?string $kanal): string
    {
        return match ($metode) {
            'transfer_bank' => 'Transfer Bank'.($kanal && isset(self::BANK_KANAL[$kanal]) ? ' - '.self::BANK_KANAL[$kanal] : ''),
            'ewallet' => 'E-Wallet'.($kanal && isset(self::EWALLET_KANAL[$kanal]) ? ' - '.self::EWALLET_KANAL[$kanal] : ''),
            'qris' => 'QRIS',
            'tunai' => 'Tunai di Kasir',
            default => ucfirst(str_replace('_', ' ', $metode)),
        };
    }

    public static function validationRules(): array
    {
        $rules = [
            'qris_nama_merchant' => 'nullable|string|max:100',
            'qris_gambar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'hapus_qris' => 'nullable|boolean',
            'tunai_aktif' => 'nullable|boolean',
            'tunai_catatan' => 'nullable|string|max:500',
        ];

        foreach (array_keys(self::BANK_KANAL) as $kode) {
            $rules["bank_{$kode}_rekening"] = 'nullable|string|max:50';
            $rules["bank_{$kode}_atas_nama"] = 'nullable|string|max:100';
        }

        foreach (array_keys(self::EWALLET_KANAL) as $kode) {
            $rules["ewallet_{$kode}_nomor"] = 'nullable|string|max:30';
            $rules["ewallet_{$kode}_atas_nama"] = 'nullable|string|max:100';
        }

        return $rules;
    }

    public static function saveFromRequest(Request $request, array $validated, ?int $lapanganId = null): void
    {
        $prefix = self::keyPrefix($lapanganId);
        $qrisKey = $prefix.'qris_gambar';
        $qrisLama = Setting::get($qrisKey);

        if ($request->hasFile('qris_gambar') || $request->boolean('hapus_qris')) {
            if ($qrisLama) {
                Storage::disk('public')->delete($qrisLama);
            }
            Setting::set($qrisKey, $request->hasFile('qris_gambar')
                ? $request->file('qris_gambar')->store('qris', 'public')
                : null);
        }

        Setting::set($prefix.'tunai_aktif', $request->boolean('tunai_aktif') ? '1' : '0');

        $kecuali = ['qris_gambar', 'hapus_qris', 'tunai_aktif', 'lapangan_id'];

        foreach (array_diff_key($validated, array_flip($kecuali)) as $key => $value) {
            Setting::set($prefix.$key, is_string($value) ? trim($value) : $value);
        }
    }
}
