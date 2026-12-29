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
        'wa_delay_min',
        'wa_delay_max',
        'wa_batch_limit',
        'wa_kirim_masuk',
        'wa_kirim_pulang',
    ];

    protected $casts = [
        'suara_aktif'     => 'boolean',
        'wa_enabled'      => 'boolean',
        'wa_kirim_masuk'  => 'boolean',
        'wa_kirim_pulang' => 'boolean',
        'threshold'       => 'float',
        'wa_delay_min'    => 'integer',
        'wa_delay_max'    => 'integer',
        'wa_batch_limit'  => 'integer',
    ];

    public static function current(): self
    {
        $setting = static::first();
        if (!$setting) {
            $setting = static::create([
                'jam_batas_telat'  => '07:00:00',
                'jam_mulai_pulang' => '11:00:00',
                'threshold'        => 0.50,
                'suara_aktif'      => true,
                'wa_enabled'       => false,
                'wa_provider'      => 'fonnte',
                'wa_delay_min'     => 8,
                'wa_delay_max'     => 15,
                'wa_batch_limit'   => 5,
                'wa_kirim_masuk'   => true,
                'wa_kirim_pulang'  => true,
            ]);
        }
        return $setting;
    }
}
