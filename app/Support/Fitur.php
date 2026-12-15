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
}
