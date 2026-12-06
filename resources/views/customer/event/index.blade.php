@extends('layouts.customer')

@section('judul', 'Event & Turnamen')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">KOMPETISI &amp; TURNAMEN RESMI</span>
                <h1 class="section-title mb-1">Event &amp; <span>Turnamen</span></h1>
                <p class="text-secondary mb-0">Lihat informasi lengkap turnamen futsal di {{ $site->get('nama_brand', 'Kenji Arena') }} dan daftarkan tim terbaikmu.</p>
            </div>
        </div>

        {{-- Filter & Pencarian --}}
        <div class="card-kenji p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('event.index', array_filter(['cari' => request('cari')])) }}"
                       class="btn btn-sm {{ ! request('status') ? 'btn-kenji py-2 px-3' : 'btn-dashboard px-3 py-2' }}">
                        Semua
                    </a>
                    <a href="{{ route('event.index', array_filter(['status' => 'buka', 'cari' => request('cari')])) }}"
                       class="btn btn-sm {{ request('status') === 'buka' ? 'btn-kenji py-2 px-3' : 'btn-dashboard px-3 py-2' }}">
                        Pendaftaran Dibuka
                    </a>
                    <a href="{{ route('event.index', array_filter(['status' => 'tutup', 'cari' => request('cari')])) }}"
                       class="btn btn-sm {{ request('status') === 'tutup' ? 'btn-kenji py-2 px-3' : 'btn-dashboard px-3 py-2' }}">
                        Ditutup
                    </a>
                    <a href="{{ route('event.index', array_filter(['status' => 'selesai', 'cari' => request('cari')])) }}"
                       class="btn btn-sm {{ request('status') === 'selesai' ? 'btn-kenji py-2 px-3' : 'btn-dashboard px-3 py-2' }}">
                        Selesai
                    </a>
                </div>

                <form method="GET" action="{{ route('event.index') }}" class="d-flex gap-2">
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <input type="text" name="cari" class="form-control form-control-sm" value="{{ request('cari') }}" placeholder="Cari nama turnamen...">
                    <button class="btn btn-sm btn-dashboard px-3">Cari</button>
                </form>
            </div>
        </div>

        {{-- Daftar Event --}}
        <div class="row g-4">
            @forelse ($events as $ev)
                <div class="col-md-6 col-lg-4">
                    @include('customer.event._card', ['ev' => $ev])
                </div>
            @empty
                <div class="col-12">
                    <div class="card-kenji p-5 text-center">
                        <h2 class="h5 fw-bold mb-2">Belum Ada Event Turnamen</h2>
                        <p class="text-secondary mb-0">Informasi turnamen atau kompetisi terbaru akan tampil di halaman ini.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection
