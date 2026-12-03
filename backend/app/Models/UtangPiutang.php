<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UtangPiutang extends Model
{
    protected $table = 'utang_piutang';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'id_pengguna',
        'jenis',
        'pihak',
        'nominal',
        'jumlah_terbayar',
        'tanggal_mulai',
        'tanggal_jatuh_tempo',
        'status',
        'deskripsi',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'jumlah_terbayar' => 'decimal:2',
        'tanggal_mulai' => 'date',
        'tanggal_jatuh_tempo' => 'date',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranUtangPiutang::class, 'id_utang_piutang')->orderByDesc('tanggal_bayar')->orderByDesc('id');
    }
}
