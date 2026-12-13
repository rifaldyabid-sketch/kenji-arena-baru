<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\Lapangan;
use App\Models\User;
use App\Services\SecurityAuditService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'role' => 'nullable|in:admin,super_admin,admin_1,admin_2,pelanggan',
            'status' => 'nullable|in:aktif,nonaktif',
            'cari' => 'nullable|string|max:100',
        ]);

        $query = User::with('lapangan:id,nama')
            ->where('id', '!=', $request->user()->id)
            ->orderByRaw("CASE WHEN role IN ('super_admin','admin') THEN 0 WHEN role = 'admin_1' THEN 1 WHEN role = 'admin_2' THEN 2 ELSE 3 END")
            ->latest();

        if ($request->filled('role')) {
            $roleFilter = $request->query('role');
            if ($roleFilter === 'super_admin' || $roleFilter === 'admin') {
                $query->whereIn('role', ['super_admin', 'admin']);
            } else {
                $query->where('role', $roleFilter);
            }
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->query('status') === 'aktif');
        }

        if ($request->filled('cari')) {
            $cari = '%'.trim((string) $request->query('cari')).'%';
            $query->where(function ($q) use ($cari) {
                $q->where('name', 'like', $cari)
                    ->orWhere('username', 'like', $cari)
                    ->orWhere('email', 'like', $cari)
                    ->orWhere('phone', 'like', $cari);
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $lapanganList = Lapangan::orderBy('id')->get(['id', 'nama', 'status']);

        return view('admin.users.index', compact('users', 'lapanganList'));
    }

    public function store(Request $request)
    {
        $data = $this->validateUser($request);

        $isOperational = in_array($data['role'], User::OPERATIONAL_ADMIN_ROLES, true);
        $lapanganId = $isOperational ? (int) $data['lapangan_id'] : null;
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

        $payload = [
            'name' => trim($data['name']),
            'username' => filled($data['username'] ?? null) ? strtolower(trim($data['username'])) : null,
            'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'role' => $data['role'],
            'lapangan_id' => $lapanganId,
            'is_active' => $isActive,
            'password' => $data['password'],
        ];

        try {
            $created = User::create($payload);
        } catch (QueryException $e) {
            $msg = strtolower($e->getMessage());
            if ($payload['email'] !== null || ! str_contains($msg, 'email') || (! str_contains($msg, 'cannot be null') && ! str_contains($msg, 'not null'))) {
                throw $e;
            }

            $digits = preg_replace('/[^0-9]/', '', (string) ($payload['phone'] ?? '')) ?: Str::lower(Str::random(8));
            $payload['email'] = 'hp.'.$digits.'.'.Str::lower(Str::random(4)).User::INTERNAL_NO_EMAIL_DOMAIN;
            $created = User::create($payload);
        }

        SecurityAuditService::logAudit(
            'user_tambah',
            "Menambah akun {$created->name} ({$created->labelRole()})".($created->lapangan ? " — {$created->lapangan->nama}" : ''),
            $request->user(),
            $request,
            'sukses',
            $created->isAdmin()
        );

        return back()->with('sukses', ($created->isAdmin() ? 'Akun Admin' : 'User').' baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403, 'Hanya Admin Utama yang dapat mengubah akun pengguna.');
        }

        $data = $this->validateUser($request, $user);

        if ($user->id === $request->user()->id && ! in_array($data['role'], ['admin', 'super_admin'], true)) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran akun Admin Utama Anda sendiri.');
        }

        $isOperational = in_array($data['role'], User::OPERATIONAL_ADMIN_ROLES, true);
        $lapanganId = $isOperational ? (int) $data['lapangan_id'] : null;
        $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->isActive();

        $update = [
            'name' => trim($data['name']),
            'username' => filled($data['username'] ?? null) ? strtolower(trim($data['username'])) : null,
            'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'role' => $data['role'],
            'lapangan_id' => $lapanganId,
            'is_active' => $isActive,
        ];

        $roleChanged = $user->role !== $data['role'];
        $lapanganChanged = (int) $user->lapangan_id !== (int) $lapanganId;
        $statusChanged = $user->isActive() !== $isActive;
        $passwordChanged = ! empty($data['password']);

        if ($passwordChanged) {
            $update['password'] = $data['password'];
            $update['remember_token'] = null;
        }

        $user->update($update);

        if ($roleChanged || $lapanganChanged || $statusChanged || $passwordChanged) {
            EnforceSessionTimeout::revokeUserSessions($user->id);
        }

        SecurityAuditService::logAudit(
            'user_ubah',
            "Memperbarui akun {$user->name} (Peran: {$user->labelRole()}, Status: ".($isActive ? 'AKTIF' : 'NONAKTIF').')',
            $request->user(),
            $request,
            'sukses',
            $user->isAdmin() || $roleChanged || $lapanganChanged
        );

        return back()->with('sukses', 'Data user berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan dari tombol cepat.');
        }

        $newStatus = ! $user->isActive();
        $user->update(['is_active' => $newStatus]);

        if (! $newStatus) {
            EnforceSessionTimeout::revokeUserSessions($user->id);
        }

        SecurityAuditService::logAudit(
            $newStatus ? 'akun_diaktifkan' : 'akun_dinonaktifkan',
            ($newStatus ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$user->name} ({$user->labelRole()})",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', "Akun {$user->name} berhasil ".($newStatus ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Akun Admin Utama (Super Admin) tidak dapat dihapus.');
        }

        EnforceSessionTimeout::revokeUserSessions($user->id);
        $nama = $user->name;
        $roleLabel = $user->labelRole();
        $user->delete(); // Soft delete: riwayat transaksi & audit tetap tersimpan aman

        SecurityAuditService::logAudit(
            'user_hapus',
            "Menghapus (soft delete) akun {$nama} ({$roleLabel}). Riwayat transaksi tetap dipertahankan.",
            $request->user(),
            $request,
            'sukses',
            true
        );

        return back()->with('sukses', 'User berhasil dihapus (riwayat transaksi tetap tersimpan).');
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        $isOperational = in_array($request->input('role'), User::OPERATIONAL_ADMIN_ROLES, true);
        $isAdminRole = in_array($request->input('role'), User::ADMIN_ROLES, true);
        $requireConfirmed = $request->input('form_mode') === 'admin_create';

        $passwordRules = $user
            ? ['nullable', Password::min(8)]
            : ($requireConfirmed ? ['required', 'confirmed', Password::min(8)] : ['required', Password::min(8)]);

        return $request->validate([
            'name' => 'required|string|max:100',
            'username' => [
                'nullable',
                'string',
                'min:3',
                'max:60',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user?->id)->whereNull('deleted_at'),
            ],
            'email' => [
                $isAdminRole ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id)->whereNull('deleted_at'),
            ],
            'phone' => [$isAdminRole ? 'nullable' : 'required_without:email', 'nullable', 'string', 'max:20'],
            'role' => 'required|in:admin,super_admin,admin_1,admin_2,pelanggan',
            'lapangan_id' => $isOperational ? 'required|integer|exists:lapangan,id' : 'nullable|integer|exists:lapangan,id',
            'is_active' => 'nullable|boolean',
            'password' => $passwordRules,
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
            'role.required' => 'Peran user wajib dipilih.',
            'lapangan_id.required' => 'Lapangan yang dikelola wajib dipilih untuk Admin 1 dan Admin 2.',
            'password.required' => 'Password wajib diisi untuk user baru.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
    }
}
