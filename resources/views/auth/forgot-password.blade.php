@extends('layouts.customer')

@section('judul', 'Lupa Password')

@section('konten')
<section class="auth-section">
    <div class="container px-3" style="max-width: 460px">
        <div class="auth-card p-4 p-md-5">
            <h1 class="section-title mb-1">Lupa <span style="color: #facc15">Password</span></h1>
            <p class="text-secondary mb-4">Masukkan email yang terdaftar untuk menerima link reset password.</p>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('admin.password.email') }}">
                @csrf
                <div class="mb-4">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="contoh@email.com" required autofocus>
                </div>
                <button class="btn btn-auth-primary w-100">Kirim Link Reset Password</button>
            </form>

            <div class="text-center mt-4">
                <a href="{{ route('login') }}" class="small text-decoration-none">&larr; Kembali ke Login</a>
            </div>
        </div>
    </div>
</section>
@endsection
