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

    // Susunan tahap sesuai SOP Seleksi Rekrutmen Dosen (no. 11) & Pegawai (no. 5) serta Form Proses Lamaran Kerja
    // [nama, jenis_nilai, batas_lulus, bobot, penilai]
    const SUSUNAN_SOP = [
        'dosen' => [
            ['Seleksi administrasi', 'lulus', null, 0, 'HRD'],
            ['Tes sesuai bidang ilmu', 'angka', 70, 25, 'Kepala Program Studi'],
            ['Microteaching', 'wawancara', 70, 30, 'Kepala Program Studi'],
            ['Wawancara awal', 'wawancara', 70, 15, 'HRD'],
            ['Psikotes', 'angka', 60, 10, 'Penyelenggara tes psikologi'],
            ['Tes DISC', 'disc', null, 0, 'HRD'],
            ['Wawancara akhir dengan Rektor', 'wawancara', 70, 20, 'Rektor'],
        ],
        'tendik' => [
            ['Seleksi administrasi', 'lulus', null, 0, 'HRD'],
            ['Tes kemampuan / keterampilan', 'angka', 70, 35, 'HRD'],
            ['Wawancara awal', 'wawancara', 70, 20, 'HRD'],
            ['Psikotes', 'angka', 60, 15, 'Penyelenggara tes psikologi'],
            ['Tes DISC', 'disc', null, 0, 'HRD'],
            ['Wawancara akhir dengan Rektor / Managing Director', 'wawancara', 70, 30, 'Rektor / Managing Director'],
        ],
    ];

    // Ganti seluruh tahap jalur ini dengan susunan SOP (lowongan yang sudah ada tidak terpengaruh karena tahapnya disalin)
    public function terapkanSop(): void
    {
        $this->tahap()->delete();
        foreach (self::SUSUNAN_SOP[$this->kategori] ?? [] as $i => [$n, $j, $b, $w, $p]) {
            $this->tahap()->create(['nama' => $n, 'jenis_nilai' => $j, 'batas_lulus' => $b, 'bobot' => $w, 'penilai' => $p, 'wajib' => true, 'urutan' => $i + 1]);
        }
    }

    public function tahap()
    {
        return $this->hasMany(TahapSeleksi::class)->orderBy('urutan')->orderBy('id');
    }
}
