<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Perubahan jabatan pegawai (mulai dari Promosi, SOP no. 8; kolom jenis disiapkan untuk mutasi/demosi):
// usulan Koordinator → HRD memeriksa → tes → Rektor → SK
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perubahan_jabatan', function (Blueprint $t) {
            $t->id();
            $t->string('jenis', 12)->default('promosi');             // promosi | mutasi | demosi
            $t->unsignedBigInteger('staff_id')->index();
            $t->string('nip', 40)->nullable()->index();
            $t->string('jabatan_lama', 150)->nullable();
            $t->string('divisi_lama', 150)->nullable();
            $t->string('jabatan_baru', 150);
            $t->string('divisi_baru', 150)->nullable();
            $t->text('alasan');                                       // rekomendasi atasan
            $t->string('nilai_kinerja', 100)->nullable();             // hasil penilaian kinerja
            $t->string('lampiran', 500)->nullable();                  // tautan lampiran
            $t->unsignedBigInteger('diusulkan_oleh')->nullable();
            $t->string('nama_pengusul', 150)->nullable();
            $t->string('status', 20)->default('usulan');              // usulan | dikembalikan | tes | menunggu_rektor | disetujui | sk_terbit | tidak_lulus | ditolak | dibatalkan
            $t->json('tes')->nullable();                              // nilai tes tertulis, wawancara, presentasi, psikologi
            $t->text('rangkuman')->nullable();
            $t->text('catatan')->nullable();
            $t->string('diputuskan_oleh', 150)->nullable();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->string('nomor_sk', 80)->nullable()->unique();
            $t->date('tgl_sk')->nullable();
            $t->date('tmt')->nullable();
            $t->string('penandatangan', 150)->nullable();
            $t->string('kode_validasi', 40)->nullable()->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perubahan_jabatan');
    }
};
