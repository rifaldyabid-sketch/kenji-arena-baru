<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'thread' => 'nullable|integer|min:1',
            'cari' => 'nullable|string|max:100',
            'status' => 'nullable|in:semua,belum_dibaca',
        ]);

        $cari = $request->query('cari');
        $onlyUnread = $request->query('status') === 'belum_dibaca';

        $threads = ChatService::adminThreadList($cari, $onlyUnread);

        $activeThread = null;
        if ($request->filled('thread')) {
            $activeThread = ChatThread::with('user')
                ->whereHas('user', fn ($q) => $q->where('role', '!=', 'admin'))
                ->find($request->integer('thread'));
        }

        if (! $activeThread) {
            $activeThread = $threads->first();
        }

        $payload = ['messages' => [], 'updates' => [], 'last_id' => 0, 'thread_version' => 0, 'other_last_read_id' => 0];
        $activeBookings = collect();

        if ($activeThread) {
            $payload = ChatService::pollThreadPayload($activeThread, 'admin', 0, true);
            // Perbarui hitungan unread pada item thread aktif di sidebar setelah dibuka.
            $matched = $threads->firstWhere('id', $activeThread->id);
            if ($matched) {
                $matched->unread_count = 0;
            }
            if ($activeThread->user) {
                $activeBookings = BookingService::bookingsForUser($activeThread->user)->take(5);
            }
        }

        $pelangganTanpaThread = User::where('role', 'pelanggan')
            ->whereDoesntHave('chatThread')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);

        return view('admin.chat.index', [
            'threads' => $threads->map(fn (ChatThread $t) => ChatService::formatAdminThreadSummary($t))->values(),
            'activeThread' => $activeThread,
            'activeCustomerBookings' => $activeBookings,
            'initialMessages' => $payload['messages'],
            'lastId' => $payload['last_id'],
            'threadVersion' => $payload['thread_version'],
            'otherLastReadId' => $payload['other_last_read_id'],
            'pelangganTanpaThread' => $pelangganTanpaThread,
            'totalUnread' => ChatService::unreadCountForUser($request->user()),
            'whatsappAdmin' => (string) Setting::get('telepon', ''),
        ]);
    }

    public function updateWhatsapp(Request $request)
    {
        $data = $request->validate([
            'telepon' => 'nullable|string|max:30',
        ], [
            'telepon.max' => 'Nomor WhatsApp maksimal 30 karakter.',
        ]);

        $telepon = trim((string) ($data['telepon'] ?? ''));
        Setting::set('telepon', $telepon);

        return back()->with('sukses', $telepon !== ''
            ? 'Nomor WhatsApp Admin berhasil disimpan ('.$telepon.').'
            : 'Nomor WhatsApp Admin berhasil dikosongkan.');
    }

    public function threads(Request $request)
    {
        $request->validate([
            'cari' => 'nullable|string|max:100',
            'status' => 'nullable|in:semua,belum_dibaca',
        ]);

        $threads = ChatService::adminThreadList(
            $request->query('cari'),
            $request->query('status') === 'belum_dibaca'
        );

        return response()->json([
            'threads' => $threads->map(fn (ChatThread $t) => ChatService::formatAdminThreadSummary($t))->values()->all(),
            'total_unread' => ChatService::unreadCountForUser($request->user()),
        ]);
    }

    public function messages(Request $request, ChatThread $thread)
    {
        $data = $request->validate([
            'after_id' => 'nullable|integer|min:0',
            'thread_version' => 'nullable|integer|min:0',
            'mark_read' => 'nullable|boolean',
        ]);

        $payload = ChatService::pollThreadPayload(
            $thread,
            'admin',
            (int) ($data['after_id'] ?? 0),
            (bool) ($data['mark_read'] ?? true),
            $request->has('thread_version') ? (int) $data['thread_version'] : null
        );
        $payload['total_unread'] = ChatService::unreadCountForUser($request->user());

        return response()->json($payload);
    }

    public function store(Request $request, ChatThread $thread)
    {
        $data = $request->validate([
            'isi' => 'nullable|string|max:2000',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ], [
            'isi.max' => 'Pesan maksimal 2.000 karakter.',
            'lampiran.mimes' => 'Lampiran harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 4 MB.',
        ]);

        $isi = trim((string) ($data['isi'] ?? ''));
        $file = $request->file('lampiran');

        if ($isi === '' && $file === null) {
            throw ValidationException::withMessages([
                'isi' => 'Tulis balasan atau pilih lampiran terlebih dahulu.',
            ]);
        }

        $message = ChatService::sendMessage($thread, $request->user(), $isi, null, $file);
        $formatted = ChatService::formatMessage($message, 'admin');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $formatted,
                'last_id' => $message->id,
                'total_unread' => ChatService::unreadCountForUser($request->user()),
            ], 201);
        }

        return redirect()->route('admin.chat.index', ['thread' => $thread->id]);
    }

    public function update(Request $request, ChatThread $thread, ChatMessage $message)
    {
        abort_unless(
            $message->thread_id === $thread->id && $message->sender_role === 'admin',
            403
        );

        $data = $request->validate([
            'isi' => 'nullable|string|max:2000',
        ], [
            'isi.max' => 'Pesan maksimal 2.000 karakter.',
        ]);

        $updated = ChatService::editMessage($message, (string) ($data['isi'] ?? ''));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => ChatService::formatMessage($updated, 'admin'),
                'total_unread' => ChatService::unreadCountForUser($request->user()),
            ]);
        }

        return redirect()->route('admin.chat.index', ['thread' => $thread->id]);
    }

    public function destroy(Request $request, ChatThread $thread, ChatMessage $message)
    {
        abort_unless(
            $message->thread_id === $thread->id && $message->sender_role === 'admin',
            403
        );

        $deleted = ChatService::deleteMessage($message);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => ChatService::formatMessage($deleted, 'admin'),
                'total_unread' => ChatService::unreadCountForUser($request->user()),
            ]);
        }

        return redirect()->route('admin.chat.index', ['thread' => $thread->id]);
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $pelanggan = User::where('role', '!=', 'admin')->findOrFail($data['user_id']);
        $thread = ChatService::getOrCreateThreadForCustomer($pelanggan);

        return redirect()->route('admin.chat.index', ['thread' => $thread->id]);
    }

    public function unread(Request $request)
    {
        return response()->json([
            'unread_count' => ChatService::unreadCountForUser($request->user()),
        ]);
    }

    public function attachment(ChatMessage $message)
    {
        return ChatService::serveAttachment($message);
    }
}
