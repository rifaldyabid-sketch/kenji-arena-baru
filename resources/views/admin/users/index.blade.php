@extends('layouts.admin')

@section('judul', 'Kelola Pengguna')
@section('subjudul', 'Pusat kendali Admin Utama untuk mengelola akun Admin 1, Admin 2, penugasan lapangan, dan pelanggan.')

@section('konten')
{{-- Filter & Tombol Tambah Admin / Tambah User --}}
<div class="admin-card mb-4 d-flex justify-content-between align-items-end flex-wrap gap-3">
    <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label" for="cari">Cari pengguna</label>
            <input type="text" id="cari" name="cari" class="form-control" value="{{ request('cari') }}" placeholder="Nama, username, email, HP">
        </div>
        <div>
            <label class="form-label" for="role">Peran</label>
            <select id="role" name="role" class="form-select">
                <option value="">Semua</option>
                <option value="super_admin" @selected(in_array(request('role'), ['super_admin', 'admin'], true))>Super Admin</option>
                <option value="admin_1" @selected(request('role') === 'admin_1')>Admin 1</option>
                <option value="admin_2" @selected(request('role') === 'admin_2')>Admin 2</option>
                <option value="pelanggan" @selected(request('role') === 'pelanggan')>Pelanggan</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <button class="btn btn-outline-primary">Filter</button>
        @if (request()->hasAny(['cari', 'role', 'status']))
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </form>

    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahAdmin">
            + Tambah Admin
        </button>
        <button type="button" class="btn btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
            + Tambah User
        </button>
    </div>
</div>

{{-- Tabel Pengguna --}}
<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Pengguna</th>
                    <th>Email</th>
                    <th>No. WhatsApp</th>
                    <th>Peran</th>
                    <th>Lapangan Dikelola</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $u->name }}</div>
                            @if ($u->username)
                                <div class="small text-secondary">{{ '@' . $u->username }}</div>
                            @endif
                        </td>
                        <td>{{ $u->displayEmail() ?: '-' }}</td>
                        <td class="text-nowrap">{{ $u->phone ?: '-' }}</td>
                        <td>
                            <span class="badge {{ $u->badgeRoleClass() }} text-uppercase">
                                {{ $u->labelRole() }}
                            </span>
                        </td>
                        <td>
                            @if ($u->isSuperAdmin())
                                <span class="badge bg-light text-primary border">Semua Lapangan</span>
                            @elseif ($u->isOperationalAdmin())
                                <span class="badge bg-light text-dark border">
                                    {{ $u->lapangan?->nama ?? 'Belum ditugaskan' }}
                                </span>
                            @else
                                <span class="text-secondary small">-</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $u->isActive() ? 'bg-success' : 'bg-danger' }} text-uppercase">
                                {{ $u->isActive() ? 'AKTIF' : 'NONAKTIF' }}
                            </span>
                        </td>
                        <td class="small text-secondary text-nowrap">{{ $u->created_at?->format('d M Y') }}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalEditUser{{ $u->id }}">
                                Edit
                            </button>
                            @if ($u->id !== auth()->id() && ! $u->isSuperAdmin())
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline" onsubmit="return confirm('{{ $u->isActive() ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun {{ $u->name }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $u->isActive() ? 'btn-outline-warning text-dark' : 'btn-outline-success' }}">
                                        {{ $u->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Hapus akun {{ $u->name }}? Riwayat transaksi dan audit tetap tersimpan aman.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-secondary text-center py-4">Belum ada data pengguna yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
</div>

{{-- ==================== MODAL + TAMBAH ADMIN (ADMIN 1 / ADMIN 2) ==================== --}}
<div class="modal fade" id="modalTambahAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('admin.users.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="form_mode" value="admin_create">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Tambah Akun Admin Operasional</h5>
                    <div class="small text-secondary">Buat akun Admin 1 atau Admin 2 beserta penugasan lapangan yang dikelola.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="adm_name">Nama lengkap</label>
                    <input type="text" id="adm_name" name="name" class="form-control" required maxlength="100" placeholder="Contoh: Admin Lapangan 1">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="adm_username">Username</label>
                    <input type="text" id="adm_username" name="username" class="form-control" required minlength="3" maxlength="60" autocomplete="off" placeholder="Contoh: admin_lap1">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="adm_email">Email</label>
                    <input type="email" id="adm_email" name="email" class="form-control" required maxlength="255" autocomplete="off" placeholder="admin1@kenjiarena.id">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="adm_phone">Nomor WhatsApp</label>
                    <input type="text" id="adm_phone" name="phone" class="form-control" maxlength="20" placeholder="0812xxxxxxxx">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="adm_password">Password</label>
                    <div class="input-group">
                        <input type="password" id="adm_password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="adm_password" aria-label="Tampilkan password" title="Tampilkan / sembunyikan password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="adm_password_confirmation">Konfirmasi password</label>
                    <div class="input-group">
                        <input type="password" id="adm_password_confirmation" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="adm_password_confirmation" aria-label="Tampilkan konfirmasi password" title="Tampilkan / sembunyikan password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="adm_role">Role Admin</label>
                    <select id="adm_role" name="role" class="form-select" required>
                        <option value="admin_1">Admin 1 (Pengelola Lapangan A)</option>
                        <option value="admin_2">Admin 2 (Pengelola Lapangan B)</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="adm_lapangan">Lapangan yang dikelola</label>
                    <select id="adm_lapangan" name="lapangan_id" class="form-select" required>
                        <option value="">-- Pilih Lapangan --</option>
                        @foreach ($lapanganList as $lap)
                            <option value="{{ $lap->id }}">{{ $lap->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="adm_status">Status Akun</label>
                    <select id="adm_status" name="is_active" class="form-select" required>
                        <option value="1" selected>Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary px-4">Simpan Admin</button>
            </div>
        </form>
    </div>
</div>

{{-- ==================== MODAL + TAMBAH USER (PELANGGAN / UMUM) ==================== --}}
<div class="modal fade" id="modalTambahUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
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
                    <label class="form-label" for="add_email">Email (Opsional utk Pelanggan)</label>
                    <input type="email" id="add_email" name="email" class="form-control" maxlength="255">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_phone">No. WhatsApp</label>
                    <input type="text" id="add_phone" name="phone" class="form-control" maxlength="20" placeholder="08xxxxxxxxxx">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_role">Peran</label>
                    <select id="add_role" name="role" class="form-select role-toggle-select" data-lap-wrap="add_lapangan_wrap" required>
                        <option value="pelanggan">Pelanggan</option>
                        <option value="admin_1">Admin 1</option>
                        <option value="admin_2">Admin 2</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="add_password">Password</label>
                    <div class="input-group">
                        <input type="password" id="add_password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="add_password" aria-label="Tampilkan password" title="Tampilkan / sembunyikan password">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <div class="col-12 d-none" id="add_lapangan_wrap">
                    <label class="form-label" for="add_lapangan_id">Lapangan yang dikelola</label>
                    <select id="add_lapangan_id" name="lapangan_id" class="form-select">
                        <option value="">-- Pilih Lapangan --</option>
                        @foreach ($lapanganList as $lap)
                            <option value="{{ $lap->id }}">{{ $lap->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan User</button>
            </div>
        </form>
    </div>
</div>

{{-- ==================== MODAL EDIT USER / ADMIN ==================== --}}
@foreach ($users as $u)
    @php
        $isOp = $u->isOperationalAdmin();
    @endphp
    <div class="modal fade" id="modalEditUser{{ $u->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ route('admin.users.update', $u) }}" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Edit Akun — {{ $u->name }}</h5>
                        <div class="small text-secondary">Perubahan peran atau penugasan lapangan langsung diterapkan pada sesi berikutnya.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="edit_name_{{ $u->id }}">Nama lengkap</label>
                        <input type="text" id="edit_name_{{ $u->id }}" name="name" class="form-control" value="{{ $u->name }}" required maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_username_{{ $u->id }}">Username</label>
                        <input type="text" id="edit_username_{{ $u->id }}" name="username" class="form-control" value="{{ $u->username }}" maxlength="60" placeholder="Opsional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_email_{{ $u->id }}">Email {{ $u->isPelanggan() ? '(Opsional)' : '' }}</label>
                        <input type="email" id="edit_email_{{ $u->id }}" name="email" class="form-control" value="{{ $u->displayEmail() }}" {{ $u->isPelanggan() ? '' : 'required' }} maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_phone_{{ $u->id }}">No. WhatsApp</label>
                        <input type="text" id="edit_phone_{{ $u->id }}" name="phone" class="form-control" value="{{ $u->phone }}" maxlength="20">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="edit_role_{{ $u->id }}">Peran</label>
                        <select id="edit_role_{{ $u->id }}"
                                name="role"
                                class="form-select role-toggle-select"
                                data-lap-wrap="edit_lap_wrap_{{ $u->id }}"
                                required>
                            <option value="pelanggan" @selected($u->isPelanggan())>Pelanggan</option>
                            <option value="admin_1" @selected($u->role === 'admin_1')>Admin 1</option>
                            <option value="admin_2" @selected($u->role === 'admin_2')>Admin 2</option>
                            <option value="super_admin" @selected($u->isSuperAdmin())>Super Admin</option>
                        </select>
                    </div>
                    <div class="col-md-5 {{ $isOp ? '' : 'd-none' }}" id="edit_lap_wrap_{{ $u->id }}">
                        <label class="form-label" for="edit_lap_{{ $u->id }}">Penugasan Lapangan</label>
                        <select id="edit_lap_{{ $u->id }}" name="lapangan_id" class="form-select">
                            <option value="">-- Pilih Lapangan --</option>
                            @foreach ($lapanganList as $lap)
                                <option value="{{ $lap->id }}" @selected((int) $u->lapangan_id === (int) $lap->id)>{{ $lap->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="edit_status_{{ $u->id }}">Status Akun</label>
                        <select id="edit_status_{{ $u->id }}" name="is_active" class="form-select" required>
                            <option value="1" @selected($u->isActive())>Aktif</option>
                            <option value="0" @selected(! $u->isActive())>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="edit_password_{{ $u->id }}">Password baru (kosongkan jika tidak ingin mereset)</label>
                        <div class="input-group">
                            <input type="password" id="edit_password_{{ $u->id }}" name="password" class="form-control" minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                            <button type="button" class="btn btn-outline-secondary btn-toggle-pw" data-target="edit_password_{{ $u->id }}" aria-label="Tampilkan password" title="Tampilkan / sembunyikan password">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('skrip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.role-toggle-select').forEach(function (selectEl) {
        const wrap = document.getElementById(selectEl.dataset.lapWrap);
        if (!wrap) return;
        const lapSelect = wrap.querySelector('select');

        function syncLapanganVisibility() {
            const isOp = selectEl.value === 'admin_1' || selectEl.value === 'admin_2';
            wrap.classList.toggle('d-none', !isOp);
            if (lapSelect) lapSelect.required = isOp;
        }

        selectEl.addEventListener('change', syncLapanganVisibility);
        syncLapanganVisibility();
    });

    document.querySelectorAll('.btn-toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.classList.toggle('btn-outline-secondary', !isHidden);
            btn.classList.toggle('btn-primary', isHidden);
        });
    });
});
</script>
@endpush
