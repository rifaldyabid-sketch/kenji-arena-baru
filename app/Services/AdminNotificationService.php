<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\EventRegistration;
use App\Models\Pembayaran;
use App\Support\Fmt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminNotificationService
{
    /**
     * Kumpulkan notifikasi masuk secara real-time untuk Admin:
     * booking menunggu, pembayaran menunggu, pendaftar event menunggu, dan pesan chat belum dibaca.
     *
     * @return array{counts: array{total: int, booking: int, pembayaran: int, event: int, chat: int}, items: array<int, array<string, mixed>>, latest_key: string}
     */
    public static function summary(int $limit = 12): array
    {
        $counts = [
            'booking' => 0,
            'pembayaran' => 0,
            'member' => 0,
            'event' => 0,
            'chat' => 0,
        ];

        $items = [];

        if (Schema::hasTable('bookings')) {
            $counts['booking'] = Booking::whereNull('langganan_id')->where('status', 'menunggu')->count();

            $bookings = Booking::with('lapangan:id,nama')
                ->whereNull('langganan_id')
                ->where('status', 'menunggu')
                ->latest()
                ->limit(5)
                ->get();

            foreach ($bookings as $booking) {
                $lapangan = $booking->lapangan?->nama ?? 'Lapangan';
                $jam = sprintf('%02d:00–%02d:00', $booking->jam_mulai, $booking->jam_selesai);
                $items[] = [
                    'key' => 'booking-'.$booking->id,
                    'type' => 'booking',
                    'label' => 'Booking',
                    'title' => 'Booking baru '.$booking->kode,
                    'subtitle' => "{$booking->nama_pelanggan} • {$lapangan} ({$jam})",
                    'time_ago' => $booking->created_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $booking->created_at?->timestamp ?? 0,
                    'url' => route('admin.pemesanan.index', ['status' => 'menunggu']),
                ];
            }
        }

        if (Schema::hasTable('pembayarans')) {
            $counts['pembayaran'] = Pembayaran::where('status', 'menunggu')
                ->whereHas('booking', fn ($q) => $q->whereNull('langganan_id'))
                ->count();

            $pembayarans = Pembayaran::with('booking:id,kode,nama_pelanggan,langganan_id')
                ->where('status', 'menunggu')
                ->whereHas('booking', fn ($q) => $q->whereNull('langganan_id'))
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
                    'url' => route('admin.pemesanan.index', ['tab' => 'pembayaran', 'status_bayar' => 'menunggu']),
                ];
            }

            // Notifikasi pembayaran member masuk khusus ke menu Member
            $counts['member'] = Pembayaran::where('status', 'menunggu')
                ->whereHas('booking', fn ($q) => $q->whereNotNull('langganan_id'))
                ->count();

            $memberPays = Pembayaran::with('booking.langganan:id,kode')
                ->where('status', 'menunggu')
                ->whereHas('booking', fn ($q) => $q->whereNotNull('langganan_id'))
                ->latest()
                ->limit(5)
                ->get();

            foreach ($memberPays as $mp) {
                $nama = $mp->booking?->nama_pelanggan ?? 'Member';
                $kodeLg = $mp->booking?->langganan?->kode ?? $mp->booking?->kode ?? '#'.$mp->booking_id;
                $items[] = [
                    'key' => 'member-pay-'.$mp->id,
                    'type' => 'event',
                    'label' => 'Member',
                    'title' => 'Pendaftaran Member '.$kodeLg,
                    'subtitle' => $nama.' • '.Fmt::rupiah($mp->jumlah).' ('.$mp->labelMetode().')',
                    'time_ago' => $mp->created_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $mp->created_at?->timestamp ?? 0,
                    'url' => route('admin.pelanggan.index'),
                ];
            }
        }

        if (Schema::hasTable('event_registrations') && Schema::hasTable('events')) {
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

        if (Schema::hasTable('chat_threads') && Schema::hasTable('chat_messages')) {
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

        $total = $counts['booking'] + $counts['pembayaran'] + $counts['member'] + $counts['event'] + $counts['chat'];
        $counts['total'] = $total;

        return [
            'counts' => $counts,
            'items' => $items,
            'latest_key' => $items[0]['key'] ?? '',
        ];
    }
}
