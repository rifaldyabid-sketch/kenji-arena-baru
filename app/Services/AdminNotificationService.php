<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\EventRegistration;
use App\Models\Pembayaran;
use App\Models\User;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminNotificationService
{
    public static function seenAtCacheKey(User $user): string
    {
        return 'admin_notif_seen_at_'.$user->id;
    }

    public static function getSeenAtTimestamp(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        $cached = (int) Cache::get(self::seenAtCacheKey($user), 0);
        $sess = app()->bound('session') ? (int) session('admin_notif_seen_at', 0) : 0;

        return max($cached, $sess);
    }

    public static function markAsRead(?User $user): int
    {
        $ts = now()->timestamp;
        if ($user) {
            Cache::put(self::seenAtCacheKey($user), $ts, now()->addDays(30));
        }
        if (app()->bound('session')) {
            session(['admin_notif_seen_at' => $ts]);
        }

        return $ts;
    }

    /**
     * Kumpulkan notifikasi masuk secara real-time untuk Admin:
     * booking baru (menunggu maupun yang baru terkonfirmasi/terbayar dan belum ditandai dibaca),
     * pembayaran menunggu, pendaftar event menunggu, dan pesan chat belum dibaca.
     *
     * @return array{counts: array{total: int, booking: int, pembayaran: int, event: int, chat: int, unread_confirmed: int}, lapangan_counts: array<int|string, int>, items: array<int, array<string, mixed>>, latest_key: string}
     */
    public static function summary(int $limit = 12, ?User $user = null): array
    {
        $counts = [
            'booking' => 0,
            'pembayaran' => 0,
            'event' => 0,
            'chat' => 0,
            'unread_confirmed' => 0,
        ];

        $items = [];
        $lapanganScopeId = ($user && $user->isOperationalAdmin()) ? ($user->assignedLapanganId() ?? -1) : null;
        $allowNonFieldMenus = ! ($user && $user->isOperationalAdmin());
        $seenAtTs = self::getSeenAtTimestamp($user);
        $confirmedCutoff = $seenAtTs > 0
            ? Carbon::createFromTimestamp($seenAtTs, config('app.timezone'))
            : now()->subDays(7);

        if (Schema::hasTable('bookings')) {
            BookingService::expirePendingBookings(null, false);

            $pendingBookingsQuery = Booking::whereNull('langganan_id')
                ->where('status', 'menunggu')
                ->when($lapanganScopeId !== null, fn ($q) => $q->where('lapangan_id', $lapanganScopeId));

            $pendingCount = (int) (clone $pendingBookingsQuery)->count();

            // Booking baru yang langsung terbayar DP/Lunas (otomatis Booked/dikonfirmasi) tetap memunculkan notifikasi
            // sampai admin menandainya sudah dibaca agar lonceng notifikasi selalu terupdate setiap ada booking masuk.
            $confirmedUnreadQuery = Booking::whereNull('langganan_id')
                ->where('status', 'dikonfirmasi')
                ->where('updated_at', '>', $confirmedCutoff)
                ->when($lapanganScopeId !== null, fn ($q) => $q->where('lapangan_id', $lapanganScopeId));

            $confirmedUnreadCount = (int) (clone $confirmedUnreadQuery)->count();

            $counts['booking'] = $pendingCount + $confirmedUnreadCount;
            $counts['unread_confirmed'] = $confirmedUnreadCount;

            $pendingBookings = (clone $pendingBookingsQuery)
                ->with('lapangan:id,nama')
                ->latest('updated_at')
                ->limit(6)
                ->get();

            foreach ($pendingBookings as $booking) {
                $lapangan = $booking->lapangan?->nama ?? 'Lapangan';
                $jam = sprintf('%02d:00–%02d:00', $booking->jam_mulai, $booking->jam_selesai);
                $items[] = [
                    'key' => 'booking-'.$booking->id.'-menunggu',
                    'type' => 'booking',
                    'label' => 'Booking',
                    'title' => 'Booking baru '.$booking->kode,
                    'subtitle' => "{$booking->nama_pelanggan} • {$lapangan} ({$jam})",
                    'time_ago' => $booking->created_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $booking->updated_at?->timestamp ?? $booking->created_at?->timestamp ?? 0,
                    'url' => route('admin.pemesanan.index', ['lapangan_id' => $booking->lapangan_id, 'status_bayar' => 'menunggu']),
                ];
            }

            $confirmedUnreadBookings = (clone $confirmedUnreadQuery)
                ->with('lapangan:id,nama')
                ->latest('updated_at')
                ->limit(6)
                ->get();

            foreach ($confirmedUnreadBookings as $booking) {
                $lapangan = $booking->lapangan?->nama ?? 'Lapangan';
                $jam = sprintf('%02d:00–%02d:00', $booking->jam_mulai, $booking->jam_selesai);
                $payLabel = $booking->payment_status ?: 'BOOKED';
                $items[] = [
                    'key' => 'booking-'.$booking->id.'-dikonfirmasi-'.strtolower((string) $payLabel),
                    'type' => 'confirmed',
                    'label' => 'Booked',
                    'title' => 'Booking '.$booking->kode.' ('.$payLabel.')',
                    'subtitle' => "{$booking->nama_pelanggan} • {$lapangan} ({$jam})",
                    'time_ago' => $booking->updated_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $booking->updated_at?->timestamp ?? $booking->created_at?->timestamp ?? 0,
                    'url' => route('admin.pemesanan.index', ['lapangan_id' => $booking->lapangan_id]),
                ];
            }
        }

        if (Schema::hasTable('pembayarans')) {
            $payQuery = Pembayaran::where('status', 'menunggu')
                ->whereHas('booking', fn ($q) => $q
                    ->whereNull('langganan_id')
                    ->when($lapanganScopeId !== null, fn ($lq) => $lq->where('lapangan_id', $lapanganScopeId)));

            $counts['pembayaran'] = (int) (clone $payQuery)->count();

            $pembayarans = (clone $payQuery)
                ->with('booking:id,kode,nama_pelanggan,langganan_id,lapangan_id')
                ->latest()
                ->limit(5)
                ->get();

            foreach ($pembayarans as $bayar) {
                $nama = $bayar->booking?->nama_pelanggan ?? 'Pelanggan';
                $kode = $bayar->booking?->kode ?? '#'.$bayar->booking_id;
                $items[] = [
                    'key' => 'pembayaran-'.$bayar->id,
                    'type' => 'pembayaran',
                    'label' => 'Pembayaran',
                    'title' => 'Bukti bayar '.$kode,
                    'subtitle' => $nama.' • '.Fmt::rupiah($bayar->jumlah).' ('.$bayar->labelMetode().')',
                    'time_ago' => $bayar->created_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $bayar->created_at?->timestamp ?? 0,
                    'url' => route('admin.pemesanan.index', ['lapangan_id' => $bayar->booking?->lapangan_id, 'status_bayar' => 'menunggu']),
                ];
            }
        }

        if ($allowNonFieldMenus && Schema::hasTable('event_registrations') && Schema::hasTable('events')) {
            $counts['event'] = EventRegistration::where('status', 'menunggu')->count();

            $registrations = EventRegistration::with('event:id,judul,slug')
                ->where('status', 'menunggu')
                ->latest()
                ->limit(5)
                ->get();

            foreach ($registrations as $reg) {
                if (! $reg->event) {
                    continue;
                }
                $items[] = [
                    'key' => 'event-'.$reg->id,
                    'type' => 'event',
                    'label' => 'Event',
                    'title' => 'Pendaftar tim '.$reg->nama_tim,
                    'subtitle' => $reg->event->judul.' • '.$reg->nama_kapten,
                    'time_ago' => $reg->created_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $reg->created_at?->timestamp ?? 0,
                    'url' => route('admin.event.show', $reg->event),
                ];
            }
        }

        if ($allowNonFieldMenus && Schema::hasTable('chat_threads') && Schema::hasTable('chat_messages')) {
            $counts['chat'] = ChatMessage::where('sender_role', 'pelanggan')
                ->whereNull('dibaca_at')
                ->whereNull('deleted_at')
                ->count();

            if ($counts['chat'] > 0) {
                $threads = ChatThread::with([
                    'user:id,name',
                    'messages' => fn ($q) => $q
                        ->where('sender_role', 'pelanggan')
                        ->whereNull('dibaca_at')
                        ->whereNull('deleted_at')
                        ->latest('id'),
                ])
                    ->whereHas('messages', fn ($q) => $q
                        ->where('sender_role', 'pelanggan')
                        ->whereNull('dibaca_at')
                        ->whereNull('deleted_at'))
                    ->latest('last_message_at')
                    ->limit(5)
                    ->get();

                foreach ($threads as $thread) {
                    $latestMsg = $thread->messages->first();
                    if (! $latestMsg) {
                        continue;
                    }
                    $unreadThread = $thread->messages->count();
                    $preview = $latestMsg->body
                        ? Str::limit($latestMsg->body, 55)
                        : ($latestMsg->attachment_name ? 'Mengirim lampiran: '.$latestMsg->attachment_name : 'Pesan baru');

                    $items[] = [
                        'key' => 'chat-'.$latestMsg->id,
                        'type' => 'chat',
                        'label' => $unreadThread > 1 ? "Chat ({$unreadThread})" : 'Chat',
                        'title' => 'Pesan dari '.($thread->user?->name ?? 'Pelanggan'),
                        'subtitle' => $preview,
                        'time_ago' => $latestMsg->created_at?->diffForHumans() ?? 'Baru saja',
                        'timestamp' => $latestMsg->created_at?->timestamp ?? 0,
                        'url' => route('admin.chat.index', ['thread' => $thread->id]),
                    ];
                }
            }
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);
        $items = array_slice($items, 0, $limit);

        $total = $counts['booking'] + $counts['pembayaran'] + $counts['event'] + $counts['chat'];
        $counts['total'] = $total;

        $lapanganCounts = [];
        if (Schema::hasTable('bookings')) {
            $lapanganCounts = Booking::whereNull('langganan_id')
                ->whereIn('status', ['menunggu', 'dikonfirmasi'])
                ->when($lapanganScopeId !== null, fn ($q) => $q->where('lapangan_id', $lapanganScopeId))
                ->selectRaw('lapangan_id, COUNT(*) as total')
                ->groupBy('lapangan_id')
                ->pluck('total', 'lapangan_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        return [
            'counts' => $counts,
            'lapangan_counts' => $lapanganCounts,
            'items' => $items,
            'latest_key' => $items[0]['key'] ?? '',
        ];
    }
}
