<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    protected $table = 'events';

    protected $fillable = [
        'judul',
        'slug',
        'kategori',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'batas_daftar',
        'biaya_daftar',
        'total_hadiah',
        'kuota_tim',
        'deskripsi',
        'aturan',
        'poster',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'batas_daftar' => 'date',
            'biaya_daftar' => 'integer',
            'kuota_tim' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'event_id');
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->whereIn('status', ['menunggu', 'diterima']);
    }

    public function scopePublik(Builder $query): Builder
    {
        return $query->where('status', '!=', 'draf');
    }

    public function posterUrl(): ?string
    {
        return $this->poster ? Storage::disk('public')->url($this->poster) : null;
    }

    public function jumlahTerdaftar(): int
    {
        if (isset($this->active_registrations_count)) {
            return (int) $this->active_registrations_count;
        }

        return $this->activeRegistrations()->count();
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota_tim - $this->jumlahTerdaftar());
    }

    public function persenTerisi(): int
    {
        if ($this->kuota_tim <= 0) {
            return 100;
        }

        return min(100, (int) round($this->jumlahTerdaftar() / $this->kuota_tim * 100));
    }

    public function batasDaftarLewat(): bool
    {
        return $this->batas_daftar !== null && now()->startOfDay()->gt($this->batas_daftar);
    }

    public function bisaDidaftar(): bool
    {
        return $this->status === 'buka'
            && ! $this->batasDaftarLewat()
            && $this->sisaKuota() > 0;
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'draf' => 'Draf',
            'buka' => $this->sisaKuota() <= 0
                ? 'Kuota Penuh'
                : ($this->batasDaftarLewat() ? 'Pendaftaran Ditutup' : 'Pendaftaran Dibuka'),
            'tutup' => 'Pendaftaran Ditutup',
            'selesai' => 'Selesai',
            default => ucfirst($this->status),
        };
    }

    public function tanggalPelaksanaanLabel(): string
    {
        $mulai = $this->tanggal_mulai?->format('d M Y') ?? '-';
        if ($this->tanggal_selesai && $this->tanggal_selesai->ne($this->tanggal_mulai)) {
            return $mulai.' – '.$this->tanggal_selesai->format('d M Y');
        }

        return $mulai;
    }
}
