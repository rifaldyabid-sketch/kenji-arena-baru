<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $table = 'chat_messages';

    protected $fillable = [
        'thread_id',
        'sender_id',
        'sender_role',
        'booking_id',
        'isi',
        'lampiran',
        'lampiran_nama',
        'lampiran_mime',
        'dibaca_at',
        'edited_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_at' => 'datetime',
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function isImageAttachment(): bool
    {
        return str_starts_with((string) $this->lampiran_mime, 'image/');
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null && $this->deleted_at === null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
