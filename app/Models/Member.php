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
}
