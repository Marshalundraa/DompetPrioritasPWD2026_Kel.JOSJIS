<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranUtangPiutang extends Model
{
    protected $table = 'pembayaran_utang_piutang';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_utang_piutang',
        'nominal',
        'tanggal_bayar',
        'catatan',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tanggal_bayar' => 'date',
    ];

    public function utangPiutang(): BelongsTo
    {
        return $this->belongsTo(UtangPiutang::class, 'id_utang_piutang');
    }
}
