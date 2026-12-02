<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiTabungan extends Model
{
    protected $table = 'transaksi_tabungan';

    public $timestamps = false;

    protected $fillable = [
        'id_target_tabungan',
        'jenis',
        'nominal',
        'deskripsi',
        'tanggal_transaksi',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date',
    ];

    public function targetTabungan(): BelongsTo
    {
        return $this->belongsTo(TargetTabungan::class, 'id_target_tabungan');
    }
}
