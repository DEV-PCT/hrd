<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahapSeleksi extends Model
{
    protected $connection = 'mysql';
    protected $table = 'tahap_seleksi';
    protected $guarded = ['id'];
    protected $casts = ['wajib' => 'boolean', 'batas_lulus' => 'float'];

    // Cara menilai tiap tahap
    const JENIS = [
        'angka' => 'Nilai angka (0–100)',
        'lulus' => 'Lulus / tidak lulus',
        'wawancara' => 'Form wawancara (aspek 1–5)',
        'disc' => 'Tes DISC (profil, informasi)',
    ];

    public function jalur()
    {
        return $this->belongsTo(JalurSeleksi::class, 'jalur_seleksi_id');
    }
}
