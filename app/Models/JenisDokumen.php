<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Jenis dokumen pribadi pegawai (KTP, NPWP, SK, kontrak, ...) — diatur HRD di Pengaturan → Jenis Dokumen
class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';
    protected $guarded = [];
    protected $casts = ['wajib' => 'boolean', 'pakai_nomor' => 'boolean', 'pantau_berlaku' => 'boolean', 'aktif' => 'boolean'];

    public function dokumen()
    {
        return $this->hasMany(DokumenPegawai::class, 'jenis_dokumen_id');
    }

    public function scopeAktif($q)
    {
        return $q->where('aktif', true)->orderBy('urutan')->orderBy('nama');
    }
}
