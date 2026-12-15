<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LowonganTahap extends Model
{
    protected $connection = 'mysql';
    protected $table = 'lowongan_tahap';
    protected $guarded = ['id'];
    protected $casts = ['wajib' => 'boolean', 'batas_lulus' => 'float'];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class);
    }
}
