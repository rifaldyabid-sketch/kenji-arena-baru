@extends('layouts.admin')

@section('judul', 'Kelola User')
@section('subjudul', 'Tambah, edit peran, atau hapus akun admin dan pelanggan.')

@section('konten')
{{-- Filter & Tambah User --}}
<div class="admin-card mb-4 d-flex justify-content-between align-items-end flex-wrap gap-3">
    <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label" for="cari">Cari user</label>
            <input type="text" id="cari" name="cari" class="form-control" value="{{ request('cari') }}" placeholder="Nama, email, atau HP">
        </div>
        <div>
            <label class="form-label" for="role">Peran</label>
            <select id="role" name="role" class="form-select">
                <option value="">Semua</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="pelanggan" @selected(request('role') === 'pelanggan')>Pelanggan</option>
            </select>
        </div>
        <button class="btn btn-outline-primary">Filter</button>
    </form>

    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
        + Tambah User
    </button>
</div>

{{-- Tabel User --}}
<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. WhatsApp</th>
                    <th>Peran</th>
                    <th>Terdaftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td class="fw-semibold">
                            {{ $u->name }}
                            @if ($u->id === auth()->id())
                                <span class="badge bg-light text-primary border ms-1">Anda</span>
                            @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->phone ?: '-' }}</td>
                        <td>
                            <span class="badge {{ $u->isAdmin() ? 'bg-success' : 'bg-secondary' }} text-uppercase">
                                {{ $u->role }}
                            </span>
                        </td>
                        <td class="small text-secondary">{{ $u->created_at->format('d M Y') }}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditUser{{ $u->id }}">
                                Edit
                            </button>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus user {{ $u->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-secondary">Belum ada data user.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
</div>

{{-- Modal Tambah User --}}
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="add_name">Nama lengkap</label>
                    <input type="text" id="add_name" name="name" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_email">Email</label>
                    <input type="email" id="add_email" name="email" class="form-control" required maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_phone">No. WhatsApp</label>
                    <input type="text" id="add_phone" name="phone" class="form-control" maxlength="20">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_role">Peran</label>
                    <select id="add_role" name="role" class="form-select" required>
                        <option value="pelanggan">Pelanggan</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_password">Password</label>
                    <input type="password" id="add_password" name="password" class="form-control" minlength="8" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan User</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit User --}}
@foreach ($users as $u)
    <div class="modal fade" id="modalEditUser{{ $u->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit User: {{ $u->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label" for="edit_name_{{ $u->id }}">Nama lengkap</label>
                        <input type="text" id="edit_name_{{ $u->id }}" name="name" class="form-control" value="{{ $u->name }}" required maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_email_{{ $u->id }}">Email</label>
                        <input type="email" id="edit_email_{{ $u->id }}" name="email" class="form-control" value="{{ $u->email }}" required maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_phone_{{ $u->id }}">No. WhatsApp</label>
                        <input type="text" id="edit_phone_{{ $u->id }}" name="phone" class="form-control" value="{{ $u->phone }}" maxlength="20">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_role_{{ $u->id }}">Peran</label>
                        @if ($u->id === auth()->id())
                            <input type="hidden" name="role" value="{{ $u->role }}">
                            <select id="edit_role_{{ $u->id }}" class="form-select" disabled>
                                <option value="admin" selected>Admin</option>
                            </select>
                            <div class="form-text text-secondary">Peran akun sendiri tidak dapat diubah.</div>
                        @else
                            <select id="edit_role_{{ $u->id }}" name="role" class="form-select" required>
                                <option value="pelanggan" @selected($u->role === 'pelanggan')>Pelanggan</option>
                                <option value="admin" @selected($u->role === 'admin')>Admin</option>
                            </select>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_password_{{ $u->id }}">Password baru (opsional)</label>
                        <input type="password" id="edit_password_{{ $u->id }}" name="password" class="form-control" minlength="8" placeholder="Kosongkan jika tetap">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
