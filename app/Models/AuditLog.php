<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'activity_type',
        'description',
        'status',
        'is_alert',
        'ip_address',
        'device_info',
        'created_at',
    ];

    protected $casts = [
        'is_alert' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
