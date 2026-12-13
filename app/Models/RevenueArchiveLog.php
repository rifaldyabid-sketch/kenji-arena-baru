<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueArchiveLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'revenue_archive_id',
        'user_id',
        'user_name',
        'aksi',
        'deskripsi',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(RevenueArchive::class, 'revenue_archive_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
