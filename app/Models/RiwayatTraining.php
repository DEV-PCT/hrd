<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Riwayat training/sertifikasi per orang (NIP). Diisi pegawai sendiri (status Menunggu) lalu diverifikasi HRD; input HRD langsung Disetujui.
class RiwayatTraining extends Model
{
    protected $connection = 'mysql';
    protected $table = 'riwayat_training';
    protected $guarded = ['id'];
    protected $casts = ['tgl_mulai' => 'date', 'tgl_selesai' => 'date', 'berlaku_sampai' => 'date', 'diverifikasi_pada' => 'datetime'];

    const JENIS = ['Pelatihan', 'Workshop', 'Seminar', 'Webinar', 'Sertifikasi', 'Kursus', 'Bimtek'];
    const TINGKAT = ['Internal', 'Lokal', 'Nasional', 'Internasional'];
    const PEMBIAYAAN = ['Mandiri', 'Institusi', 'Sponsor'];
    const WARNA = ['Menunggu' => 'warning', 'Disetujui' => 'success', 'Ditolak' => 'danger'];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function pemilik(): ?Staff
    {
        return Staff::utama($this->nip) ?? $this->staff;
    }
}
