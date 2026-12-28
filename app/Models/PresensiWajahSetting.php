<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresensiWajahSetting extends Model
{
    protected $table = 'presensi_wajah_settings';

    protected $fillable = [
        'jam_batas_telat',
        'jam_mulai_pulang',
        'threshold',
        'suara_aktif',
        'wa_enabled',
        'wa_provider',
        'wa_api_token',
    ];

    protected $casts = [
        'suara_aktif' => 'boolean',
        'wa_enabled' => 'boolean',
        'threshold' => 'float',
    ];

    public static function current(): self
    {
        $setting = static::first();
        if (!$setting) {
            $setting = static::create([
                'jam_batas_telat' => '07:00:00',
                'jam_mulai_pulang' => '11:00:00',
                'threshold' => 0.50,
                'suara_aktif' => true,
                'wa_enabled' => false,
            ]);
        }
        return $setting;
    }
}
