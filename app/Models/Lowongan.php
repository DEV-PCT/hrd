<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Lowongan extends Model
{
    protected $connection = 'mysql';
    protected $table = 'lowongan';
    protected $guarded = ['id'];
    protected $casts = ['berkas_wajib' => 'array', 'buka' => 'date', 'tutup' => 'date'];

    const STATUS = ['draf' => 'Draf', 'buka' => 'Dibuka', 'tutup' => 'Ditutup', 'selesai' => 'Selesai'];
    // Sesuai Form Proses Lamaran Kerja (SOP). Akhiran "(opsional)" = boleh tidak diunggah.
    const BERKAS_BAWAAN = ['Surat lamaran kerja', 'Riwayat hidup (CV)', 'Pas foto warna', 'Ijazah terakhir (legalisir)', 'Transkrip nilai', 'KTP',
        'SKCK', 'Sertifikat pendukung (opsional)'];

    public static function berkasOpsional(string $nama): bool
    {
        return str_ends_with(mb_strtolower(trim($nama)), '(opsional)');
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function tahap()
    {
        return $this->hasMany(LowonganTahap::class)->orderBy('urutan')->orderBy('id');
    }

    public function pelamar()
    {
        return $this->hasMany(Pelamar::class);
    }

    public function permintaan()
    {
        return $this->belongsTo(PermintaanPegawai::class, 'permintaan_pegawai_id');
    }

    public function jalur()
    {
        return $this->belongsTo(JalurSeleksi::class, 'jalur_seleksi_id');
    }

    // Lowongan yang tampil & bisa dilamar di halaman karier publik
    public function scopeTerbuka($q)
    {
        return $q->where('status', 'buka')
            ->where(fn ($w) => $w->whereNull('buka')->orWhere('buka', '<=', today()))
            ->where(fn ($w) => $w->whereNull('tutup')->orWhere('tutup', '>=', today()));
    }

    public function bisaDilamar(): bool
    {
        return $this->status === 'buka' && (!$this->buka || $this->buka->lte(today())) && (!$this->tutup || $this->tutup->gte(today()));
    }

    public static function kodeBaru(): string
    {
        do { $k = 'L' . now()->format('y') . Str::upper(Str::random(5)); } while (static::where('kode', $k)->exists());
        return $k;
    }

    // Salin tahap master jalur ke lowongan (bisa disesuaikan per lowongan)
    public function salinTahap(JalurSeleksi $jalur): void
    {
        foreach ($jalur->tahap as $t) {
            $this->tahap()->create($t->only(['nama', 'jenis_nilai', 'batas_lulus', 'bobot', 'penilai', 'wajib', 'urutan']));
        }
    }
}
