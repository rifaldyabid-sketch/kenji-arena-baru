<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\User;
use App\Support\Fmt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatService
{
    public const DISPLAY_TZ = 'Asia/Jakarta';

    public const HISTORY_LIMIT = 150;

    /** Ambil atau buat thread chat tunggal milik seorang pelanggan. */
    public static function getOrCreateThreadForCustomer(User $customer): ChatThread
    {
        return ChatThread::firstOrCreate(['user_id' => $customer->id]);
    }

    /** Tandai pesan dari lawan bicara sebagai sudah dibaca. */
    public static function markAsRead(ChatThread $thread, string $viewerRole): int
    {
        return $thread->messages()
            ->where('sender_role', '!=', $viewerRole)
            ->whereNull('deleted_at')
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);
    }

    /** ID tertinggi dari pesan yang dikirim peninjau dan sudah dibaca lawan bicara. */
    public static function otherLastReadId(ChatThread $thread, string $viewerRole): int
    {
        return (int) ($thread->messages()
            ->where('sender_role', $viewerRole)
            ->whereNotNull('dibaca_at')
            ->max('id') ?? 0);
    }

    /** Total pesan chat yang belum dibaca untuk badge sidebar user atau admin. */
    public static function unreadCountForUser(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        if ($user->isAdmin()) {
            return ChatMessage::where('sender_role', 'pelanggan')
                ->whereNull('deleted_at')
                ->whereNull('dibaca_at')
                ->count();
        }

        return ChatMessage::whereHas('thread', fn (Builder $q) => $q->where('user_id', $user->id))
            ->where('sender_role', 'admin')
            ->whereNull('deleted_at')
            ->whereNull('dibaca_at')
            ->count();
    }

    /** Simpan pesan baru beserta lampiran opsional dan perbarui waktu pesan terakhir thread. */
    public static function sendMessage(
        ChatThread $thread,
        User $sender,
        ?string $isi,
        ?int $bookingId = null,
        ?UploadedFile $lampiran = null
    ): ChatMessage {
        $senderRole = $sender->isAdmin() ? 'admin' : 'pelanggan';
        $text = trim((string) $isi);

        $attachmentPath = null;
        $attachmentName = null;
        $attachmentMime = null;

        if ($lampiran !== null) {
            $attachmentPath = Storage::disk('local')->putFile('chat', $lampiran);
            $rawName = basename((string) $lampiran->getClientOriginalName());
            $attachmentName = Str::limit($rawName !== '' ? $rawName : 'lampiran', 140, '');
            $attachmentMime = $lampiran->getMimeType() ?: $lampiran->getClientMimeType();
        }

        $message = DB::transaction(function () use (
            $thread,
            $sender,
            $senderRole,
            $bookingId,
            $text,
            $attachmentPath,
            $attachmentName,
            $attachmentMime
        ) {
            $created = $thread->messages()->create([
                'sender_id' => $sender->id,
                'sender_role' => $senderRole,
                'booking_id' => $bookingId,
                'isi' => $text !== '' ? $text : null,
                'lampiran' => $attachmentPath,
                'lampiran_nama' => $attachmentName,
                'lampiran_mime' => $attachmentMime,
            ]);

            $thread->update(['last_message_at' => $created->created_at ?? now()]);
            $thread->increment('sync_version');

            return $created;
        });

        $thread->refresh();

        return $message->load(['sender:id,name,role', 'booking.lapangan', 'thread']);
    }

    /** Edit isi pesan chat yang masih aktif. */
    public static function editMessage(ChatMessage $message, string $isi): ChatMessage
    {
        if ($message->isDeleted()) {
            throw ValidationException::withMessages([
                'isi' => 'Pesan yang sudah dihapus tidak dapat diedit.',
            ]);
        }

        $text = trim($isi);
        if ($text === '' && ! $message->lampiran) {
            throw ValidationException::withMessages([
                'isi' => 'Isi pesan tidak boleh kosong.',
            ]);
        }

        DB::transaction(function () use ($message, $text) {
            $message->update([
                'isi' => $text !== '' ? $text : null,
                'edited_at' => now(),
            ]);

            $message->thread()->increment('sync_version');
        });

        return $message->fresh(['sender:id,name,role', 'booking.lapangan', 'thread']);
    }

    /** Hapus pesan untuk semua pihak (tampilkan penanda terhapus & bersihkan lampiran). */
    public static function deleteMessage(ChatMessage $message): ChatMessage
    {
        if ($message->isDeleted()) {
            return $message->fresh(['sender:id,name,role', 'thread']);
        }

        $attachmentPath = $message->lampiran;

        DB::transaction(function () use ($message) {
            $message->update([
                'isi' => null,
                'booking_id' => null,
                'lampiran' => null,
                'lampiran_nama' => null,
                'lampiran_mime' => null,
                'edited_at' => null,
                'deleted_at' => now(),
                'dibaca_at' => $message->dibaca_at ?? now(),
            ]);

            $message->thread()->increment('sync_version');
        });

        if ($attachmentPath && Storage::disk('local')->exists($attachmentPath)) {
            Storage::disk('local')->delete($attachmentPath);
        }

        return $message->fresh(['sender:id,name,role', 'thread']);
    }

    /** Format satu pesan menjadi array JSON siap-render untuk UI chat. */
    public static function formatMessage(ChatMessage $message, string $viewerRole): array
    {
        $waktu = $message->created_at?->copy()->timezone(self::DISPLAY_TZ);
        $isMine = $message->sender_role === $viewerRole;
        $isDeleted = $message->isDeleted();
        $booking = $isDeleted ? null : $message->booking;

        return [
            'id' => $message->id,
            'thread_id' => $message->thread_id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? ($message->sender_role === 'admin' ? 'Admin Kenji Arena' : 'Pelanggan'),
            'sender_role' => $message->sender_role,
            'is_mine' => $isMine,
            'isi' => $isDeleted ? null : $message->isi,
            'dibaca' => $message->dibaca_at !== null,
            'is_edited' => $message->isEdited(),
            'is_deleted' => $isDeleted,
            'can_edit' => $isMine && ! $isDeleted,
            'can_delete' => $isMine && ! $isDeleted,
            'edit_url' => $viewerRole === 'admin'
                ? route('admin.chat.update', [$message->thread_id, $message])
                : route('user.chat.update', $message),
            'delete_url' => $viewerRole === 'admin'
                ? route('admin.chat.destroy', [$message->thread_id, $message])
                : route('user.chat.destroy', $message),
            'waktu' => $waktu?->format('H:i') ?? '',
            'tanggal' => $waktu?->format('d M Y') ?? '',
            'tanggal_key' => $waktu?->format('Y-m-d') ?? '',
            'lampiran' => ! $isDeleted && $message->lampiran ? [
                'nama' => $message->lampiran_nama ?: basename($message->lampiran),
                'mime' => $message->lampiran_mime,
                'is_image' => $message->isImageAttachment(),
                'url' => $viewerRole === 'admin'
                    ? route('admin.chat.attachment', $message)
                    : route('user.chat.attachment', $message),
            ] : null,
            'booking' => $booking ? [
                'id' => $booking->id,
                'kode' => $booking->kode,
                'lapangan' => $booking->lapangan?->nama ?? 'Lapangan',
                'tanggal' => $booking->tanggal?->format('d M Y') ?? '',
                'jam' => Fmt::jam($booking->jam_mulai).'–'.Fmt::jam($booking->jam_selesai),
                'status' => strtoupper($booking->status),
                'url' => $viewerRole === 'admin'
                    ? route('admin.pemesanan.index', ['tanggal' => $booking->tanggal?->toDateString()])
                    : route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]),
            ] : null,
        ];
    }

    /** Ambil payload pesan baru, pembaruan edit/hapus, dan status baca untuk initial load maupun polling. */
    public static function pollThreadPayload(
        ChatThread $thread,
        string $viewerRole,
        int $afterId = 0,
        bool $markRead = true,
        ?int $clientThreadVersion = null
    ): array {
        if ($markRead) {
            self::markAsRead($thread, $viewerRole);
        }

        $thread->refresh();

        $query = $thread->messages()->with(['sender:id,name,role', 'booking.lapangan']);

        if ($afterId > 0) {
            $rows = $query->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(self::HISTORY_LIMIT)
                ->get();
        } else {
            $rows = $query->orderByDesc('id')
                ->limit(self::HISTORY_LIMIT)
                ->get()
                ->reverse()
                ->values();
        }

        $updates = collect();
        if ($afterId > 0 && $clientThreadVersion !== null && (int) $thread->sync_version !== $clientThreadVersion) {
            $updates = $thread->messages()
                ->with(['sender:id,name,role', 'booking.lapangan'])
                ->where('id', '<=', $afterId)
                ->where(function (Builder $q) {
                    $q->whereNotNull('edited_at')
                        ->orWhereNotNull('deleted_at');
                })
                ->orderBy('id')
                ->get();
        }

        return [
            'messages' => $rows->map(fn (ChatMessage $m) => self::formatMessage($m, $viewerRole))->values()->all(),
            'updates' => $updates->map(fn (ChatMessage $m) => self::formatMessage($m, $viewerRole))->values()->all(),
            'last_id' => (int) ($thread->messages()->max('id') ?? 0),
            'thread_version' => (int) $thread->sync_version,
            'other_last_read_id' => self::otherLastReadId($thread, $viewerRole),
        ];
    }

    /** Daftar thread percakapan pelanggan untuk inbox admin. */
    public static function adminThreadList(?string $cari = null, bool $onlyUnread = false): Collection
    {
        $query = ChatThread::with([
            'user:id,name,email,phone,role',
            'latestMessage.sender:id,name',
        ])
            ->withCount([
                'messages as unread_count' => fn (Builder $q) => $q
                    ->where('sender_role', 'pelanggan')
                    ->whereNull('deleted_at')
                    ->whereNull('dibaca_at'),
            ])
            ->whereHas('user', fn (Builder $q) => $q->where('role', '!=', 'admin'));

        if ($cari !== null && trim($cari) !== '') {
            $term = '%'.trim($cari).'%';
            $query->whereHas('user', function (Builder $q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        }

        if ($onlyUnread) {
            $query->whereHas('messages', fn (Builder $q) => $q
                ->where('sender_role', 'pelanggan')
                ->whereNull('deleted_at')
                ->whereNull('dibaca_at'));
        }

        return $query
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->orderByDesc('id')
            ->get();
    }

    /** Format ringkasan satu thread untuk JSON polling sidebar admin. */
    public static function formatAdminThreadSummary(ChatThread $thread): array
    {
        $user = $thread->user;
        $latest = $thread->latestMessage;
        $waktu = ($latest?->created_at ?? $thread->last_message_at ?? $thread->created_at)?->copy()->timezone(self::DISPLAY_TZ);

        $preview = 'Belum ada pesan';
        if ($latest) {
            if ($latest->isDeleted()) {
                $preview = 'Pesan telah dihapus';
            } elseif (filled($latest->isi)) {
                $preview = Str::limit((string) $latest->isi, 55);
            } elseif ($latest->lampiran) {
                $preview = '[Lampiran: '.($latest->lampiran_nama ?: 'Berkas').']';
            }
            if ($latest->sender_role === 'admin') {
                $preview = 'Anda: '.$preview;
            }
        }

        $timeLabel = '';
        if ($waktu) {
            $today = now(self::DISPLAY_TZ)->toDateString();
            $timeLabel = $waktu->toDateString() === $today ? $waktu->format('H:i') : $waktu->format('d M');
        }

        return [
            'id' => $thread->id,
            'user_id' => $thread->user_id,
            'name' => $user?->name ?? 'Pelanggan',
            'initials' => self::initials($user?->name ?? 'P'),
            'email' => $user?->email ?? '',
            'phone' => $user?->phone ?: '-',
            'preview' => $preview,
            'time_label' => $timeLabel,
            'unread_count' => (int) ($thread->unread_count ?? 0),
            'url' => route('admin.chat.index', ['thread' => $thread->id]),
        ];
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $chars = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $chars .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $chars !== '' ? $chars : 'P';
    }

    /** Kirim file lampiran chat secara aman dari disk private. */
    public static function serveAttachment(ChatMessage $message): StreamedResponse
    {
        abort_unless(
            $message->lampiran && Storage::disk('local')->exists($message->lampiran),
            404,
            'Lampiran tidak ditemukan.'
        );

        return Storage::disk('local')->response(
            $message->lampiran,
            $message->lampiran_nama ?: basename($message->lampiran),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}
