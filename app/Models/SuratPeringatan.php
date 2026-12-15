<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Surat Teguran & SP1–SP3. Berjenjang: pelanggaran baru selama surat masih berlaku → naik ke jenjang berikutnya.
class SuratPeringatan extends Model
{
    protected $table = 'surat_peringatan';
    protected $guarded = ['id'];
    protected $casts = ['tanggal' => 'date', 'berlaku_sampai' => 'date', 'diputuskan_pada' => 'datetime', 'dibaca_pada' => 'datetime'];

    const JENIS = ['teguran' => 'Surat Teguran', 'sp1' => 'Surat Peringatan I', 'sp2' => 'Surat Peringatan II', 'sp3' => 'Surat Peringatan III'];
    const SINGKAT = ['teguran' => 'Teguran', 'sp1' => 'SP1', 'sp2' => 'SP2', 'sp3' => 'SP3'];
    const STATUS = ['usulan' => ['Diperiksa HRD', 'warning'], 'menunggu_rektor' => ['Menunggu Rektor', 'info'], 'terbit' => ['Terbit', 'danger'],
        'ditolak' => ['Ditolak', 'secondary'], 'dibatalkan' => ['Dibatalkan', 'secondary']];
    // Teguran & SP1 cukup ditandatangani HRD; SP2 & SP3 butuh persetujuan Rektor
    const BUTUH_REKTOR = ['sp2', 'sp3'];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function berlaku(): bool
    {
        return $this->status === 'terbit' && (!$this->berlaku_sampai || $this->berlaku_sampai->gte(today()));
    }

    public function label(): string
    {
        return $this->status === 'terbit' ? ($this->berlaku() ? 'Berlaku' : 'Kedaluwarsa') : self::STATUS[$this->status][0];
    }

    public function warna(): string
    {
        return $this->status === 'terbit' ? ($this->berlaku() ? 'danger' : 'secondary') : self::STATUS[$this->status][1];
    }

    // Surat yang masih berlaku milik orang ini (semua akun dengan NIP sama)
    public static function aktifUntuk($staffIds)
    {
        return static::whereIn('staff_id', $staffIds)->where('status', 'terbit')
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', today()))->orderByDesc('tanggal');
    }

    // Jenjang yang disarankan: satu tingkat di atas surat tertinggi yang masih berlaku
    public static function saranJenis($staffIds): string
    {
        $urut = array_keys(self::JENIS);
        $tertinggi = static::aktifUntuk($staffIds)->pluck('jenis')->map(fn ($j) => array_search($j, $urut))->max();
        return $tertinggi === null ? 'teguran' : $urut[min($tertinggi + 1, 3)];
    }

    public static function masaBulan(): int
    {
        return (int) Pengaturan::nilai('sp_masa_berlaku', '6');
    }

    public static function nomorBaru(string $jenis): string
    {
        $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month];
        $urut = static::whereYear('tanggal', now()->year)->whereNotNull('nomor')->count() + 1;
        return sprintf('%03d/%s/HRD-ITB-PCT/%s/%d', $urut, strtoupper(self::SINGKAT[$jenis]), $romawi, now()->year);
    }

    public static function kodeBaru(): string
    {
        return Str::lower(Str::random(24));
    }
}
