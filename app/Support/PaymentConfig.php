<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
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
     * Ambil seluruh konfigurasi metode pembayaran dari tabel settings (tanpa data palsu).
     */
    public static function channels(): array
    {
        $settings = Setting::pluck('value', 'key');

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
                'gambar_url' => $qrisExists ? asset('storage/'.ltrim($qrisPath, '/')) : null,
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
     * Pastikan metode + kanal valid dan sudah dikonfigurasi oleh admin.
     */
    public static function isChannelAvailable(string $metode, ?string $kanal): bool
    {
        $channels = self::channels();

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
            'qris_gambar' => 'nullable|image|max:4096',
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

    public static function saveFromRequest(Request $request, array $validated): void
    {
        $qrisLama = Setting::get('qris_gambar');

        if ($request->hasFile('qris_gambar') || $request->boolean('hapus_qris')) {
            if ($qrisLama) {
                Storage::disk('public')->delete($qrisLama);
            }
            Setting::set('qris_gambar', $request->hasFile('qris_gambar')
                ? $request->file('qris_gambar')->store('qris', 'public')
                : null);
        }

        Setting::set('tunai_aktif', $request->boolean('tunai_aktif') ? '1' : '0');

        $kecuali = ['qris_gambar', 'hapus_qris', 'tunai_aktif'];

        foreach (array_diff_key($validated, array_flip($kecuali)) as $key => $value) {
            Setting::set($key, is_string($value) ? trim($value) : $value);
        }
    }
}
