<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatThread extends Model
{
    protected $table = 'chat_threads';

    protected $fillable = ['user_id', 'last_message_at', 'sync_version'];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'sync_version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'thread_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class, 'thread_id')->latestOfMany();
    }

    /** Jumlah pesan belum dibaca untuk peran peninjau ('admin' atau 'pelanggan'). */
    public function unreadCountFor(string $viewerRole): int
    {
        return $this->messages()
            ->where('sender_role', '!=', $viewerRole)
            ->whereNull('deleted_at')
            ->whereNull('dibaca_at')
            ->count();
    }
}
