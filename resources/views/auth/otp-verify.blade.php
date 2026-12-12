@extends('layouts.customer')

@section('judul', 'Verifikasi 2FA / OTP')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="mx-auto" style="max-width: 440px;">
            <div class="card-kenji p-4">
                <div class="text-center mb-3">
                    <span class="hero-badge mb-2">KEAMANAN 2FA</span>
                    <h1 class="h4 fw-bold mb-1">Verifikasi Kode OTP</h1>
                    <p class="small text-secondary mb-0">
                        Masukkan 6 digit kode OTP yang dikirim ke email <strong>{{ $maskedEmail }}</strong>. Kode berlaku 5 menit.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('otp.verify') }}" class="mb-3">
                    @csrf
                    <div class="mb-3">
                        <label for="otp_code" class="form-label">Kode OTP (6 digit)</label>
                        <input type="text"
                               id="otp_code"
                               name="code"
                               class="form-control form-control-lg text-center fw-bold"
                               style="letter-spacing: .35em;"
                               inputmode="numeric"
                               maxlength="6"
                               autocomplete="one-time-code"
                               placeholder="000000"
                               required
                               autofocus>
                    </div>
                    <button type="submit" class="btn btn-kenji w-100">Verifikasi &amp; Masuk</button>
                </form>

                <div class="d-flex justify-content-between align-items-center small pt-2 border-top border-secondary border-opacity-25">
                    <form method="POST" action="{{ route('otp.resend') }}">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="color: var(--hijau);">
                            Kirim ulang kode OTP
                        </button>
                    </form>
                    <a href="{{ route('login') }}" class="text-secondary text-decoration-none">Kembali ke Login</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
