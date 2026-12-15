<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Jalur seleksi rekrutmen (mis. Jalur Dosen, Jalur Tendik) berisi tahap-tahap tes yang diatur HRD
class JalurSeleksi extends Model
{
    protected $connection = 'mysql';
    protected $table = 'jalur_seleksi';
    protected $guarded = ['id'];
    protected $casts = ['aktif' => 'boolean'];

    const KATEGORI = ['dosen' => 'Dosen', 'tendik' => 'Tendik'];

    public function tahap()
    {
        return $this->hasMany(TahapSeleksi::class)->orderBy('urutan')->orderBy('id');
    }
}
