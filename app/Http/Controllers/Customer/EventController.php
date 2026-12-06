<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\Fmt;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = $this->filteredEvents($request);

        return view('customer.event.index', compact('events'));
    }

    public function panelIndex(Request $request)
    {
        $events = $this->filteredEvents($request);
        $myRegistrations = EventRegistration::with('event')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('customer.event.panel-index', compact('events', 'myRegistrations'));
    }

    private function filteredEvents(Request $request): Collection
    {
        $request->validate([
            'status' => 'nullable|in:buka,tutup,selesai',
            'cari' => 'nullable|string|max:100',
        ]);

        $query = Event::publik()->withCount('activeRegistrations');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('cari')) {
            $term = '%'.trim((string) $request->query('cari')).'%';
            $query->where(function ($q) use ($term) {
                $q->where('judul', 'like', $term)
                    ->orWhere('kategori', 'like', $term)
                    ->orWhere('lokasi', 'like', $term);
            });
        }

        return $query
            ->orderByRaw("CASE WHEN status = 'buka' THEN 0 WHEN status = 'tutup' THEN 1 ELSE 2 END")
            ->orderBy('tanggal_mulai')
            ->get();
    }

    public function show(Event $event)
    {
        abort_if($event->status === 'draf', 404);

        $event->loadCount('activeRegistrations');
        $paymentChannels = PaymentConfig::channels();

        $registeredTeams = $event->activeRegistrations()
            ->orderBy('id')
            ->get(['id', 'nama_tim', 'status']);

        $myRegistrations = Auth::check()
            ? $event->registrations()->where('user_id', Auth::id())->latest()->get()
            : collect();

        return view('customer.event.show', compact('event', 'paymentChannels', 'registeredTeams', 'myRegistrations'));
    }

    public function register(Request $request, Event $event)
    {
        abort_if($event->status === 'draf', 404);

        $data = $request->validate([
            'nama_tim' => 'required|string|max:100',
            'nama_kapten' => 'required|string|max:100',
            'no_hp' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $digits = Fmt::normalizePhone((string) $value);
                    if ($digits === '' || strlen($digits) < 8 || strlen($digits) > 15) {
                        $fail('Format nomor WhatsApp tidak valid.');
                    }
                },
            ],
            'email' => 'nullable|email|max:255',
            'catatan' => 'nullable|string|max:300',
            'metode_bayar' => 'nullable|in:transfer_bank,qris,ewallet,tunai',
            'kanal_bayar' => 'nullable|string|max:30',
            'bukti_bayar' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
            'setuju_aturan' => 'accepted',
        ], [
            'nama_tim.required' => 'Nama tim wajib diisi.',
            'nama_kapten.required' => 'Nama kapten atau penanggung jawab wajib diisi.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'bukti_bayar.mimes' => 'Bukti pembayaran harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'bukti_bayar.max' => 'Ukuran bukti pembayaran maksimal 4 MB.',
            'setuju_aturan.accepted' => 'Anda harus menyetujui informasi dan aturan turnamen terlebih dahulu.',
        ]);

        $metodeBayar = null;
        $kanalBayar = null;

        if ($event->biaya_daftar > 0 && ! empty($data['metode_bayar'])) {
            $metodeBayar = $data['metode_bayar'];
            $kanalBayar = match ($metodeBayar) {
                'qris' => 'qris',
                'tunai' => 'kasir',
                default => $data['kanal_bayar'] ?? null,
            };

            if (! PaymentConfig::isChannelAvailable($metodeBayar, $kanalBayar)) {
                return back()
                    ->withErrors(['metode_bayar' => 'Metode atau kanal pembayaran yang dipilih belum tersedia. Silakan pilih metode lain yang sudah aktif.'])
                    ->withInput();
            }

            if ($metodeBayar !== 'tunai' && ! $request->hasFile('bukti_bayar')) {
                return back()
                    ->withErrors(['bukti_bayar' => 'Bukti pembayaran wajib diunggah untuk metode ini.'])
                    ->withInput();
            }
        }

        $proofPath = $request->hasFile('bukti_bayar')
            ? Storage::disk('local')->putFile('event-bukti', $request->file('bukti_bayar'))
            : null;

        try {
            $registration = DB::transaction(function () use ($event, $data, $proofPath, $metodeBayar, $kanalBayar) {
                $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

                if (! $locked->bisaDidaftar()) {
                    throw ValidationException::withMessages([
                        'nama_tim' => 'Maaf, pendaftaran turnamen ini sudah ditutup atau kuota tim penuh.',
                    ]);
                }

                $teamName = trim($data['nama_tim']);
                $duplicateTeam = $locked->activeRegistrations()
                    ->whereRaw('LOWER(nama_tim) = ?', [mb_strtolower($teamName)])
                    ->exists();

                if ($duplicateTeam) {
                    throw ValidationException::withMessages([
                        'nama_tim' => 'Nama tim tersebut sudah terdaftar pada turnamen ini.',
                    ]);
                }

                return EventRegistration::create([
                    'event_id' => $locked->id,
                    'user_id' => Auth::id(),
                    'kode' => 'EV-'.strtoupper(Str::random(6)),
                    'nama_tim' => $teamName,
                    'nama_kapten' => trim($data['nama_kapten']),
                    'no_hp' => trim($data['no_hp']),
                    'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
                    'catatan' => filled($data['catatan'] ?? null) ? trim($data['catatan']) : null,
                    'metode_bayar' => $metodeBayar,
                    'kanal_bayar' => $kanalBayar,
                    'bukti_bayar' => $proofPath,
                    'status' => 'menunggu',
                ]);
            });
        } catch (\Throwable $e) {
            if ($proofPath && Storage::disk('local')->exists($proofPath)) {
                Storage::disk('local')->delete($proofPath);
            }
            throw $e;
        }

        return redirect()
            ->route('event.show', $event)
            ->with('sukses', "Pendaftaran tim {$registration->nama_tim} berhasil dikirim! Kode pendaftaran Anda: {$registration->kode}.");
    }
}
