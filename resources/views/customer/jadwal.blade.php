@extends('layouts.panel')

@section('judul', 'Daftar Lapangan & Booking')
@section('subjudul', 'Pilih lapangan yang tersedia, cek jadwal kosong, lalu ajukan booking Anda.')

@section('konten')
{{-- Ringkasan atas --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Lapangan tersedia</div>
            <div class="angka">{{ $lapangan->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Jam operasional</div>
            <div class="angka">{{ sprintf('%02d:00', $jamBuka) }}–{{ sprintf('%02d:00', $jamTutup) }}</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Tanggal jadwal</div>
            <div class="angka">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d M Y') }}</div>
        </div>
    </div>
</div>

{{-- Daftar lapangan tersedia --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h2 class="h5 fw-bold mb-0">Daftar Lapangan Tersedia</h2>
        <span class="small text-secondary">Klik tombol booking pada lapangan yang diinginkan</span>
    </div>

    <div class="row g-3">
        @forelse ($lapangan as $l)
            <div class="col-md-6 col-xl-4">
                <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white">
                    <div class="lapangan-foto" style="{{ $l->fotoUrl() ? "background-image:url('".$l->fotoUrl()."')" : '' }}; height: 170px; border-radius: 0"></div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h3 class="h6 fw-bold mb-0">{{ $l->nama }}</h3>
                            <span class="badge bg-success">Tersedia</span>
                        </div>
                        @if ($l->alamat)
                            <div class="small text-secondary mb-2">{{ $l->alamat }}</div>
                        @endif
                        <div class="mb-3">
                            @foreach ($l->daftarFasilitas() as $f)
                                <span class="badge bg-light text-dark border me-1 mb-1">{{ $f }}</span>
                            @endforeach
                        </div>
                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                            <div>
                                <span class="fw-bold text-primary">{{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }}</span>
                                <span class="small text-secondary">/ jam</span>
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-success btn-buka-booking"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalBookingLapangan{{ $l->id }}"
                                    data-lapangan-id="{{ $l->id }}">
                                Booking Lapangan
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <p class="text-secondary mb-0">Belum ada lapangan aktif yang tersedia saat ini.</p>
            </div>
        @endforelse
    </div>
</div>

{{-- Pilih tanggal (Kalender Interaktif) & ketersediaan jam --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Ketersediaan Jadwal</h2>
            <div class="small text-secondary">Pilih tanggal di kalender. Jam yang sudah dipesan atau ditutup tidak dapat dipilih lagi.</div>
        </div>
        <div class="d-flex gap-2 small">
            <span class="slot slot-tersedia">Tersedia</span>
            <span class="slot slot-dipesan">Booked</span>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <div class="col-lg-4">
            @include('partials._kalender-jadwal', [
                'selectedDate' => $tanggal,
                'targetRoute' => route('jadwal'),
                'theme' => 'light',
            ])
        </div>
        <div class="col-lg-8">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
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
                        @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                            <tr>
                                <td class="text-nowrap">{{ \App\Support\Fmt::jam($jam) }} – {{ \App\Support\Fmt::jam($jam + 1) }}</td>
                                @foreach ($lapangan as $l)
                                    @php $status = $grid[$l->id][$jam] ?? 'tersedia' @endphp
                                    <td><span class="slot slot-{{ $status }}">{{ \App\Services\BookingService::labelSlot($status) }}</span></td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Peraturan Lapangan --}}
@php
    $daftarPeraturanJadwal = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $site->get('peraturan', '')))));
@endphp
@if (count($daftarPeraturanJadwal) > 0)
    <div class="admin-card mb-4">
        <h2 class="h5 fw-bold mb-1">Peraturan Lapangan</h2>
        <div class="small text-secondary mb-3">Mohon perhatikan aturan berikut sebelum melakukan booking dan bermain di lapangan.</div>
        <ol class="mb-0 ps-3 d-flex flex-column gap-2">
            @foreach ($daftarPeraturanJadwal as $aturan)
                <li class="small text-dark">{{ $aturan }}</li>
            @endforeach
        </ol>
    </div>
@endif

{{-- Form Pemesanan Terpisah untuk Masing-masing Lapangan --}}
@foreach ($lapangan as $l)
    @php
        $isOldThisLap = (string) old('lapangan_id') === (string) $l->id;
    @endphp
    <div class="modal fade modal-booking-lapangan"
         id="modalBookingLapangan{{ $l->id }}"
         tabindex="-1"
         aria-labelledby="modalBookingLabel{{ $l->id }}"
         aria-hidden="true"
         data-lapangan-id="{{ $l->id }}"
         data-tarif="{{ $l->tarif_per_jam }}">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('booking.simpan') }}">
                    @csrf
                    <input type="hidden" name="lapangan_id" value="{{ $l->id }}">

                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title h5 fw-bold mb-0" id="modalBookingLabel{{ $l->id }}">
                                Form Pemesanan — {{ $l->nama }}
                            </h2>
                            <div class="small text-secondary">
                                {{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }} / jam
                                @if ($l->alamat)
                                    &bull; {{ $l->alamat }}
                                @endif
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        @if ($isOldThisLap && $errors->any())
                            <div class="alert alert-danger py-2 small">
                                @foreach ($errors->all() as $pesan)
                                    <div>{{ $pesan }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="nama_pelanggan_{{ $l->id }}">Nama pelanggan</label>
                                <input type="text"
                                       id="nama_pelanggan_{{ $l->id }}"
                                       name="nama_pelanggan"
                                       class="form-control"
                                       value="{{ $isOldThisLap ? old('nama_pelanggan') : (auth()->user()->name ?? '') }}"
                                       required
                                       maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="no_hp_{{ $l->id }}">Nomor HP / WhatsApp</label>
                                <input type="text"
                                       id="no_hp_{{ $l->id }}"
                                       name="no_hp"
                                       class="form-control"
                                       value="{{ $isOldThisLap ? old('no_hp') : (auth()->user()->phone ?? '') }}"
                                       required
                                       maxlength="20">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label" for="tanggal_{{ $l->id }}">Tanggal pemesanan</label>
                                <input type="date"
                                       id="tanggal_{{ $l->id }}"
                                       name="tanggal"
                                       class="form-control"
                                       value="{{ $isOldThisLap ? old('tanggal', $tanggal) : $tanggal }}"
                                       min="{{ now()->toDateString() }}"
                                       required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="jam_mulai_{{ $l->id }}">Jam mulai</label>
                                <select id="jam_mulai_{{ $l->id }}" name="jam_mulai" class="form-select input-jam-mulai" required>
                                    @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                                        <option value="{{ $jam }}" @selected(($isOldThisLap ? old('jam_mulai', $jamBuka) : $jamBuka) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="jam_selesai_{{ $l->id }}">Jam selesai</label>
                                <select id="jam_selesai_{{ $l->id }}" name="jam_selesai" class="form-select input-jam-selesai" required>
                                    @for ($jam = $jamBuka + 1; $jam <= $jamTutup; $jam++)
                                        <option value="{{ $jam }}" @selected(($isOldThisLap ? old('jam_selesai', $jamBuka + 1) : ($jamBuka + 1)) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="col-12">
                                <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="small text-secondary">Estimasi total sewa ({{ $l->nama }})</div>
                                        <div class="fs-4 fw-bold text-primary teks-estimasi">-</div>
                                    </div>
                                    <div class="small text-secondary">Total final dihitung ulang oleh sistem saat disimpan.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success px-4">Kirim Pengajuan Booking</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('skrip')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.modal-booking-lapangan').forEach(function (modalEl) {
            const tarif = Number(modalEl.dataset.tarif || 0);
            const mulai = modalEl.querySelector('.input-jam-mulai');
            const selesai = modalEl.querySelector('.input-jam-selesai');
            const est = modalEl.querySelector('.teks-estimasi');

            function hitungModal() {
                if (!mulai || !selesai || !est) return;
                const durasi = Number(selesai.value) - Number(mulai.value);
                if (durasi <= 0) {
                    est.textContent = 'Jam selesai harus lebih besar dari jam mulai';
                    return;
                }
                est.textContent = 'Rp' + (durasi * tarif).toLocaleString('id-ID') + ' (' + durasi + ' jam)';
            }

            if (mulai) mulai.addEventListener('change', hitungModal);
            if (selesai) selesai.addEventListener('change', hitungModal);
            hitungModal();
        });

        // Buka modal otomatis jika ada error validasi atau parameter ?lapangan_id=...
        const autoLapanganId = @json(old('lapangan_id', request('lapangan_id')));
        if (autoLapanganId) {
            const targetModal = document.getElementById('modalBookingLapangan' + autoLapanganId);
            if (targetModal && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(targetModal).show();
            }
        }
    });
</script>
@endpush
