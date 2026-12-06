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
                            <button type="button" class="btn btn-sm btn-success btn-pilih-lapangan" data-lapangan-id="{{ $l->id }}">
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

{{-- Pilih tanggal & ketersediaan jam --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Ketersediaan Jadwal</h2>
            <div class="small text-secondary">Jam yang sudah dipesan atau ditutup tidak dapat dipilih lagi.</div>
        </div>
        <form method="GET" action="{{ route('jadwal') }}" class="d-flex align-items-end gap-2">
            <div>
                <label class="form-label small mb-1" for="tanggalLihat">Tanggal</label>
                <input type="date" id="tanggalLihat" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}">
            </div>
            <button class="btn btn-sm btn-outline-primary">Tampilkan</button>
        </form>
    </div>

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

{{-- Form pemesanan --}}
<div class="admin-card mb-4" id="form-booking">
    <h2 class="h5 fw-bold mb-1">Form Pemesanan Lapangan</h2>
    <p class="small text-secondary mb-3">Lengkapi data pemesanan di bawah ini untuk mengunci jadwal.</p>

    <form method="POST" action="{{ route('booking.simpan') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="nama_pelanggan">Nama pelanggan</label>
                <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-control" value="{{ old('nama_pelanggan', auth()->user()->name ?? '') }}" required maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="no_hp">Nomor HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', auth()->user()->phone ?? '') }}" required maxlength="20">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="lapangan">Pilih lapangan</label>
                <select id="lapangan" name="lapangan_id" class="form-select" required>
                    @foreach ($lapangan as $l)
                        <option value="{{ $l->id }}" data-tarif="{{ $l->tarif_per_jam }}" @selected(old('lapangan_id') == $l->id)>{{ $l->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tanggal">Tanggal pemesanan</label>
                <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ old('tanggal', $tanggal) }}" min="{{ now()->toDateString() }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jam_mulai">Jam mulai</label>
                <select id="jam_mulai" name="jam_mulai" class="form-select" required>
                    @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_mulai', $jamBuka) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="jam_selesai">Jam selesai</label>
                <select id="jam_selesai" name="jam_selesai" class="form-select" required>
                    @for ($jam = $jamBuka + 1; $jam <= $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_selesai', $jamBuka + 1) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-12">
                <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="small text-secondary">Estimasi total sewa</div>
                        <div class="fs-4 fw-bold text-primary" id="estimasi">-</div>
                    </div>
                    <div class="small text-secondary">Total final dihitung ulang oleh sistem saat disimpan.</div>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-success px-4">Kirim Pengajuan Booking</button>
            </div>
        </div>
    </form>
</div>

{{-- Langganan member --}}
<div class="admin-card">
    <h2 class="h5 fw-bold mb-1">Daftar Member Bulanan</h2>
    <p class="small text-secondary mb-3">Pilih hari dan jam yang masih kosong. Jika semua tanggal selama 1 bulan tersedia, jadwal langsung dikunci setiap minggu.</p>

    <form method="POST" action="{{ route('member.ajukan') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="mnama">Nama</label>
                <input type="text" id="mnama" name="nama_pelanggan" class="form-control" value="{{ old('nama_pelanggan', auth()->user()->name ?? '') }}" required maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="mhp">Nomor HP / WhatsApp</label>
                <input type="text" id="mhp" name="no_hp" class="form-control" value="{{ old('no_hp', auth()->user()->phone ?? '') }}" required maxlength="20">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mlapangan">Lapangan</label>
                <select id="mlapangan" name="lapangan_id" class="form-select" required>
                    @foreach ($lapangan as $l)
                        <option value="{{ $l->id }}" @selected(old('lapangan_id') == $l->id)>{{ $l->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="mhari">Hari</label>
                <select id="mhari" name="hari" class="form-select" required>
                    @foreach (array_merge(range(1, 6), [0]) as $h)
                        <option value="{{ $h }}" @selected(old('hari', 3) == $h)>{{ \App\Services\MemberService::HARI[$h] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mjm">Jam mulai</label>
                <select id="mjm" name="jam_mulai" class="form-select" required>
                    @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_mulai', 18) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mjs">Jam selesai</label>
                <select id="mjs" name="jam_selesai" class="form-select" required>
                    @for ($jam = $jamBuka + 1; $jam <= $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_selesai', 19) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mtgl">Mulai tanggal</label>
                <input type="date" id="mtgl" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-secondary">Masa langganan 1 bulan dari tanggal mulai. Sesi yang sudah lewat tidak dihitung.</div>
                <button class="btn btn-outline-primary">Ajukan Member</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('skrip')
<script>
    (function () {
        const lap = document.getElementById('lapangan');
        const mulai = document.getElementById('jam_mulai');
        const selesai = document.getElementById('jam_selesai');
        const est = document.getElementById('estimasi');
        const formBooking = document.getElementById('form-booking');

        function hitung() {
            if (!lap || !lap.selectedOptions.length) return;
            const tarif = Number(lap.selectedOptions[0].dataset.tarif || 0);
            const durasi = Number(selesai.value) - Number(mulai.value);

            if (durasi <= 0) {
                est.textContent = 'Jam selesai harus lebih besar dari jam mulai';
                return;
            }
            est.textContent = 'Rp' + (durasi * tarif).toLocaleString('id-ID') + ' (' + durasi + ' jam)';
        }

        document.querySelectorAll('.btn-pilih-lapangan').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (lap) {
                    lap.value = btn.dataset.lapanganId;
                    hitung();
                }
                if (formBooking) {
                    formBooking.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        [lap, mulai, selesai].forEach(function (el) {
            if (el) el.addEventListener('change', hitung);
        });
        hitung();
    })();
</script>
@endpush
