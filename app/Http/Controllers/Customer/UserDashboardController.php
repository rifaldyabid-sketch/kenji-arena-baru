<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\BookingService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserDashboardController extends Controller
{
    public function index(Request $request)
    {
        BookingService::expirePendingBookings(null, true);
        $user = $request->user();
        $lapangan = Lapangan::bisaDipesan()->orderBy('id')->get();
        $bookingSaya = BookingService::bookingsForUser($user);

        return view('customer.dashboard', [
            'user' => $user,
            'lapangan' => $lapangan,
            'bookingTerbaru' => $bookingSaya->take(5),
            'totalBooking' => $bookingSaya->count(),
            'menunggu' => $bookingSaya->where('status', 'menunggu')->count(),
            'terkonfirmasi' => $bookingSaya->where('status', 'dikonfirmasi')->count(),
        ]);
    }

    public function bookingan(Request $request)
    {
        BookingService::expirePendingBookings(null, true);
        $bookingSaya = BookingService::bookingsForUser($request->user());

        return view('customer.bookingan', [
            'bookingSaya' => $bookingSaya,
        ]);
    }

    public function profil(Request $request)
    {
        return view('customer.profil', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                    $digits = Fmt::normalizePhone((string) $value);
                    if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
                        $fail('Format nomor WhatsApp tidak valid.');

                        return;
                    }

                    $exists = User::where('id', '!=', $user->id)
                        ->whereNotNull('phone')
                        ->get(['id', 'phone'])
                        ->contains(fn (User $u) => Fmt::normalizePhone((string) $u->phone) === $digits);

                    if ($exists) {
                        $fail('Nomor WhatsApp sudah digunakan akun lain.');
                    }
                },
            ],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $update = [
            'name' => trim($data['name']),
            'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
            'phone' => trim($data['phone']),
        ];

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $update['password'] = $data['password'];
        }

        $user->update($update);

        if ($passwordChanged) {
            $request->session()->regenerate();
            $request->session()->put('auth_last_activity', now()->timestamp);
            $request->session()->put('auth_user_agent', EnforceSessionTimeout::userAgentHash($request));
            EnforceSessionTimeout::revokeUserSessions($user->id, $request->session()->getId());
        }

        return back()->with('sukses', 'Profil berhasil diperbarui.');
    }
}
