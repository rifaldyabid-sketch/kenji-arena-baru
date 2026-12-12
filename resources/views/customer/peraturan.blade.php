@extends('layouts.customer')

@section('judul', 'Peraturan Lapangan')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">TATA TERTIB KENJI ARENA</span>
                <h1 class="section-title mb-1">Peraturan <span>Lapangan</span></h1>
                <p class="text-secondary mb-0">Harap membaca dan mematuhi seluruh peraturan demi kenyamanan serta keselamatan bersama di arena.</p>
            </div>
            <div>
                <a href="{{ auth()->check() ? route('jadwal') : route('jadwal.publik') }}" class="btn btn-kenji">
                    Lihat Jadwal &amp; Booking
                </a>
            </div>
        </div>

        @if (count($daftarPeraturan) > 0)
            <div class="row g-3">
                @foreach ($daftarPeraturan as $idx => $aturan)
                    <div class="col-md-6">
                        <div class="card-kenji p-3 h-100 d-flex align-items-start gap-3">
                            <span class="badge rounded-pill text-dark fw-bold flex-shrink-0" style="background: var(--hijau); min-width: 28px;">{{ $idx + 1 }}</span>
                            <span>{{ $aturan }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="card-kenji p-5 text-center text-secondary">
                Belum ada peraturan lapangan yang ditambahkan.
            </div>
        @endif
    </div>
</section>
@endsection
