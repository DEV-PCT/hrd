<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Dokumen pribadi pegawai (SK, KTP, KK, NPWP, BPJS, dll). Jenis dokumen diatur HRD (bisa ditambah).
// Dokumen disimpan per orang (NIP), jadi tampil sama di semua akun pegawai orang itu.
// Jenis yang "pantau_berlaku" (SK jabatan, kontrak) diingatkan 2 bulan sebelum tanggal berlakunya habis.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_dokumen', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('keterangan', 255)->nullable();
            $t->boolean('wajib')->default(false);           // dihitung di kelengkapan dokumen
            $t->boolean('pakai_nomor')->default(false);     // isian nomor dokumen (NIK, NPWP, no. SK, no. BPJS)
            $t->boolean('pantau_berlaku')->default(false);  // punya tanggal berlaku sampai & diingatkan sebelum habis
            $t->boolean('aktif')->default(true);
            $t->unsignedInteger('urutan')->default(0);
            $t->timestamps();
        });

        Schema::create('dokumen_pegawai', function (Blueprint $t) {
            $t->id();
            $t->string('nip', 30)->index();
            $t->unsignedBigInteger('staff_id')->nullable()->index();   // akun yang dipakai saat unggah (info)
            $t->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen')->restrictOnDelete();
            $t->string('nomor', 100)->nullable();
            $t->date('berlaku_mulai')->nullable();
            $t->date('berlaku_sampai')->nullable()->index();
            $t->string('catatan', 255)->nullable();
            $t->string('berkas', 500);
            $t->string('nama_berkas', 255);
            $t->unsignedInteger('ukuran')->default(0);
            $t->string('diunggah_oleh', 150)->nullable();
            $t->timestamps();
        });

        $jenis = [
            ['SK Pengangkatan', 'SK pengangkatan pegawai tetap / dosen tetap', true, true, false],
            ['SK Jabatan', 'SK jabatan struktural / penugasan', false, true, true],
            ['Kontrak Kerja', 'Perjanjian kerja waktu tertentu', false, true, true],
            ['KTP', 'Kartu Tanda Penduduk', true, true, false],
            ['Kartu Keluarga', null, true, true, false],
            ['NPWP', null, true, true, false],
            ['BPJS Kesehatan', null, true, true, false],
            ['BPJS Ketenagakerjaan', null, true, true, false],
            ['Ijazah Terakhir', 'Ijazah & transkrip pendidikan terakhir', true, false, false],
            ['Pas Foto', 'Foto formal latar polos', false, false, false],
            ['Buku Rekening', 'Halaman depan buku tabungan untuk gaji', false, true, false],
        ];
        foreach ($jenis as $i => [$nama, $ket, $wajib, $nomor, $pantau]) {
            DB::table('jenis_dokumen')->insert(['nama' => $nama, 'keterangan' => $ket, 'wajib' => $wajib, 'pakai_nomor' => $nomor,
                'pantau_berlaku' => $pantau, 'aktif' => true, 'urutan' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pegawai');
        Schema::dropIfExists('jenis_dokumen');
    }
};
