<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GajiSlip extends Model
{
    protected $connection = 'mysql';
    protected $table = 'gaji_slip';
    protected $guarded = ['id'];
    protected $casts = ['isian' => 'array', 'pendapatan' => 'array', 'potongan' => 'array'];

    public function periode()
    {
        return $this->belongsTo(GajiPeriode::class, 'gaji_periode_id');
    }

    public static function rp(?int $n): string
    {
        return $n ? 'Rp' . number_format($n, 0, ',', '.') . ',00' : '-';
    }
}
