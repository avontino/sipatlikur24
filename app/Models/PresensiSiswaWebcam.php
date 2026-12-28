<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PresensiSiswaWebcam extends Model
{
    protected $table = 'presensi_siswa_webcam';

    protected $fillable = [
        'nis',
        'nama',
        'kelas',
        'tanggal',
        'jam_masuk',
        'status_masuk',
        'jam_pulang',
        'status_pulang',
        'tahun_ajaran',
        'semester',
        'wa_status_masuk',
        'wa_status_pulang',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];
}
