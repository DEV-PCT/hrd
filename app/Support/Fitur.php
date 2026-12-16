<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

// Fitur yang butuh tabel dari migrasi baru: tetap aman bila kode sudah di-deploy tapi migrasinya belum dijalankan.
class Fitur
{
    public static function dokumen(): bool
    {
        static $ada;
        return $ada ??= Schema::hasTable('dokumen_pegawai') && Schema::hasTable('jenis_dokumen');
    }

    // Rekrutmen & riwayat training (migrasi 2026_12_15_000002)
    public static function rekrutmen(): bool
    {
        static $ada;
        return $ada ??= Schema::hasTable('pelamar_nilai') && Schema::hasTable('riwayat_training');
    }

    // Permintaan pegawai (migrasi 2026_12_15_000003)
    public static function permintaan(): bool
    {
        static $ada;
        return $ada ??= self::rekrutmen() && Schema::hasTable('permintaan_pegawai');
    }

    // Penerimaan pegawai baru / SPK & orientasi (migrasi 2026_12_15_000004)
    public static function penerimaan(): bool
    {
        static $ada;
        return $ada ??= self::rekrutmen() && Schema::hasTable('penerimaan_pegawai');
    }

    // Penggajian (migrasi 2026_12_15_000005)
    public static function gaji(): bool
    {
        static $ada;
        return $ada ??= Schema::hasTable('gaji_slip');
    }

    // Surat teguran & peringatan (migrasi 2026_12_15_000006)
    public static function peringatan(): bool
    {
        static $ada;
        return $ada ??= Schema::hasTable('surat_peringatan');
    }

    // Promosi / perubahan jabatan (migrasi 2026_12_16_000001)
    public static function promosi(): bool
    {
        static $ada;
        return $ada ??= Schema::hasTable('perubahan_jabatan');
    }
}
