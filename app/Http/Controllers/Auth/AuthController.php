<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\User;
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

                    if (! $isEmail && ! $isPhone) {
                        $fail('Masukkan format email atau nomor WhatsApp yang valid.');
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

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            $menit = (int) ceil($seconds / 60);

            return back()
                ->withErrors(['identitas' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$menit} menit ({$seconds} detik)."])
                ->onlyInput('identitas');
        }

        $user = $this->findUserByIdentity($identitas);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 15 * 60);
            Log::warning('Security: percobaan login gagal.', [
                'ip' => $request->ip(),
                'identitas_hash' => sha1(strtolower($identitas)),
            ]);

            return back()
                ->withErrors(['identitas' => 'Email/No. WhatsApp atau password salah.'])
                ->onlyInput('identitas');
        }

        RateLimiter::clear($key);
        $user->forceFill(['remember_token' => null])->save();
        Auth::login($user, false);
        $request->session()->regenerate();
        $request->session()->put('auth_last_activity', now()->timestamp);
        $request->session()->put('auth_user_agent', EnforceSessionTimeout::userAgentHash($request));
        EnforceSessionTimeout::revokeUserSessions($user->id, $request->session()->getId());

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
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $digits = $this->normalizePhone((string) $value);
                    if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
                        $fail('Format nomor WhatsApp tidak valid.');

                        return;
                    }

                    $exists = User::whereNotNull('phone')
                        ->get(['id', 'phone'])
                        ->contains(fn (User $u) => $this->normalizePhone((string) $u->phone) === $digits);

                    if ($exists) {
                        $fail('Nomor WhatsApp sudah terdaftar.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Password::min(8)],
            'syarat' => 'accepted',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'syarat.accepted' => 'Anda harus menyetujui syarat dan ketentuan.',
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'password' => $data['password'],
            'role' => 'pelanggan',
        ]);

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
