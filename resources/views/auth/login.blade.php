@extends('layouts.customer')

@section('judul', 'Login')

@section('konten')
<section class="auth-section">
    <div class="container px-3" style="max-width: 460px">
        <div class="auth-brand">
            <img src="{{ asset('img/logo.jpg') }}" alt="Logo Kenji Arena" class="brand-logo">
            <div>
                <div class="auth-brand-title">KENJI <span>ARENA</span></div>
                <div class="auth-brand-sub">FUTSAL &amp; SPORT CENTER</div>
            </div>
        </div>

        <div class="auth-card p-4 p-md-5">
            <h1 class="section-title mb-1">LOGIN <span style="color: #facc15">KENJI ARENA</span></h1>
            <p class="text-secondary mb-4">Masuk untuk booking lapangan dan melihat jadwal Anda.</p>

            @if (str_contains((string) session('url.intended'), '/event'))
                <div class="alert alert-warning py-2 px-3 small mb-3">
                    Silakan masuk ke akun Anda terlebih dahulu untuk melanjutkan ke halaman pendaftaran event.
                </div>
            @endif

            <form method="POST" action="{{ route('login.proses') }}" id="form-login">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="identitas">Nama Lengkap atau No. WhatsApp</label>
                    <input type="text" id="identitas" name="identitas" class="form-control @error('identitas') is-invalid @enderror" value="{{ old('identitas') }}" placeholder="Nama lengkap atau 08xxxxxxxxxx" required autofocus>
                    @error('identitas')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label mb-0" for="password">Password</label>
                        <a href="{{ route('admin.password.request') }}" class="small text-decoration-none">Lupa password?</a>
                    </div>
                    <div class="input-group has-validation">
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        <button class="btn btn-eye toggle-password" type="button" data-target="password" aria-label="Tampilkan atau sembunyikan password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-auth-primary w-100 d-flex align-items-center justify-content-center gap-2 mt-2" id="btn-login">
                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    <span class="btn-label">Masuk</span>
                </button>
            </form>

            <div class="text-center mt-4 small text-secondary">
                Belum punya akun? <a href="{{ route('daftar') }}" class="text-decoration-none fw-semibold">Daftar sekarang</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('skrip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    const form = document.getElementById('form-login');
    const submitBtn = document.getElementById('btn-login');
    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.querySelector('.spinner-border')?.classList.remove('d-none');
            const label = submitBtn.querySelector('.btn-label');
            if (label) label.textContent = 'Memproses...';
        });
    }
});
</script>
@endpush
