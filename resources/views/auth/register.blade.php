@extends('layouts.customer')

@section('judul', 'Daftar Akun')

@section('konten')
<section class="auth-section">
    <div class="container px-3" style="max-width: 480px">
        <div class="auth-brand">
            <img src="{{ asset('img/logo.jpg') }}" alt="Logo Kenji Arena" class="brand-logo">
            <div>
                <div class="auth-brand-title">KENJI <span>ARENA</span></div>
                <div class="auth-brand-sub">FUTSAL &amp; SPORT CENTER</div>
            </div>
        </div>

        <div class="auth-card p-4 p-md-5">
            <h1 class="section-title mb-1">DAFTAR <span style="color: #facc15">AKUN</span></h1>
            <p class="text-secondary mb-4">Buat akun untuk booking lapangan dan melihat jadwal di Kenji Arena.</p>

            @if (session('info'))
                <div class="alert alert-warning py-2 px-3 small mb-3">{{ session('info') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 px-3 small mb-3">
                    <div class="fw-semibold mb-1">Pendaftaran belum berhasil:</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('daftar.proses') }}" id="form-daftar">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="name">Nama lengkap</label>
                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" autocomplete="name" required autofocus>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="phone">No. HP / WhatsApp</label>
                    <input type="tel" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group has-validation">
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" autocomplete="new-password" required>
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
                    <div class="mt-2" id="pw-strength-wrap">
                        <div class="progress" style="height: 6px; background: rgba(255,255,255,.12);">
                            <div id="pw-strength-bar" class="progress-bar bg-danger" role="progressbar" style="width: 0%;"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1 small">
                            <span id="pw-strength-label" class="text-secondary">Kekuatan password: belum diisi</span>
                            <span class="text-secondary" style="font-size:.72rem;">Min. 8 karakter</span>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password_confirmation">Konfirmasi password</label>
                    <div class="input-group has-validation">
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button class="btn btn-eye toggle-password" type="button" data-target="password_confirmation" aria-label="Tampilkan atau sembunyikan konfirmasi password">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input @error('syarat') is-invalid @enderror" type="checkbox" name="syarat" id="syarat" value="1" @checked(old('syarat')) required>
                    <label class="form-check-label text-secondary small" for="syarat">Saya menyetujui syarat dan ketentuan penggunaan layanan Kenji Arena.</label>
                    @error('syarat')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-auth-primary w-100 d-flex align-items-center justify-content-center gap-2" id="btn-daftar">
                    <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                    <span class="btn-label">Daftar</span>
                </button>
                <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const pwInput = document.getElementById('password');
                    const bar = document.getElementById('pw-strength-bar');
                    const lbl = document.getElementById('pw-strength-label');
                    if (!pwInput || !bar || !lbl) return;
                    pwInput.addEventListener('input', function () {
                        const v = pwInput.value || '';
                        let score = 0;
                        if (v.length >= 8) score++;
                        if (v.length >= 12) score++;
                        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
                        if (/[0-9]/.test(v)) score++;
                        if (/[^A-Za-z0-9]/.test(v)) score++;
                        const map = [
                            { pct: 0, cls: 'bg-danger', text: 'belum diisi' },
                            { pct: 25, cls: 'bg-danger', text: 'Lemah' },
                            { pct: 50, cls: 'bg-warning', text: 'Sedang' },
                            { pct: 75, cls: 'bg-info', text: 'Kuat' },
                            { pct: 100, cls: 'bg-success', text: 'Sangat Kuat' },
                        ];
                        const idx = v.length === 0 ? 0 : Math.min(4, Math.max(1, score));
                        const m = map[idx];
                        bar.style.width = m.pct + '%';
                        bar.className = 'progress-bar ' + m.cls;
                        lbl.textContent = 'Kekuatan password: ' + m.text;
                    });
                });
                </script>
            </form>

            <div class="text-center mt-4 small text-secondary">
                Sudah punya akun? <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">Masuk sekarang</a>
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

    const form = document.getElementById('form-daftar');
    const submitBtn = document.getElementById('btn-daftar');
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
