<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Master gaji per orang (NIP): diisi sekali, berlaku tiap bulan sampai diubah
class GajiPegawai extends Model
{
    protected $connection = 'mysql';
    protected $table = 'gaji_pegawai';
    protected $guarded = ['id'];
    protected $casts = ['ikut_bpjs' => 'boolean', 'aktif' => 'boolean'];

    const PTKP = ['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];
}
