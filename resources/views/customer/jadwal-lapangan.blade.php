@extends('layouts.customer')

@section('judul', 'Jadwal Lapangan')

@section('konten')
<section class="section" style="min-height: calc(100vh - 200px)">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
            <div>
                <span class="hero-badge mb-2">CEK KETERSEDIAAN REAL-TIME</span>
                <h1 class="section-title mb-1">Jadwal <span>Lapangan</span></h1>
                <p class="text-secondary mb-0">Jam yang sudah dibooking atau ditutup otomatis tampil sebagai <strong>Tidak Tersedia</strong>.</p>
            </div>
            <a href="{{ auth()->check() ? route('jadwal') : route('daftar') }}" class="btn btn-kenji">
                Booking Lapangan
            </a>
        </div>

        <div class="card-kenji p-4">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
                <div class="d-flex flex-wrap gap-2 align-items-center small">
                    <span class="slot slot-tersedia">Tersedia</span>
                    <span class="slot slot-dipesan">Tidak Tersedia</span>
                </div>

                <form method="GET" action="{{ route('jadwal.publik') }}" class="d-flex align-items-end gap-2">
                    <div>
                        <label class="form-label small mb-1" for="tanggalPublik">Pilih Tanggal</label>
                        <input type="date" id="tanggalPublik" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}">
                    </div>
                    <button class="btn btn-sm btn-kenji px-3 py-2">Tampilkan</button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-kenji align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            @foreach ($lapangan as $l)
                                <th>
                                    {{ $l->nama }}
                                    <div class="small text-secondary fw-normal">{{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }} / jam</div>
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
                                <tr>
                                    <td class="text-nowrap fw-semibold">{{ \App\Support\Fmt::jam($jam) }} – {{ \App\Support\Fmt::jam($jam + 1) }}</td>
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
</section>
@endsection
