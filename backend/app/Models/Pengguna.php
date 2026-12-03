<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengguna extends Model
{
    protected $table = 'pengguna';

    public const CREATED_AT = 'dibuat_pada';
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nama',
        'email',
        'kata_sandi',
        'peran',
        'status',
    ];

    protected $hidden = [
        'kata_sandi',
    ];

    public function kategori(): HasMany
    {
        return $this->hasMany(Kategori::class, 'id_pengguna');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_pengguna');
    }

    public function anggaran(): HasMany
    {
        return $this->hasMany(Anggaran::class, 'id_pengguna');
    }

    public function targetTabungan(): HasMany
    {
        return $this->hasMany(TargetTabungan::class, 'id_pengguna');
    }

    public function utangPiutang(): HasMany
    {
        return $this->hasMany(UtangPiutang::class, 'id_pengguna');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'id_pengguna');
    }
}
