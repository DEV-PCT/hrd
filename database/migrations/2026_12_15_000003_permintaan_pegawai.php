<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Formulir Permintaan Pegawai (FM/04/INSTITUT/HRD/05-005): Kaprodi/Koordinator mengajukan → Rektor menyetujui → HRD membuka lowongan
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_pegawai', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();
            $t->unsignedBigInteger('staff_id')->nullable()->index();   // pemohon (akun staffs)
            $t->string('pemohon', 150);
            $t->string('jabatan_pemohon', 150)->nullable();
            $t->string('divisi_pemohon', 150)->nullable();
            $t->string('jenis', 12);                 // penggantian | penambahan | headhunter
            $t->string('pengganti', 150)->nullable(); // nama pegawai yang digantikan
            $t->string('status_kepegawaian', 10);    // tetap | kontrak
            $t->string('kategori', 10);              // dosen | tendik
            $t->string('jabatan', 150);
            $t->string('level', 12)->nullable();     // staf | supervisor | manager
            $t->unsignedSmallInteger('jumlah')->default(1);
            $t->date('tgl_mulai')->nullable();
            $t->string('divisi', 150)->nullable();
            $t->text('deskripsi')->nullable();
            $t->string('jenis_kelamin', 20)->nullable();
            $t->unsignedTinyInteger('usia_min')->nullable();
            $t->unsignedTinyInteger('usia_max')->nullable();
            $t->string('status_nikah', 30)->nullable();
            $t->string('pendidikan', 150)->nullable();
            $t->string('pengalaman', 255)->nullable();
            $t->text('kemampuan')->nullable();
            $t->string('status', 12)->default('Diajukan');   // Diajukan | Disetujui | Ditolak | Diproses | Dibatalkan
            $t->string('diputuskan_oleh')->nullable();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->string('catatan')->nullable();
            $t->timestamps();
            $t->index('status');
        });
        Schema::table('lowongan', function (Blueprint $t) {
            $t->foreignId('permintaan_pegawai_id')->nullable()->after('jalur_seleksi_id')->constrained('permintaan_pegawai')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lowongan', fn (Blueprint $t) => $t->dropConstrainedForeignId('permintaan_pegawai_id'));
        Schema::dropIfExists('permintaan_pegawai');
    }
};
