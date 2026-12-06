<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::withCount([
            'activeRegistrations',
            'registrations as menunggu_count' => fn (Builder $q) => $q->where('status', 'menunggu'),
            'registrations as diterima_count' => fn (Builder $q) => $q->where('status', 'diterima'),
        ])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get();

        return view('admin.event.index', compact('events'));
    }

    public function create()
    {
        $event = new Event([
            'kategori' => 'Turnamen Futsal',
            'kuota_tim' => 16,
            'biaya_daftar' => 0,
            'status' => 'buka',
        ]);

        return view('admin.event.form', compact('event'));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['slug'] = $this->uniqueSlug($data['judul']);
        $data['poster'] = $request->hasFile('poster')
            ? $request->file('poster')->store('events', 'public')
            : null;

        Event::create($data);

        return redirect()->route('admin.event.index')->with('sukses', 'Event turnamen berhasil ditambahkan.');
    }

    public function show(Event $event)
    {
        $event->loadCount('activeRegistrations');
        $registrations = $event->registrations()->with('user:id,name,email')->latest()->get();

        return view('admin.event.show', compact('event', 'registrations'));
    }

    public function edit(Event $event)
    {
        return view('admin.event.form', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $data = $this->validasi($request);
        $data['slug'] = $this->uniqueSlug($data['judul'], $event->id);

        if ($request->boolean('hapus_poster') && $event->poster) {
            Storage::disk('public')->delete($event->poster);
            $data['poster'] = null;
        }

        if ($request->hasFile('poster')) {
            if ($event->poster) {
                Storage::disk('public')->delete($event->poster);
            }
            $data['poster'] = $request->file('poster')->store('events', 'public');
        } elseif (! $request->boolean('hapus_poster')) {
            unset($data['poster']);
        }

        $event->update($data);

        return redirect()->route('admin.event.index')->with('sukses', 'Informasi event berhasil diperbarui.');
    }

    public function destroy(Event $event)
    {
        if ($event->activeRegistrations()->exists()) {
            return back()->with('error', 'Event memiliki peserta aktif. Ubah status event menjadi ditutup atau selesai terlebih dahulu.');
        }

        if ($event->poster) {
            Storage::disk('public')->delete($event->poster);
        }

        foreach ($event->registrations as $reg) {
            if ($reg->bukti_bayar && Storage::disk('local')->exists($reg->bukti_bayar)) {
                Storage::disk('local')->delete($reg->bukti_bayar);
            }
        }

        $event->delete();

        return redirect()->route('admin.event.index')->with('sukses', 'Event berhasil dihapus.');
    }

    public function approveRegistration(Event $event, EventRegistration $registration)
    {
        abort_unless($registration->event_id === $event->id, 404);

        if ($registration->status === 'diterima') {
            return back()->with('sukses', "Tim {$registration->nama_tim} sudah berstatus diterima.");
        }

        DB::transaction(function () use ($event, $registration) {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($registration->status === 'ditolak' && $lockedEvent->sisaKuota() <= 0) {
                throw ValidationException::withMessages([
                    'status' => 'Kuota tim untuk event ini sudah penuh.',
                ]);
            }

            $registration->update(['status' => 'diterima']);
        });

        return back()->with('sukses', "Pendaftaran tim {$registration->nama_tim} diterima.");
    }

    public function rejectRegistration(Request $request, Event $event, EventRegistration $registration)
    {
        abort_unless($registration->event_id === $event->id, 404);

        $data = $request->validate([
            'catatan_admin' => 'nullable|string|max:300',
        ]);

        $registration->update([
            'status' => 'ditolak',
            'catatan_admin' => filled($data['catatan_admin'] ?? null) ? trim($data['catatan_admin']) : null,
        ]);

        return back()->with('sukses', "Pendaftaran tim {$registration->nama_tim} ditolak.");
    }

    public function proof(EventRegistration $registration)
    {
        abort_unless(
            $registration->bukti_bayar && Storage::disk('local')->exists($registration->bukti_bayar),
            404,
            'Bukti pembayaran tidak ditemukan.'
        );

        return Storage::disk('local')->response(
            $registration->bukti_bayar,
            basename($registration->bukti_bayar),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'judul' => 'required|string|max:150',
            'kategori' => 'required|string|max:60',
            'lokasi' => 'nullable|string|max:150',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'batas_daftar' => 'nullable|date',
            'biaya_daftar' => 'required|integer|min:0',
            'total_hadiah' => 'nullable|string|max:150',
            'kuota_tim' => 'required|integer|min:2|max:512',
            'status' => 'required|in:draf,buka,tutup,selesai',
            'deskripsi' => 'nullable|string|max:5000',
            'aturan' => 'nullable|string|max:5000',
            'poster' => 'nullable|image|max:4096',
        ], [
            'judul.required' => 'Judul turnamen wajib diisi.',
            'kategori.required' => 'Kategori turnamen wajib diisi.',
            'tanggal_mulai.required' => 'Tanggal mulai turnamen wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'biaya_daftar.required' => 'Biaya pendaftaran wajib diisi (isi 0 jika gratis).',
            'kuota_tim.required' => 'Kuota tim wajib diisi.',
            'kuota_tim.min' => 'Kuota tim minimal 2 tim.',
            'poster.image' => 'Poster harus berupa gambar (JPG, PNG, atau WEBP).',
            'poster.max' => 'Ukuran poster maksimal 4 MB.',
        ]);
    }

    private function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul);
        if ($base === '') {
            $base = 'event';
        }

        $slug = $base;
        $counter = 2;
        while (Event::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
