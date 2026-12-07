<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\DepositTransaction;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Member;
use App\Services\BookingService;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        MemberService::sinkronkanMasaAktif();

        $request->validate([
            'status_member' => 'nullable|in:aktif,nonaktif',
        ]);

        $statusFilter = $request->query('status_member');

        $memberQuery = Member::with(['langgananTerbaru.lapangan'])
            ->withCount('deposits')
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderBy('nama');

        if ($statusFilter) {
            $memberQuery->where('status', $statusFilter);
        }

        $members = $memberQuery->get();

        $memberStats = [
            'aktif' => Member::where('status', 'aktif')->count(),
            'nonaktif' => Member::where('status', 'nonaktif')->count(),
            'langganan_aktif' => Langganan::where('status', 'aktif')->whereDate('berakhir', '>=', now()->toDateString())->count(),
            'langganan_nonaktif' => Langganan::where(function ($q) {
                $q->where('status', '!=', 'aktif')
                    ->orWhereDate('berakhir', '<', now()->toDateString());
            })->count(),
        ];

        // Daftar pelanggan yang pernah booking, dihitung dari tabel booking.
        $pelanggan = Booking::select(
            'nama_pelanggan',
            'no_hp',
            DB::raw('COUNT(*) as total_booking'),
            DB::raw('MAX(tanggal) as terakhir')
        )
            ->groupBy('nama_pelanggan', 'no_hp')
            ->orderByDesc('terakhir')
            ->get();

        $langgananQuery = Langganan::with(['member', 'lapangan', 'bookings.pembayaran'])
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->latest('berakhir')
            ->latest('id');

        if ($statusFilter === 'aktif') {
            $langgananQuery->where('status', 'aktif')->whereDate('berakhir', '>=', now()->toDateString());
        } elseif ($statusFilter === 'nonaktif') {
            $langgananQuery->where(function ($q) {
                $q->where('status', '!=', 'aktif')
                    ->orWhereDate('berakhir', '<', now()->toDateString());
            });
        }

        $langganan = $langgananQuery->get();

        $lapangan = Lapangan::bisaDipesan()->orderBy('id')->get();
        $jamBuka = BookingService::jamBuka();
        $jamTutup = BookingService::jamTutup();

        return view('admin.pelanggan.index', compact(
            'members',
            'memberStats',
            'statusFilter',
            'pelanggan',
            'langganan',
            'lapangan',
            'jamBuka',
            'jamTutup'
        ));
    }

    /** Sinkronisasi manual masa aktif member 1 bulan dari panel admin. */
    public function sinkronMasaAktif()
    {
        $jumlah = MemberService::sinkronkanMasaAktif(true);

        $pesan = $jumlah > 0
            ? "Sinkronisasi selesai: {$jumlah} keanggotaan yang masa aktif 1 bulannya berakhir telah diubah menjadi Tidak Aktif dan jadwalnya dilepas."
            : 'Sinkronisasi selesai: semua keanggotaan aktif masih dalam masa berlaku.';

        return back()->with('sukses', $pesan);
    }

    /** Batalkan langganan member. Sesi yang belum lewat dilepas dan jadwalnya kembali kosong. */
    public function batalLangganan(Langganan $langganan)
    {
        if (! $langganan->isAktifSaatIni()) {
            return back()->with('error', 'Langganan ini sudah tidak aktif.');
        }

        MemberService::batalkan($langganan);

        return back()->with('sukses', "Langganan {$langganan->kode} dinonaktifkan. Jadwal yang akan datang kembali tersedia dan riwayat tetap disimpan.");
    }

    /** Admin mengubah jadwal (lapangan, hari, jam) pada langganan aktif dengan validasi anti-bentrok. */
    public function ubahJadwalLangganan(Request $request, Langganan $langganan)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|exists:lapangan,id',
            'hari' => 'required|integer|between:0,6',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
        ]);

        $updated = MemberService::ubahJadwal($langganan, $data);

        return back()->with('sukses', sprintf(
            'Jadwal member %s (%s) berhasil diubah menjadi %s setiap %s %02d:00–%02d:00.',
            $updated->member->nama,
            $updated->kode,
            $updated->lapangan->nama,
            $updated->labelHari(),
            $updated->jam_mulai,
            $updated->jam_selesai
        ));
    }

    /** Admin mengaktifkan kembali jadwal member yang sudah tidak aktif untuk periode 1 bulan baru. */
    public function aktifkanKembaliLangganan(Request $request, Langganan $langganan)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|exists:lapangan,id',
            'hari' => 'required|integer|between:0,6',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
        ]);

        $baru = MemberService::aktifkanKembali($langganan, $data);

        return back()->with('sukses', sprintf(
            'Keanggotaan %s aktif kembali (%s) untuk 1 bulan (%s – %s). Jadwal setiap %s %02d:00–%02d:00 telah dikunci.',
            $baru->member->nama,
            $baru->kode,
            $baru->mulai->format('d M Y'),
            $baru->berakhir->format('d M Y'),
            $baru->labelHari(),
            $baru->jam_mulai,
            $baru->jam_selesai
        ));
    }

    public function store(Request $request)
    {
        $denganJadwal = $request->filled('lapangan_id');

        $rules = [
            'nama' => 'required|string|max:100',
            'no_hp' => 'required|string|max:20|unique:members,no_hp',
            'status' => 'required|in:aktif,nonaktif',
        ];

        if ($denganJadwal) {
            $rules = array_merge($rules, [
                'lapangan_id' => 'required|exists:lapangan,id',
                'hari' => 'required|integer|between:0,6',
                'jam_mulai' => 'required|integer|min:0|max:23',
                'jam_selesai' => 'required|integer|min:1|max:24',
                'tanggal_mulai' => 'required|date|after_or_equal:today',
            ]);
        }

        $data = $request->validate($rules);

        if ($denganJadwal) {
            $langganan = MemberService::ajukan([
                'nama_pelanggan' => $data['nama'],
                'no_hp' => $data['no_hp'],
                'lapangan_id' => $data['lapangan_id'],
                'hari' => $data['hari'],
                'jam_mulai' => $data['jam_mulai'],
                'jam_selesai' => $data['jam_selesai'],
                'tanggal_mulai' => $data['tanggal_mulai'],
            ], true);

            return back()->with('sukses', sprintf(
                'Member %s didaftarkan & jadwal %s setiap %s %02d:00–%02d:00 dikunci 1 bulan (%s – %s).',
                $langganan->member->nama,
                $langganan->lapangan->nama,
                $langganan->labelHari(),
                $langganan->jam_mulai,
                $langganan->jam_selesai,
                $langganan->mulai->format('d M Y'),
                $langganan->berakhir->format('d M Y')
            ));
        }

        Member::create([
            'nama' => $data['nama'],
            'no_hp' => $data['no_hp'],
            'status' => $data['status'],
            'saldo_deposit' => 0,
        ]);

        return back()->with('sukses', 'Member baru ditambahkan.');
    }

    public function update(Request $request, Member $member)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $member->update($data);

        return back()->with('sukses', 'Data member diperbarui.');
    }

    /** Tambah atau pakai saldo deposit. Setiap transaksi dicatat di riwayat. */
    public function deposit(Request $request, Member $member)
    {
        $data = $request->validate([
            'jenis' => 'required|in:tambah,pakai',
            'jumlah' => 'required|integer|min:1',
            'keterangan' => 'nullable|string|max:150',
        ]);

        DB::transaction(function () use ($data, $member, $request) {
            $m = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($data['jenis'] === 'pakai' && $data['jumlah'] > $m->saldo_deposit) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Saldo deposit tidak cukup. Saldo saat ini: '.$m->saldo_deposit,
                ]);
            }

            $saldoBaru = $data['jenis'] === 'tambah'
                ? $m->saldo_deposit + $data['jumlah']
                : $m->saldo_deposit - $data['jumlah'];

            $m->update(['saldo_deposit' => $saldoBaru]);

            DepositTransaction::create([
                'member_id' => $m->id,
                'jenis' => $data['jenis'],
                'jumlah' => $data['jumlah'],
                'saldo_sesudah' => $saldoBaru,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => $request->user()->id,
            ]);
        });

        return back()->with('sukses', 'Saldo deposit diperbarui.');
    }
}
