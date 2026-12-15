<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Formulir Permintaan Pegawai (FM/04/INSTITUT/HRD/05-005). Alur SOP: pemohon (Kaprodi/Koordinator) → Rektor → HRD membuka lowongan.
class PermintaanPegawai extends Model
{
    protected $connection = 'mysql';
    protected $table = 'permintaan_pegawai';
    protected $guarded = ['id'];
    protected $casts = ['tgl_mulai' => 'date', 'diputuskan_pada' => 'datetime'];

    const JENIS = ['penggantian' => 'Penggantian tenaga kerja', 'penambahan' => 'Penambahan tenaga kerja', 'headhunter' => 'Headhunter'];
    const STATUS_KEPEGAWAIAN = ['tetap' => 'Tetap', 'kontrak' => 'Kontrak'];
    const LEVEL = ['staf' => 'Staf', 'supervisor' => 'Supervisor', 'manager' => 'Manager'];
    const WARNA = ['Diajukan' => 'warning', 'Disetujui' => 'success', 'Ditolak' => 'danger', 'Diproses' => 'primary', 'Dibatalkan' => 'secondary'];

    public function lowongan()
    {
        return $this->hasMany(Lowongan::class);
    }

    // Yang boleh mengajukan: HRD, Rektor/Warek, dan pegawai yang punya bawahan (Kaprodi / Koordinator Divisi)
    public static function bolehAjukan($staffIds, bool $admin): bool
    {
        return $admin || Pejabat::peranDari($staffIds)->intersect(['rektor', 'warek1', 'warek2'])->isNotEmpty()
            || Staff::whereIn('atasan_id', $staffIds)->where('aktif', true)->exists();
    }

    public static function kodeBaru(): string
    {
        $awal = 'PP' . now()->format('ym');
        $n = (int) substr((string) static::where('kode', 'like', "$awal%")->max('kode'), -3);
        return $awal . str_pad($n + 1, 3, '0', STR_PAD_LEFT);
    }

    public function usia(): ?string
    {
        if (!$this->usia_min && !$this->usia_max) return null;
        return trim(($this->usia_min ?: '…') . ' s/d ' . ($this->usia_max ?: '…')) . ' tahun';
    }
}
