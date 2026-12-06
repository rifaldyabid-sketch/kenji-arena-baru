<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepositTransaction extends Model
{
    protected $table = 'deposit_transactions';

    protected $fillable = ['member_id', 'jenis', 'jumlah', 'saldo_sesudah', 'keterangan', 'created_by'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
