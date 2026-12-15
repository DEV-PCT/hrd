<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Rekrutmen (jalur seleksi dosen/tendik dengan tahap tes dinamis, lowongan, pelamar online, nilai per tahap, keputusan Rektor)
// dan riwayat training pegawai (diisi pegawai sendiri, diverifikasi HRD).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jalur_seleksi', function (Blueprint $t) {
            $t->id();
            $t->string('nama', 100);
            $t->string('kategori', 10);              // dosen | tendik
            $t->string('keterangan')->nullable();
            $t->boolean('aktif')->default(true);
            $t->timestamps();
        });

        // Tahap = langkah seleksi. jenis_nilai: angka (0–100, batas lulus), lulus (lulus/tidak), disc (profil, informasi), wawancara (form berbobot 1–5)
        $tahap = function (Blueprint $t) {
            $t->string('nama', 100);
            $t->string('jenis_nilai', 12)->default('angka');
            $t->decimal('batas_lulus', 5, 2)->nullable();
            $t->unsignedTinyInteger('bobot')->default(0);       // % nilai akhir
            $t->string('penilai', 100)->nullable();             // keterangan: HRD, Kaprodi, Kepala unit, …
            $t->boolean('wajib')->default(true);
            $t->unsignedSmallInteger('urutan')->default(0);
        };
        Schema::create('tahap_seleksi', function (Blueprint $t) use ($tahap) {
            $t->id();
            $t->foreignId('jalur_seleksi_id')->constrained('jalur_seleksi')->cascadeOnDelete();
            $tahap($t);
            $t->timestamps();
        });

        Schema::create('lowongan', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 20)->unique();                   // dipakai di URL publik /karier/{kode}
            $t->string('judul', 150);
            $t->string('kategori', 10);                         // dosen | tendik
            $t->foreignId('jalur_seleksi_id')->nullable()->constrained('jalur_seleksi')->nullOnDelete();
            $t->string('unit', 100)->nullable();
            $t->unsignedSmallInteger('jumlah')->default(1);
            $t->text('deskripsi')->nullable();
            $t->text('kualifikasi')->nullable();
            $t->json('berkas_wajib')->nullable();               // daftar nama berkas yang diminta dari pelamar
            $t->date('buka')->nullable();
            $t->date('tutup')->nullable();
            $t->string('status', 10)->default('draf');          // draf | buka | tutup | selesai
            $t->string('dibuat_oleh')->nullable();
            $t->timestamps();
        });
        // Salinan tahap jalur saat lowongan dibuat (bisa disesuaikan per lowongan tanpa mengubah master)
        Schema::create('lowongan_tahap', function (Blueprint $t) use ($tahap) {
            $t->id();
            $t->foreignId('lowongan_id')->constrained('lowongan')->cascadeOnDelete();
            $tahap($t);
            $t->timestamps();
        });

        Schema::create('pelamar', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lowongan_id')->constrained('lowongan')->cascadeOnDelete();
            $t->string('kode', 32)->unique();                   // nomor lamaran untuk cek status
            $t->string('nama', 150);
            $t->string('email', 150);
            $t->string('hp', 30)->nullable();
            $t->string('nik', 20)->nullable();
            $t->string('jenis_kelamin', 1)->nullable();
            $t->string('tempat_lahir', 100)->nullable();
            $t->date('tanggal_lahir')->nullable();
            $t->string('alamat')->nullable();
            $t->string('pendidikan', 20)->nullable();
            $t->string('jurusan', 150)->nullable();
            $t->string('institusi', 150)->nullable();
            $t->decimal('ipk', 3, 2)->nullable();
            $t->text('pengalaman')->nullable();
            // Baru → Proses → (Tidak Lolos | Cadangan | Diusulkan) → Diterima | Ditolak; Mundur kapan saja
            $t->string('status', 15)->default('Baru');
            $t->foreignId('lowongan_tahap_id')->nullable()->constrained('lowongan_tahap')->nullOnDelete(); // tahap yang sedang dijalani
            $t->decimal('nilai_akhir', 5, 2)->nullable();
            $t->string('catatan')->nullable();
            $t->string('diputuskan_oleh')->nullable();
            $t->timestamp('diputuskan_pada')->nullable();
            $t->timestamps();
            $t->index(['lowongan_id', 'status']);
            $t->index('email');
        });
        Schema::create('pelamar_berkas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pelamar_id')->constrained('pelamar')->cascadeOnDelete();
            $t->string('nama', 100);
            $t->string('berkas');
            $t->string('nama_berkas');
            $t->unsignedInteger('ukuran')->nullable();
            $t->timestamps();
        });
        Schema::create('pelamar_nilai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pelamar_id')->constrained('pelamar')->cascadeOnDelete();
            $t->foreignId('lowongan_tahap_id')->constrained('lowongan_tahap')->cascadeOnDelete();
            $t->dateTime('jadwal')->nullable();
            $t->string('tempat')->nullable();
            $t->decimal('nilai', 5, 2)->nullable();             // angka/wawancara (0–100)
            $t->string('hasil', 12)->nullable();                // lulus | tidak
            $t->string('disc', 4)->nullable();                  // profil DISC dominan, mis. D, DI, SC
            $t->json('rincian')->nullable();                    // nilai per aspek wawancara / skor DISC
            $t->string('catatan')->nullable();
            $t->string('dinilai_oleh')->nullable();
            $t->timestamp('dinilai_pada')->nullable();
            $t->timestamps();
            $t->unique(['pelamar_id', 'lowongan_tahap_id']);
        });

        Schema::create('riwayat_training', function (Blueprint $t) {
            $t->id();
            $t->string('nip', 30)->index();                     // per orang (semua akun ber-NIP sama)
            $t->foreignId('staff_id')->nullable()->constrained('staffs')->nullOnDelete();
            $t->string('nama', 200);
            $t->string('jenis', 20);                            // Pelatihan | Workshop | Seminar | Webinar | Sertifikasi | Kursus
            $t->string('penyelenggara', 150)->nullable();
            $t->string('tingkat', 15)->nullable();              // Internal | Lokal | Nasional | Internasional
            $t->date('tgl_mulai');
            $t->date('tgl_selesai')->nullable();
            $t->unsignedSmallInteger('jam')->nullable();
            $t->string('pembiayaan', 15)->nullable();           // Mandiri | Institusi | Sponsor
            $t->string('nomor_sertifikat', 100)->nullable();
            $t->date('berlaku_sampai')->nullable();
            $t->string('berkas')->nullable();
            $t->string('nama_berkas')->nullable();
            $t->string('status', 12)->default('Menunggu');      // Menunggu | Disetujui | Ditolak
            $t->string('catatan_hrd')->nullable();
            $t->string('diinput_oleh')->nullable();
            $t->string('diverifikasi_oleh')->nullable();
            $t->timestamp('diverifikasi_pada')->nullable();
            $t->timestamps();
            $t->index(['status', 'tgl_mulai']);
        });

        // Jalur awal (bisa diubah HRD)
        $isi = [
            ['Jalur Dosen', 'dosen', [
                ['Seleksi berkas', 'lulus', null, 0, 'HRD'],
                ['Tes tertulis / bidang ilmu', 'angka', 70, 20, 'Prodi'],
                ['Psikotes', 'angka', 60, 10, 'HRD'],
                ['Tes DISC', 'disc', null, 0, 'HRD'],
                ['Microteaching', 'wawancara', 70, 30, 'Kaprodi'],
                ['Wawancara prodi', 'wawancara', 70, 20, 'Kaprodi'],
                ['Wawancara HRD & pimpinan', 'wawancara', 70, 20, 'HRD'],
            ]],
            ['Jalur Tendik', 'tendik', [
                ['Seleksi berkas', 'lulus', null, 0, 'HRD'],
                ['Tes tertulis / pengetahuan umum', 'angka', 60, 20, 'HRD'],
                ['Psikotes', 'angka', 60, 15, 'HRD'],
                ['Tes DISC', 'disc', null, 0, 'HRD'],
                ['Tes keterampilan / praktik', 'angka', 70, 30, 'Kepala unit'],
                ['Wawancara kepala unit', 'wawancara', 70, 20, 'Kepala unit'],
                ['Wawancara HRD', 'wawancara', 70, 15, 'HRD'],
            ]],
        ];
        foreach ($isi as [$nama, $kat, $tahapan]) {
            $id = DB::table('jalur_seleksi')->insertGetId(['nama' => $nama, 'kategori' => $kat, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($tahapan as $i => [$n, $j, $b, $w, $p]) {
                DB::table('tahap_seleksi')->insert(['jalur_seleksi_id' => $id, 'nama' => $n, 'jenis_nilai' => $j, 'batas_lulus' => $b, 'bobot' => $w,
                    'penilai' => $p, 'wajib' => true, 'urutan' => $i + 1, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        foreach (['riwayat_training', 'pelamar_nilai', 'pelamar_berkas', 'pelamar', 'lowongan_tahap', 'lowongan', 'tahap_seleksi', 'jalur_seleksi'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
