<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DepositTransaction;
use App\Models\Booking;
use App\Models\Langganan;
use App\Models\Member;
use App\Services\MemberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PelangganController extends Controller
{
    public function index()
    {
        $members = Member::withCount('deposits')->orderBy('nama')->get();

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

        $langganan = Langganan::with(['member', 'lapangan'])->latest()->get();

        return view('admin.pelanggan.index', compact('members', 'pelanggan', 'langganan'));
    }

    /** Batalkan langganan member. Sesi yang belum lewat dilepas dan jadwalnya kembali kosong. */
    public function batalLangganan(Langganan $langganan)
    {
        if ($langganan->status !== 'aktif') {
            return back()->with('error', 'Langganan ini sudah tidak aktif.');
        }

        MemberService::batalkan($langganan);

        return back()->with('sukses', "Langganan {$langganan->kode} dibatalkan. Jadwal yang akan datang sudah dilepas.");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'no_hp' => 'required|string|max:20|unique:members,no_hp',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        Member::create($data + ['saldo_deposit' => 0]);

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
