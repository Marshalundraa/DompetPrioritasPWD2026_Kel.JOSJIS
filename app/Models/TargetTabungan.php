<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TargetTabungan extends Model
{
    protected $table = 'target_tabungan';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = null;

    protected $fillable = [
        'id_pengguna',
        'nama_target',
        'jumlah_target',
        'jumlah_terkumpul',
        'tanggal_target',
    ];

    protected $casts = [
        'jumlah_target' => 'decimal:2',
        'jumlah_terkumpul' => 'decimal:2',
        'tanggal_target' => 'date',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function transaksiTabungan(): HasMany
    {
        return $this->hasMany(TransaksiTabungan::class, 'id_target_tabungan');
    }
}
