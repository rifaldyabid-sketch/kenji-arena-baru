@extends('layouts.customer')

@section('judul', 'Jadwal Lapangan')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">CEK KETERSEDIAAN REAL-TIME</span>
                <h1 class="section-title mb-1">Jadwal <span>Lapangan</span></h1>
                <p class="text-secondary mb-0">Pilih tanggal pada kalender di bawah. Jam yang sudah dibooking atau ditutup otomatis tampil sebagai <strong class="text-danger">Booked</strong>.</p>
            </div>
            <a href="{{ auth()->check() ? route('jadwal') : route('daftar') }}" class="btn btn-kenji">
                Booking Lapangan
            </a>
        </div>

        <div class="row g-4 align-items-start">
            {{-- Kalender Interaktif --}}
            <div class="col-lg-4">
                <div class="card-kenji p-3">
                    <div class="small fw-bold text-uppercase mb-2" style="color:var(--hijau);letter-spacing:.05em;">Pilih Tanggal Kalender</div>
                    @include('partials._kalender-jadwal', [
                        'selectedDate' => $tanggal,
                        'targetRoute' => route('jadwal.publik'),
                        'theme' => 'dark',
                    ])
                </div>
            </div>

            {{-- Tabel Slot Jadwal --}}
            <div class="col-lg-8">
                <div class="card-kenji p-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                        <div>
                            <div class="small text-secondary">Jadwal tanggal</div>
                            <div class="h5 fw-bold mb-0">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center small">
                            <span class="slot slot-tersedia">Tersedia</span>
                            <span class="slot slot-dipesan">Booked</span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-kenji align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Jam</th>
                                    @foreach ($lapangan as $l)
                                        <th>
                                            {{ $l->nama }}
                                            <div class="small text-secondary fw-normal">
                                                Pagi–Sore: {{ \App\Support\Fmt::rupiah($l->tarifPagiSore()) }} &bull; Malam: {{ \App\Support\Fmt::rupiah($l->tarifMalam()) }}
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @if ($lapangan->isEmpty())
                                    <tr>
                                        <td colspan="2" class="text-secondary">Belum ada lapangan aktif yang tersedia.</td>
                                    </tr>
                                @else
                                    @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                                        @php
                                            $batasPub = \App\Services\BookingService::jamPergantian();
                                            $isMalamPub = $jam >= $batasPub;
                                        @endphp
                                        <tr>
                                            <td class="text-nowrap fw-semibold">
                                                {{ \App\Support\Fmt::jam($jam) }} – {{ \App\Support\Fmt::jam($jam + 1) }}
                                                <span class="badge ms-1 {{ $isMalamPub ? 'bg-warning text-dark' : 'bg-primary-subtle text-primary' }}" style="font-size:.66rem;">
                                                    {{ $isMalamPub ? 'Malam' : 'Pagi–Sore' }}
                                                </span>
                                            </td>
                                            @foreach ($lapangan as $l)
                                                @php $status = $grid[$l->id][$jam] ?? 'tersedia'; @endphp
                                                <td>
                                                    <span class="slot slot-{{ $status }}">
                                                        {{ \App\Services\BookingService::labelSlot($status) }}
                                                    </span>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endfor
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
