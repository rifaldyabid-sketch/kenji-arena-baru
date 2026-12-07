<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    protected $table = 'members';

    protected $fillable = ['nama', 'no_hp', 'status', 'saldo_deposit'];

    public function deposits()
    {
        return $this->hasMany(DepositTransaction::class);
    }

    public function langganan()
    {
        return $this->hasMany(Langganan::class);
    }

    public function langgananAktif()
    {
        return $this->hasOne(Langganan::class)
            ->where('status', 'aktif')
            ->whereDate('berakhir', '>=', now()->toDateString())
            ->latest('berakhir');
    }

    public function langgananTerbaru()
    {
        return $this->hasOne(Langganan::class)->latest('berakhir')->latest('id');
    }
}
