<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanAplikasi extends Model
{
    protected $table = 'pengaturan_aplikasi';

    public const CREATED_AT = null;
    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'kunci',
        'nilai',
        'grup',
        'label',
        'tipe',
        'deskripsi',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = static::where('kunci', $key)->first();

        return $row ? $row->nilai : $default;
    }

    public static function getBool(string $key, bool $default = false): bool
    {
        $value = static::getValue($key);
        if ($value === null) {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }
}
