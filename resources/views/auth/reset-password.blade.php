@extends('layouts.customer')

@section('judul', 'Reset Password')

@section('konten')
<section class="auth-section">
    <div class="container px-3" style="max-width: 460px">
        <div class="auth-card p-4 p-md-5">
            <h1 class="section-title mb-1">Reset <span style="color: #facc15">Password</span></h1>
            <p class="text-secondary mb-4">Buat password baru untuk akun Anda.</p>

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $email) }}" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password Baru</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="8" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password_confirmation">Konfirmasi Password Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" required>
                </div>
                <button class="btn btn-auth-primary w-100">Simpan Password Baru</button>
            </form>

            <div class="text-center mt-4">
                <a href="{{ route('login') }}" class="small text-decoration-none">&larr; Kembali ke Login</a>
            </div>
        </div>
    </div>
</section>
@endsection
