<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiswaFace extends Model
{
    protected $table = 'siswa_faces';

    protected $fillable = [
        'nis',
        'face_descriptor',
        'face_photo',
        'no_wa_ortu',
        'registered_by',
    ];

    public function getDescriptorArrayAttribute(): array
    {
        $decoded = json_decode((string) $this->face_descriptor, true);
        return is_array($decoded) ? $decoded : [];
    }
}
