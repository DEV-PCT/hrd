<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tahap pasca-lulus seleksi (SOP rekrutmen langkah 9–13): SPK & SK, penjelasan jobdesk, basic training, riwayat pelatihan & data pegawai
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan_pegawai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pelamar_id')->unique()->constrained('pelamar')->cascadeOnDelete();
            $t->string('jabatan', 150);
            $t->string('unit', 150)->nullable();                 // prodi / divisi penempatan
            $t->string('hubungan', 15);                          // percobaan | kontrak | tetap
            $t->date('tgl_mulai');
            $t->date('tgl_selesai')->nullable();                 // akhir masa percobaan / kontrak
            $t->string('nomor_spk', 60)->nullable();
            $t->date('tgl_spk')->nullable();
            $t->string('pihak_pertama', 150)->nullable();        // penandatangan SPK (Ketua Yayasan)
            $t->string('saksi', 150)->nullable();                // saksi dari HRD
            $t->string('nomor_sk', 60)->nullable();              // SK pengangkatan dosen tetap
            $t->date('tgl_sk')->nullable();
            $t->unsignedInteger('gaji_pokok')->nullable();
            $t->unsignedInteger('tunjangan_transpor')->nullable();
            $t->json('langkah')->nullable();                     // checklist onboarding: kunci => {oleh, pada, catatan}
            $t->unsignedBigInteger('staff_id')->nullable()->index();   // akun pegawai setelah dibuat (sinkron eUniversity)
            $t->string('status', 10)->default('Proses');         // Proses | Selesai
            $t->string('catatan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan_pegawai');
    }
};
