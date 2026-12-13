@extends('layouts.panel')

@section('judul', 'Profil Saya')
@section('subjudul', 'Perbarui informasi akun dan password Anda.')

@section('konten')
<form method="POST" action="{{ route('user.profil.update') }}" class="admin-card" style="max-width: 720px">
    @csrf
    @method('PUT')

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">Nama lengkap</label>
            <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $user->name) }}" required maxlength="100">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">Nomor WhatsApp</label>
            <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}" required maxlength="20">
        </div>
        <div class="col-12">
            <label class="form-label" for="email">Email (Opsional)</label>
            <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->displayEmail()) }}" maxlength="255" placeholder="Kosongkan jika hanya memakai No. HP">
        </div>

        <hr class="my-2">
        <div class="col-12">
            <div class="fw-semibold">Ganti Password (Opsional)</div>
            <div class="small text-secondary">Kosongkan jika tidak ingin mengubah password.</div>
        </div>

        <div class="col-md-6">
            <label class="form-label" for="password">Password baru</label>
            <input type="password" id="password" name="password" class="form-control" minlength="8">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password_confirmation">Konfirmasi password baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8">
        </div>

        <div class="col-12 d-flex justify-content-end">
            <button type="submit" class="btn btn-success px-4">Simpan Profil</button>
        </div>
    </div>
</form>
@endsection
