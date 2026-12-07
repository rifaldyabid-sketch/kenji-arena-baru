<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class CustomerNotificationService
{
    /**
     * Kumpulkan notifikasi status booking (khususnya saat booking dikonfirmasi admin) untuk pengguna.
     *
     * @return array{unread_count: int, unread_booking: int, chat_unread: int, items: array<int, array<string, mixed>>}
     */
    public static function summary(User $user, int $seenAt = 0, int $limit = 10): array
    {
        $items = [];
        $unreadBooking = 0;

        if (Schema::hasTable('bookings')) {
            $bookings = BookingService::bookingsForUser($user);

            foreach ($bookings as $booking) {
                /** @var Booking $booking */
                if (! in_array($booking->status, ['dikonfirmasi', 'selesai', 'ditolak'], true)) {
                    continue;
                }

                $updatedTs = $booking->updated_at?->timestamp ?? $booking->created_at?->timestamp ?? 0;
                $isUnread = $updatedTs > $seenAt;

                if ($isUnread) {
                    $unreadBooking++;
                }

                $lapangan = $booking->lapangan?->nama ?? 'Lapangan';
                $tanggal = $booking->tanggal?->format('d M Y') ?? '-';
                $jam = sprintf('%02d:00–%02d:00', $booking->jam_mulai, $booking->jam_selesai);

                if ($booking->status === 'dikonfirmasi') {
                    $title = 'Booking Dikonfirmasi — '.$booking->kode;
                    $subtitle = "{$lapangan} ({$tanggal}, {$jam}) telah dikonfirmasi admin.";
                    $label = 'Dikonfirmasi';
                    $type = 'confirmed';
                } elseif ($booking->status === 'selesai') {
                    $title = 'Booking Selesai — '.$booking->kode;
                    $subtitle = "{$lapangan} ({$tanggal}, {$jam}) telah selesai.";
                    $label = 'Selesai';
                    $type = 'selesai';
                } else {
                    $alasan = $booking->catatan_admin ? ' Alasan: '.$booking->catatan_admin : '';
                    $title = 'Booking Ditolak — '.$booking->kode;
                    $subtitle = "{$lapangan} ({$tanggal}, {$jam}).{$alasan}";
                    $label = 'Ditolak';
                    $type = 'ditolak';
                }

                $items[] = [
                    'key' => 'cust-booking-'.$booking->id.'-'.$booking->status.'-'.$updatedTs,
                    'type' => $type,
                    'label' => $label,
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'time_ago' => $booking->updated_at?->diffForHumans() ?? 'Baru saja',
                    'timestamp' => $updatedTs,
                    'is_unread' => $isUnread,
                    'url' => route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]),
                ];
            }
        }

        usort($items, fn (array $a, array $b) => $b['timestamp'] <=> $a['timestamp']);
        $items = array_slice($items, 0, $limit);

        $chatUnread = 0;
        if (Schema::hasTable('chat_threads') && Schema::hasTable('chat_messages')) {
            $chatUnread = ChatService::unreadCountForUser($user);
        }

        return [
            'unread_count' => $unreadBooking,
            'unread_booking' => $unreadBooking,
            'chat_unread' => $chatUnread,
            'items' => $items,
        ];
    }
}
