<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Pasca-lulus seleksi: SPK/SK dan checklist orientasi pegawai baru sesuai SOP Seleksi Rekrutmen (langkah 9–13)
class PenerimaanPegawai extends Model
{
    protected $connection = 'mysql';
    protected $table = 'penerimaan_pegawai';
    protected $guarded = ['id'];
    protected $casts = ['tgl_mulai' => 'date', 'tgl_selesai' => 'date', 'tgl_spk' => 'date', 'tgl_sk' => 'date', 'langkah' => 'array'];

    // Masa percobaan 3 bulan (Peraturan Kekaryawanan Pasal 1 angka 5)
    const HUBUNGAN = ['percobaan' => 'Masa percobaan', 'kontrak' => 'Kontrak', 'tetap' => 'Tetap'];

    // [label, siapa] — 'dosen' = hanya untuk dosen
    const LANGKAH = [
        'spk' => ['Surat Perjanjian Kerja ditandatangani pegawai & Ketua Yayasan/Rektor', 'HRD'],
        'sk' => ['SK pengangkatan dosen tetap diterbitkan', 'HRD', 'dosen'],
        'ijazah' => ['Ijazah terakhir asli dititipkan (SPK Pasal 1 ayat 5)', 'HRD'],
        'akun' => ['Data pegawai dibuat di eUniversity & akun ditautkan di sini', 'HRD'],
        'jobdesk' => ['Job description dijelaskan (on the job training)', 'Kaprodi / Koordinator Divisi'],
        'basic_training' => ['Basic training pegawai baru (Peraturan Institusi)', 'HRD'],
        'riwayat' => ['Riwayat pelatihan & data pegawai diperbarui', 'HRD'],
    ];

    public function pelamar()
    {
        return $this->belongsTo(Pelamar::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function dosen(): bool
    {
        return $this->pelamar?->lowongan?->kategori === 'dosen';
    }

    // Langkah yang berlaku untuk orang ini
    public function daftarLangkah(): array
    {
        return array_filter(self::LANGKAH, fn ($l) => ($l[2] ?? null) !== 'dosen' || $this->dosen());
    }

    public function selesai(string $kunci): ?array
    {
        return $this->langkah[$kunci] ?? null;
    }

    public function persen(): int
    {
        $d = $this->daftarLangkah();
        return $d ? (int) round(count(array_intersect_key($this->langkah ?? [], $d)) / count($d) * 100) : 0;
    }

    public static function terbilang(int $n): string
    {
        $a = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        return trim(match (true) {
            $n < 12 => $a[$n],
            $n < 20 => self::terbilang($n - 10) . ' belas',
            $n < 100 => self::terbilang(intdiv($n, 10)) . ' puluh ' . self::terbilang($n % 10),
            $n < 200 => 'seratus ' . self::terbilang($n - 100),
            $n < 1000 => self::terbilang(intdiv($n, 100)) . ' ratus ' . self::terbilang($n % 100),
            $n < 2000 => 'seribu ' . self::terbilang($n - 1000),
            $n < 1000000 => self::terbilang(intdiv($n, 1000)) . ' ribu ' . self::terbilang($n % 1000),
            $n < 1000000000 => self::terbilang(intdiv($n, 1000000)) . ' juta ' . self::terbilang($n % 1000000),
            default => self::terbilang(intdiv($n, 1000000000)) . ' miliar ' . self::terbilang($n % 1000000000),
        });
    }

    public static function rupiah(?int $n): string
    {
        return $n ? 'Rp ' . number_format($n, 0, ',', '.') . ',- (' . ucfirst(preg_replace('/\s+/', ' ', self::terbilang($n))) . ' rupiah)' : 'Rp ............,- (..........................)';
    }
}
