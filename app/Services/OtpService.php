<?php

namespace App\Services;

use App\Models\SecurityOtp;
use App\Models\User;
use App\Notifications\SecurityOtpNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OtpService
{
    public const EXPIRY_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    /**
     * Buat OTP 6 digit acak secara kriptografis, simpan hanya hash SHA-256 di database,
     * dan kirimkan ke email pengguna (jangan pernah mencatat kode OTP ke log audit).
     */
    public static function issue(User $user, Request $request, string $purpose = 'login_2fa'): string
    {
        // Batalkan OTP lama yang belum dipakai untuk user & tujuan yang sama.
        SecurityOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->delete();

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        SecurityOtp::create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $plainCode),
            'purpose' => $purpose,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
            'attempts' => 0,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        if (! empty($user->email)) {
            try {
                $user->notify(new SecurityOtpNotification($plainCode, self::EXPIRY_MINUTES));
            } catch (\Throwable $e) {
                // Jangan crash jika SMTP belum dikonfigurasi; catat error transport tanpa membocorkan OTP.
                Log::warning('Pengiriman email OTP gagal: '.$e->getMessage(), ['user_id' => $user->id]);
            }
        }

        return $plainCode;
    }

    /**
     * Verifikasi kode OTP: cek masa berlaku, batas percobaan, dan cocokkan hash secara constant-time.
     *
     * @return array{ok: bool, message: string}
     */
    public static function verify(User $user, string $inputCode, string $purpose = 'login_2fa'): array
    {
        $otp = SecurityOtp::where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp) {
            return ['ok' => false, 'message' => 'Kode OTP tidak ditemukan. Silakan kirim ulang kode baru.'];
        }

        if ($otp->isExpired()) {
            return ['ok' => false, 'message' => 'Kode OTP sudah kedaluwarsa (batas '.self::EXPIRY_MINUTES.' menit). Silakan minta kode baru.'];
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            return ['ok' => false, 'message' => 'Terlalu banyak percobaan OTP salah. Silakan minta kode baru.'];
        }

        $clean = preg_replace('/[^0-9]/', '', $inputCode) ?? '';
        $expected = $otp->code_hash;
        $actual = hash('sha256', $clean);

        if (! hash_equals($expected, $actual)) {
            $otp->increment('attempts');

            return ['ok' => false, 'message' => 'Kode OTP tidak cocok.'];
        }

        $otp->update(['used_at' => now()]);

        return ['ok' => true, 'message' => 'Verifikasi OTP berhasil.'];
    }
}
