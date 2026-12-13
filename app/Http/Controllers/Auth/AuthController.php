<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\User;
use App\Services\OtpService;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'user.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'identitas' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $trimmed = trim((string) $value);
                    $isEmail = filter_var($trimmed, FILTER_VALIDATE_EMAIL) !== false;
                    $digits = $this->normalizePhone($trimmed);
                    $isPhone = $digits !== '' && strlen($digits) >= 8 && strlen($digits) <= 15;
                    $isUsername = preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $trimmed) === 1;

                    if (! $isEmail && ! $isPhone && ! $isUsername) {
                        $fail('Masukkan format email, username, atau nomor WhatsApp yang valid.');
                    }
                },
            ],
            'password' => 'required|string',
        ], [
            'identitas.required' => 'Email atau nomor WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identitas = trim($data['identitas']);
        $key = 'login:'.sha1(strtolower($identitas).'|'.$request->ip());
        $maxAttempts = max(3, (int) SecurityAuditService::setting('sec_max_login_attempts'));
        $lockoutMinutes = max(1, (int) SecurityAuditService::setting('sec_lockout_minutes'));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);
            $menit = (int) ceil($seconds / 60);
            SecurityAuditService::logLogin($identitas, 'gagal', null, $request, 'Melebihi batas percobaan login (rate limited)');

            return back()
                ->withErrors(['identitas' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$menit} menit ({$seconds} detik)."])
                ->onlyInput('identitas');
        }

        $user = $this->findUserByIdentity($identitas);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, $lockoutMinutes * 60);
            SecurityAuditService::logLogin($identitas, 'gagal', $user, $request);
            Log::warning('Security: percobaan login gagal.', [
                'ip' => $request->ip(),
                'identitas_hash' => sha1(strtolower($identitas)),
            ]);

            return back()
                ->withErrors(['identitas' => 'Email/No. WhatsApp atau password salah.'])
                ->onlyInput('identitas');
        }

        if (! $user->isActive()) {
            SecurityAuditService::logLogin($identitas, 'diblokir', $user, $request);

            return back()
                ->withErrors(['identitas' => 'Akun Anda sedang dinonaktifkan oleh admin. Hubungi pengelola Kenji Arena.'])
                ->onlyInput('identitas');
        }

        RateLimiter::clear($key);

        if (SecurityAuditService::requiresTwoFactor($user)) {
            OtpService::issue($user, $request, 'login_2fa');
            SecurityAuditService::logLogin($identitas, 'otp_pending', $user, $request);
            $request->session()->put('pending_2fa_user_id', $user->id);
            $request->session()->put('pending_2fa_identitas', $identitas);

            return redirect()->route('otp.form')
                ->with('sukses', 'Kode verifikasi OTP 6 digit telah dikirim ke email Anda.');
        }

        return $this->completeLogin($request, $user, $identitas);
    }

    public function showOtpForm(Request $request)
    {
        $userId = $request->session()->get('pending_2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi OTP tidak ditemukan. Silakan login kembali.');
        }

        $email = (string) ($user->email ?? '');
        if ($email !== '' && str_contains($email, '@')) {
            $parts = explode('@', $email);
            $local = $parts[0] ?? '';
            $domain = $parts[1] ?? '';
            $masked = substr($local, 0, 2).str_repeat('*', max(2, strlen($local) - 2)).($domain ? '@'.$domain : '');
        } else {
            $masked = (string) ($user->phone ?: '-');
        }

        return view('auth.otp-verify', ['maskedEmail' => $masked]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:10',
        ], [
            'code.required' => 'Kode OTP wajib diisi.',
        ]);

        $userId = $request->session()->get('pending_2fa_user_id');
        $identitas = (string) $request->session()->get('pending_2fa_identitas', '');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->isActive()) {
            $request->session()->forget(['pending_2fa_user_id', 'pending_2fa_identitas']);

            return redirect()->route('login')->with('error', 'Sesi verifikasi OTP berakhir. Silakan login kembali.');
        }

        $fallbackIdentity = (string) ($user->email ?: ($user->phone ?: $user->name));
        $result = OtpService::verify($user, (string) $request->input('code'), 'login_2fa');
        if (! $result['ok']) {
            SecurityAuditService::logLogin($identitas ?: $fallbackIdentity, 'otp_gagal', $user, $request, $result['message']);

            return back()->withErrors(['code' => $result['message']]);
        }

        $request->session()->forget(['pending_2fa_user_id', 'pending_2fa_identitas']);

        return $this->completeLogin($request, $user, $identitas ?: $fallbackIdentity);
    }

    public function resendOtp(Request $request)
    {
        $userId = $request->session()->get('pending_2fa_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi OTP berakhir. Silakan login kembali.');
        }

        OtpService::issue($user, $request, 'login_2fa');

        return back()->with('sukses', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    private function completeLogin(Request $request, User $user, string $identitas)
    {
        SecurityAuditService::logLogin($identitas, 'berhasil', $user, $request);
        $user->forceFill([
            'remember_token' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('auth_last_activity', now()->timestamp);
        $request->session()->put('auth_user_agent', EnforceSessionTimeout::userAgentHash($request));
        EnforceSessionTimeout::revokeUserSessions($user->id, $request->session()->getId());

        SecurityAuditService::logAudit(
            'login',
            'Login berhasil sebagai '.strtoupper($user->role),
            $user,
            $request,
            'sukses'
        );

        $tujuan = $user->isAdmin() ? route('admin.dashboard') : route('user.dashboard');
        $intended = (string) $request->session()->get('url.intended', '');
        $intendedPath = (string) parse_url($intended, PHP_URL_PATH);

        if ($user->isAdmin() && ! str_starts_with($intendedPath, '/admin')) {
            $request->session()->forget('url.intended');

            return redirect($tujuan);
        }

        if (! $user->isAdmin() && str_starts_with($intendedPath, '/admin')) {
            $request->session()->forget('url.intended');

            return redirect($tujuan);
        }

        return redirect()->intended($tujuan);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'user.dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $minLen = max(8, (int) SecurityAuditService::setting('sec_password_min_length'));
        $passwordRule = Password::min($minLen);
        if (SecurityAuditService::setting('sec_password_require_mixed') === '1') {
            $passwordRule = $passwordRule->mixedCase()->numbers();
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $digits = $this->normalizePhone((string) $value);
                    if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
                        $fail('Format nomor HP / WhatsApp tidak valid.');

                        return;
                    }

                    $exists = User::whereNotNull('phone')
                        ->get(['id', 'phone'])
                        ->contains(fn (User $u) => $this->normalizePhone((string) $u->phone) === $digits);

                    if ($exists) {
                        $fail('Nomor HP / WhatsApp sudah terdaftar.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', $passwordRule],
            'syarat' => 'accepted',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor HP / WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'syarat.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => null,
            'phone' => trim($data['phone']),
            'password' => $data['password'],
            'role' => 'pelanggan',
            'is_active' => true,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        SecurityAuditService::logAudit('register', 'Registrasi akun pelanggan baru', $user, $request);

        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('auth_last_activity', now()->timestamp);
        $request->session()->put('auth_user_agent', EnforceSessionTimeout::userAgentHash($request));

        if (str_contains((string) session('url.intended'), '/event')) {
            return redirect()->intended(route('user.dashboard'))
                ->with('sukses', 'Pendaftaran berhasil! Silakan lanjutkan pendaftaran turnamen Anda.');
        }

        return redirect()->route('user.dashboard')
            ->with('sukses', 'Pendaftaran berhasil! Selamat datang di Kenji Arena.');
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            SecurityAuditService::logAudit('logout', 'Pengguna keluar dari sesi', $request->user(), $request);
        }

        $recallerCookie = EnforceSessionTimeout::clearSession($request);

        return redirect()
            ->route('beranda')
            ->withCookie($recallerCookie)
            ->with('sukses', 'Anda telah keluar dari akun.')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    private function findUserByIdentity(string $identitas): ?User
    {
        if (filter_var($identitas, FILTER_VALIDATE_EMAIL) !== false) {
            return User::whereRaw('LOWER(email) = ?', [strtolower($identitas)])->first();
        }

        $byUsername = User::whereNotNull('username')
            ->whereRaw('LOWER(username) = ?', [strtolower($identitas)])
            ->first();
        if ($byUsername) {
            return $byUsername;
        }

        $targetDigits = $this->normalizePhone($identitas);

        if ($targetDigits === '') {
            return null;
        }

        return User::whereNotNull('phone')
            ->get()
            ->first(fn (User $u) => $this->normalizePhone((string) $u->phone) === $targetDigits);
    }

    private function normalizePhone(string $value): string
    {
        $clean = preg_replace('/[^0-9]/', '', $value) ?? '';
        if (str_starts_with($clean, '62')) {
            $clean = '0'.substr($clean, 2);
        }

        return $clean;
    }
}
