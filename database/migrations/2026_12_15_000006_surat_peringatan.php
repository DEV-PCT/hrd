<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Surat Teguran & Surat Peringatan (SP1–SP3): atasan mengusulkan → HRD memeriksa → (SP2/SP3) Rektor menyetujui → terbit → pegawai membaca
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat_peringatan', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('staff_id')->index();            // pegawai yang diberi surat
            $t->string('nip', 40)->nullable()->index();
            $t->string('jenis', 10);                                 // teguran | sp1 | sp2 | sp3
            $t->string('status', 20)->default('usulan');             // usulan | menunggu_rektor | terbit | ditolak | dibatalkan
            $t->string('pelanggaran', 255);
            $t->text('kronologi')->nullable();
            $t->string('bukti', 500)->nullable();                    // tautan bukti
            $t->unsignedBigInteger('diusulkan_oleh')->nullable();    // staff_id atasan / HRD
            $t->string('nama_pengusul', 150)->nullable();
            $t->text('catatan')->nullable();                         // catatan HRD / Rektor
            $t->string('nomor', 60)->nullable()->unique();
            $t->date('tanggal')->nullable();                         // tanggal terbit
            $t->date('berlaku_sampai')->nullable();
            $t->string('penandatangan', 150)->nullable();
            $t->string('jabatan_penandatangan', 150)->nullable();
            $t->string('diputuskan_oleh', 150)->nullable();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->timestamp('dibaca_pada')->nullable();
            $t->string('kode_validasi', 40)->nullable()->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_peringatan');
    }
};
