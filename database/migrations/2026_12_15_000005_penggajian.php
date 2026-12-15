<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Penggajian (HRD): master gaji per orang (NIP), periode bulanan, slip per pegawai
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gaji_pegawai', function (Blueprint $t) {
            $t->id();
            $t->string('nip', 30)->unique();
            $t->unsignedInteger('gaji_pokok')->default(0);
            $t->unsignedInteger('tunjangan_tidak_tetap')->default(0);
            $t->string('ptkp', 5)->default('TK/0');          // TK/0..TK/3, K/0..K/3 → kategori TER PPh 21
            $t->boolean('ikut_bpjs')->default(true);
            $t->boolean('aktif')->default(true);
            $t->string('catatan')->nullable();
            $t->timestamps();
        });
        Schema::create('gaji_periode', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('tahun');
            $t->unsignedTinyInteger('bulan');
            $t->unsignedTinyInteger('hari_kerja')->default(20);
            $t->string('status', 10)->default('draf');      // draf | kunci
            $t->string('dikunci_oleh')->nullable();
            $t->timestamp('dikunci_pada')->nullable();
            $t->timestamps();
            $t->unique(['tahun', 'bulan']);
        });
        Schema::create('gaji_slip', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gaji_periode_id')->constrained('gaji_periode')->cascadeOnDelete();
            $t->string('nip', 30);
            $t->unsignedBigInteger('staff_id')->nullable();
            $t->string('nama', 150);
            $t->string('divisi', 150)->nullable();
            $t->string('level', 100)->nullable();
            $t->json('isian')->nullable();                   // koreksi manual HRD bulan ini (tunjangan, honor, check in/out, potongan lain)
            $t->json('pendapatan')->nullable();              // [[nama, jumlah|null], ...]
            $t->json('potongan')->nullable();
            $t->bigInteger('total_pendapatan')->default(0);
            $t->bigInteger('total_potongan')->default(0);
            $t->bigInteger('bersih')->default(0);
            $t->string('keterangan')->nullable();
            $t->timestamps();
            $t->unique(['gaji_periode_id', 'nip']);
            $t->index('nip');
        });
    }

    public function down(): void
    {
        foreach (['gaji_slip', 'gaji_periode', 'gaji_pegawai'] as $t) Schema::dropIfExists($t);
    }
};
