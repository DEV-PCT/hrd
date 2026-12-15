<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GajiPeriode extends Model
{
    protected $connection = 'mysql';
    protected $table = 'gaji_periode';
    protected $guarded = ['id'];
    protected $casts = ['dikunci_pada' => 'datetime'];

    public function slip()
    {
        return $this->hasMany(GajiSlip::class)->orderBy('nama');
    }

    public function terkunci(): bool
    {
        return $this->status === 'kunci';
    }

    public function nama(): string
    {
        return \Carbon\Carbon::create($this->tahun, $this->bulan, 1)->translatedFormat('F Y');
    }
}
