<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceSessionTimeout;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'role' => 'nullable|in:admin,pelanggan',
            'cari' => 'nullable|string|max:100',
        ]);

        $query = User::where('id', '!=', $request->user()->id)->latest();

        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }

        if ($request->filled('cari')) {
            $cari = '%'.trim((string) $request->query('cari')).'%';
            $query->where(function ($q) use ($cari) {
                $q->where('name', 'like', $cari)
                    ->orWhere('email', 'like', $cari)
                    ->orWhere('phone', 'like', $cari);
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $this->validateUser($request);

        User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'role' => $data['role'],
            'password' => $data['password'],
        ]);

        return back()->with('sukses', 'User baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validateUser($request, $user);

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri menjadi non-admin.');
        }

        $update = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'role' => $data['role'],
        ];

        $roleChanged = $user->role !== $data['role'];
        $passwordChanged = ! empty($data['password']);

        if ($passwordChanged) {
            $update['password'] = $data['password'];
            $update['remember_token'] = null;
        }

        $user->update($update);

        if ($roleChanged || $passwordChanged) {
            EnforceSessionTimeout::revokeUserSessions($user->id);
        }

        return back()->with('sukses', 'Data user berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return back()->with('sukses', 'User berhasil dihapus.');
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:admin,pelanggan',
            'password' => $user ? ['nullable', Password::min(8)] : ['required', Password::min(8)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
            'role.required' => 'Peran user wajib dipilih.',
            'password.required' => 'Password wajib diisi untuk user baru.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);
    }
}
