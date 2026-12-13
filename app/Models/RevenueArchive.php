<?php

namespace App\Models;

use App\Services\BookingRecapService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RevenueArchive extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_DISAHKAN = 'disahkan';

    protected $fillable = [
        'lapangan_id',
        'lapangan_nama',
        'tahun',
        'bulan',
        'periode_label',
        'status',
        'total_booking',
        'booking_berhasil',
        'booking_menunggu',
        'booking_dibatalkan',
        'total_nilai_booking',
        'total_pembayaran_diterima',
        'total_pembayaran_dp',
        'total_pembayaran_lunas',
        'sisa_tagihan',
        'nilai_dibatalkan',
        'riwayat_transaksi',
        'archived_by',
        'archived_by_name',
        'is_auto',
        'disahkan_at',
        'disahkan_by',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'total_booking' => 'integer',
            'booking_berhasil' => 'integer',
            'booking_menunggu' => 'integer',
            'booking_dibatalkan' => 'integer',
            'total_nilai_booking' => 'integer',
            'total_pembayaran_diterima' => 'integer',
            'total_pembayaran_dp' => 'integer',
            'total_pembayaran_lunas' => 'integer',
            'sisa_tagihan' => 'integer',
            'nilai_dibatalkan' => 'integer',
            'riwayat_transaksi' => 'array',
            'is_auto' => 'boolean',
            'disahkan_at' => 'datetime',
        ];
    }

    public function isLocked(): bool
    {
        return $this->status === self::STATUS_DISAHKAN;
    }

    public function namaBulan(): string
    {
        return BookingRecapService::BULAN_LABELS[$this->bulan] ?? (string) $this->bulan;
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }

    public function archivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function disahkanByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RevenueArchiveLog::class, 'revenue_archive_id')->latest('id');
    }
}
