<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Services\BookingService;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.chat.index');
        }

        $user = $request->user();
        $thread = $user->chatThread;

        $payload = $thread
            ? ChatService::pollThreadPayload($thread, 'pelanggan', 0, true)
            : ['messages' => [], 'updates' => [], 'last_id' => 0, 'thread_version' => 0, 'other_last_read_id' => 0];

        $bookings = BookingService::bookingsForUser($user)->take(10);

        return view('customer.chat', [
            'initialMessages' => $payload['messages'],
            'lastId' => $payload['last_id'],
            'threadVersion' => $payload['thread_version'],
            'otherLastReadId' => $payload['other_last_read_id'],
            'bookings' => $bookings,
        ]);
    }

    public function messages(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'after_id' => 'nullable|integer|min:0',
            'thread_version' => 'nullable|integer|min:0',
            'mark_read' => 'nullable|boolean',
        ]);

        $thread = $request->user()->chatThread;

        if (! $thread) {
            return response()->json([
                'messages' => [],
                'updates' => [],
                'last_id' => 0,
                'thread_version' => 0,
                'other_last_read_id' => 0,
                'unread_count' => 0,
            ]);
        }

        $payload = ChatService::pollThreadPayload(
            $thread,
            'pelanggan',
            (int) ($data['after_id'] ?? 0),
            (bool) ($data['mark_read'] ?? true),
            $request->has('thread_version') ? (int) $data['thread_version'] : null
        );
        $payload['unread_count'] = ChatService::unreadCountForUser($request->user());

        return response()->json($payload);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);

        $data = $request->validate([
            'isi' => 'nullable|string|max:2000',
            'booking_id' => 'nullable|integer|exists:bookings,id',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ], [
            'isi.max' => 'Pesan maksimal 2.000 karakter.',
            'booking_id.exists' => 'Data booking yang dipilih tidak ditemukan.',
            'lampiran.mimes' => 'Lampiran harus berupa gambar (JPG, PNG, WEBP) atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 4 MB.',
        ]);

        $isi = trim((string) ($data['isi'] ?? ''));
        $file = $request->file('lampiran');

        if ($isi === '' && $file === null) {
            throw ValidationException::withMessages([
                'isi' => 'Tulis pesan atau pilih lampiran terlebih dahulu.',
            ]);
        }

        $bookingId = null;
        if (! empty($data['booking_id'])) {
            $requestedId = (int) $data['booking_id'];
            $milikSendiri = BookingService::bookingsForUser($request->user())
                ->contains('id', $requestedId);

            if (! $milikSendiri) {
                throw ValidationException::withMessages([
                    'booking_id' => 'Booking tersebut tidak terdaftar pada akun Anda.',
                ]);
            }

            $bookingId = $requestedId;
        }

        $thread = ChatService::getOrCreateThreadForCustomer($request->user());
        $message = ChatService::sendMessage($thread, $request->user(), $isi, $bookingId, $file);
        $formatted = ChatService::formatMessage($message, 'pelanggan');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $formatted,
                'last_id' => $message->id,
                'unread_count' => ChatService::unreadCountForUser($request->user()),
            ], 201);
        }

        return redirect()->route('user.chat');
    }

    public function update(Request $request, ChatMessage $message)
    {
        abort_if($request->user()->isAdmin(), 403);

        abort_unless(
            $message->thread?->user_id === $request->user()->id
                && $message->sender_id === $request->user()->id
                && $message->sender_role === 'pelanggan',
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
                'message' => ChatService::formatMessage($updated, 'pelanggan'),
            ]);
        }

        return redirect()->route('user.chat');
    }

    public function destroy(Request $request, ChatMessage $message)
    {
        abort_if($request->user()->isAdmin(), 403);

        abort_unless(
            $message->thread?->user_id === $request->user()->id
                && $message->sender_id === $request->user()->id
                && $message->sender_role === 'pelanggan',
            403
        );

        $deleted = ChatService::deleteMessage($message);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => ChatService::formatMessage($deleted, 'pelanggan'),
                'unread_count' => ChatService::unreadCountForUser($request->user()),
            ]);
        }

        return redirect()->route('user.chat');
    }

    public function unread(Request $request)
    {
        return response()->json([
            'unread_count' => ChatService::unreadCountForUser($request->user()),
        ]);
    }

    public function attachment(Request $request, ChatMessage $message)
    {
        abort_unless(
            ! $request->user()->isAdmin() && $message->thread?->user_id === $request->user()->id,
            403
        );

        return ChatService::serveAttachment($message);
    }
}
