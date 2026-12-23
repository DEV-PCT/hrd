<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Isi rapor dosen: roadmap karier, sertifikat & training, prestasi, publikasi, rekognisi, teguran (hanya HRD & dosen ybs)
class CapaianDosen extends Model
{
    protected $connection = 'mysql';
    protected $table = 'capaian_dosen';
    protected $guarded = ['id'];

    const JENIS = ['roadmap' => 'Roadmap Karier', 'sertifikat' => 'Sertifikasi & Training', 'prestasi' => 'Prestasi (HKI, Buku, Hibah)', 'publikasi' => 'Publikasi', 'rekognisi' => 'Rekognisi', 'teguran' => 'Teguran / Peringatan', 'catatan' => 'Catatan Pengembangan'];
    // Jenis yang boleh diisi sendiri oleh dosen/staf pemilik rapor
    public static function jenisPemilik(): array
    {
        return array_diff_key(self::JENIS, array_flip(['teguran', 'catatan']));
    }

    const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // Tanggal untuk ditampilkan. Kolom tahun berisi tahun saja atau tanggal lengkap ("22-23 Desember 2026");
    // bulan ditambahkan bila kolom tahun belum memuatnya.
    public function getWaktuAttribute(): string
    {
        $t = trim((string) $this->tahun);
        return preg_match('/^(\d{4})?$/', $t) ? trim((self::BULAN[$this->bulan] ?? '') . ' ' . $t) : $t;
    }

    // Kunci urut "TTTTBB" dari tanggal bebas: "2022-02-09", "22/07/2026", "15-16 Sept 2023", atau tahun + bulan. Tanpa tahun = paling lama
    public function getUrutAttribute(): string
    {
        $t = (string) $this->tahun;
        if (preg_match('/\b((?:19|20)\d{2})-(\d{2})-\d{2}\b/', $t, $m)) return $m[1] . $m[2];
        if (preg_match('~\b\d{1,2}/(\d{1,2})/((?:19|20)\d{2})\b~', $t, $m)) return $m[2] . sprintf('%02d', $m[1]);
        $tahun = preg_match('/\b(?:19|20)\d{2}\b/', $t, $m) ? $m[0] : '0000';
        $bulan = preg_match('/\b(jan|feb|mar|apr|mei|jun|jul|ag|sep|okt|nov|des)/i', $t, $m)
            ? array_search(strtolower($m[1]), ['', 'jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'ag', 'sep', 'okt', 'nov', 'des'])
            : (isset(self::BULAN[$this->bulan]) ? $this->bulan : 0);
        return $tahun . sprintf('%02d', $bulan);
    }

    // Sertifikat kompetensi (BNSP/LSP) dibedakan dari training biasa
    public function getKompetensiAttribute(): bool
    {
        return $this->jenis === 'sertifikat' && (bool) preg_match('/BNSP|LSP|kompetensi/i', $this->judul . ' ' . $this->sumber);
    }
}
