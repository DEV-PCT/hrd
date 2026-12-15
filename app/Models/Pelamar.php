<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pelamar extends Model
{
    protected $connection = 'mysql';
    protected $table = 'pelamar';
    protected $guarded = ['id'];
    protected $casts = ['tanggal_lahir' => 'date', 'diputuskan_pada' => 'datetime', 'nilai_akhir' => 'float', 'ipk' => 'float'];

    const STATUS = ['Baru', 'Proses', 'Cadangan', 'Diusulkan', 'Diterima', 'Tidak Lolos', 'Ditolak', 'Mundur'];
    const WARNA = ['Baru' => 'info', 'Proses' => 'primary', 'Cadangan' => 'secondary', 'Diusulkan' => 'warning',
        'Diterima' => 'success', 'Tidak Lolos' => 'danger', 'Ditolak' => 'danger', 'Mundur' => 'dark'];
    const PENDIDIKAN = ['SMA/SMK', 'D3', 'D4', 'S1', 'S2', 'S3'];
    const SELESAI = ['Diterima', 'Tidak Lolos', 'Ditolak', 'Mundur'];

    public function lowongan()
    {
        return $this->belongsTo(Lowongan::class);
    }

    public function tahap()
    {
        return $this->belongsTo(LowonganTahap::class, 'lowongan_tahap_id');
    }

    public function berkas()
    {
        return $this->hasMany(PelamarBerkas::class);
    }

    public function penerimaan()
    {
        return $this->hasOne(PenerimaanPegawai::class);
    }

    public function nilai()
    {
        return $this->hasMany(PelamarNilai::class);
    }

    public static function kodeBaru(): string
    {
        do { $k = 'R' . now()->format('ymd') . '-' . Str::upper(Str::random(6)); } while (static::where('kode', $k)->exists());
        return $k;
    }

    public function selesai(): bool
    {
        return in_array($this->status, self::SELESAI, true);
    }

    // Nilai akhir berbobot dari tahap yang sudah dinilai (bobot > 0); null bila belum ada
    public function hitungNilaiAkhir(): ?float
    {
        $n = $this->nilai()->with('tahap')->get()->filter(fn ($x) => $x->sudahDinilai() && $x->tahap->bobot > 0 && $x->nilai !== null);
        $bobot = $n->sum(fn ($x) => $x->tahap->bobot);
        return $bobot ? round($n->sum(fn ($x) => $x->nilai * $x->tahap->bobot) / $bobot, 2) : null;
    }

    public function profilDisc(): ?string
    {
        return $this->nilai->firstWhere(fn ($x) => $x->disc)?->disc;
    }
}
