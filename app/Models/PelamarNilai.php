<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PelamarNilai extends Model
{
    protected $connection = 'mysql';
    protected $table = 'pelamar_nilai';
    protected $guarded = ['id'];
    protected $casts = ['jadwal' => 'datetime', 'dinilai_pada' => 'datetime', 'rincian' => 'array', 'nilai' => 'float'];

    // Aspek form wawancara / microteaching (skala 1–5 → nilai 0–100)
    const ASPEK = ['kompetensi' => 'Kompetensi bidang', 'komunikasi' => 'Komunikasi', 'sikap' => 'Sikap & etika', 'motivasi' => 'Motivasi', 'budaya' => 'Kecocokan budaya'];

    public function tahap()
    {
        return $this->belongsTo(LowonganTahap::class, 'lowongan_tahap_id');
    }

    public function sudahDinilai(): bool
    {
        return $this->dinilai_pada !== null;
    }

    // null = belum dinilai; true/false = memenuhi syarat tahap
    public function lulus(): ?bool
    {
        if (!$this->sudahDinilai()) return null;
        $t = $this->tahap;
        return match ($t->jenis_nilai) {
            'lulus' => $this->hasil === 'lulus',
            'disc' => true,     // informasi, bukan penentu lulus
            default => $t->batas_lulus === null || $this->nilai >= $t->batas_lulus,
        };
    }
}
