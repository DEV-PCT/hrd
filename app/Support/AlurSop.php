<?php

namespace App\Support;

// Alur kerja dari SOP yang modulnya belum dibuat (ditampilkan dulu sebagai panduan di menu).
// Tiap langkah: [pelaku, kegiatan, dokumen?]
class AlurSop
{
    const DATA = [
        'promosi' => [
            'judul' => 'Promosi Pegawai', 'ikon' => 'graph-up-arrow', 'sop' => 'SOP no. 8 · Promosi Pegawai',
            'tujuan' => 'Kenaikan jabatan pegawai berdasarkan kinerja dan rekomendasi atasan.',
            'penanggung' => 'Wakil Rektor II',
            'pihak' => ['Rektor', 'HRD', 'Koordinator Divisi', 'Pegawai yang dipromosikan'],
            'ketentuan' => ['Berdasarkan hasil penilaian kinerja', 'Berdasarkan rekomendasi atasan'],
            'langkah' => [
                ['Koordinator Divisi', 'Meminta dan mengisi formulir usulan promosi dari HRD.', 'Formulir usulan promosi'],
                ['Koordinator Divisi', 'Mengembalikan formulir usulan promosi ke HRD.'],
                ['HRD', 'Memeriksa formulir dan kelengkapan lampiran; bila tidak sesuai, formulir dikembalikan.'],
                ['HRD', 'Menguji pegawai: tes tertulis, wawancara, presentasi, dan tes psikologi.', 'Hasil tes'],
                ['HRD', 'Merangkum hasil tes. Tidak lulus → diinformasikan ke Koordinator Divisi; lulus → diteruskan ke Rektor.'],
                ['Rektor', 'Memeriksa ulang hasil dan rangkuman tes; bila sesuai, menandatangani dan mengembalikan ke HRD.'],
                ['HRD', 'Membuat formulir pengesahan promosi dan melengkapi tanda tangannya.', 'Formulir pengesahan promosi'],
                ['HRD', 'Menerbitkan SK promosi dan mendistribusikannya ke pegawai melalui Koordinator Divisi.', 'Surat Keputusan (SK)'],
            ],
        ],
        'mutasi' => [
            'judul' => 'Mutasi Pegawai', 'ikon' => 'arrow-left-right', 'sop' => 'SOP no. 9 · Mutasi Pegawai',
            'tujuan' => 'Perpindahan pegawai ke unit/posisi lain atas persetujuan kedua unit.',
            'penanggung' => 'Wakil Rektor II',
            'pihak' => ['Rektor', 'HRD', 'Koordinator Divisi', 'Pegawai yang dimutasi'],
            'ketentuan' => ['Berdasarkan hasil penilaian kinerja', 'Berdasarkan rekomendasi atasan'],
            'langkah' => [
                ['Koordinator Divisi', 'Meminta dan mengisi formulir persetujuan mutasi dari HRD.'],
                ['Koordinator Divisi', 'Mengembalikan formulir yang disetujui kedua belah pihak (unit asal & tujuan) ke HRD, dilampiri job description pegawai.', 'Job description'],
                ['Wakil Rektor II', 'Memeriksa formulir persetujuan; bila tidak sesuai dikembalikan, bila disetujui HRD melanjutkan.'],
                ['HRD', 'Membuat formulir usulan mutasi.', 'Formulir usulan mutasi'],
                ['Wakil Rektor II', 'Memeriksa formulir usulan mutasi; bila memenuhi syarat diteruskan ke Rektor.'],
                ['Rektor', 'Memeriksa dan memutuskan. Tidak disetujui → HRD memberi tahu Koordinator Divisi untuk mengulang dari awal.'],
                ['HRD', 'Menyusun formulir pengesahan mutasi lalu membuat SK mutasi.', 'Formulir pengesahan mutasi · SK'],
                ['HRD', 'Mendistribusikan SK ke pegawai melalui Koordinator Divisi.', 'Surat Keputusan (SK)'],
            ],
        ],
        'demosi' => [
            'judul' => 'Demosi Pegawai', 'ikon' => 'graph-down-arrow', 'sop' => 'SOP no. 10 · Demosi Pegawai',
            'tujuan' => 'Penurunan jabatan/status pegawai berdasarkan hasil investigasi.',
            'penanggung' => 'Wakil Rektor II',
            'pihak' => ['Rektor', 'HRD', 'Koordinator Divisi', 'Pegawai yang didemosi'],
            'ketentuan' => ['Berdasarkan hasil penilaian kinerja', 'Berdasarkan rekomendasi atasan'],
            'langkah' => [
                ['Koordinator Divisi', 'Mengajukan usulan demosi ke Rektor dengan formulir perubahan status.', 'Formulir usulan demosi'],
                ['Rektor', 'Membentuk tim investigasi: atasan langsung, Koordinator Divisi, dan HRD.'],
                ['Tim investigasi', 'Menginvestigasi laporan atasan langsung tentang pegawai yang diusulkan.'],
                ['Tim investigasi', 'Membuat laporan hasil investigasi dalam Berita Acara Pemeriksaan.', 'Laporan BAP'],
                ['Rektor', 'Memutuskan. Disetujui → demosi diproses; tidak → formulir dikembalikan ke Koordinator Divisi.', 'Formulir pengesahan demosi'],
                ['HRD', 'Menyusun SK demosi untuk ditandatangani Rektor.', 'SK demosi'],
                ['HRD', 'Menyerahkan SK ke atasan langsung, lalu diserahkan kepada pegawai yang bersangkutan.'],
            ],
        ],
        'pemberhentian' => [
            'judul' => 'Pemberhentian Pegawai', 'ikon' => 'box-arrow-right', 'sop' => 'SOP no. 12 · Pemberhentian Tenaga Pendidik & Tenaga Kependidikan',
            'tujuan' => 'Menjamin proses penghentian kepegawaian (dosen maupun tendik) berjalan lancar dan sesuai Peraturan Institusi.',
            'penanggung' => 'Wakil Rektor II',
            'pihak' => ['Rektor Institut', 'HRD', 'Atasan langsung', 'Dosen / Pegawai'],
            'ketentuan' => ['Merujuk pada Peraturan Institusi', 'Pengunduran diri diajukan paling lambat 1 bulan sebelumnya', 'Pemberhentian tenaga pendidik dituangkan dalam SK Pemberhentian',
                'Pihak pertama tetap bertanggung jawab atas peralihan jabatan selama 3 bulan setelah serah terima'],
            'langkah' => [
                ['Pegawai', 'Mengajukan surat permohonan pengunduran diri kepada Rektor (paling lambat 1 bulan sebelumnya), diserahkan melalui atasan langsung.', 'Surat pengunduran diri'],
                ['Rektor', 'Menyetujui dan mendisposisikan surat pengunduran diri ke Wakil Rektor II.'],
                ['Wakil Rektor II', 'Memproses pengunduran diri melalui bagian HRD.'],
                ['HRD', 'Membuat surat persetujuan pengunduran diri.', 'Surat persetujuan pengunduran diri'],
                ['Rektor Yayasan', 'Menandatangani surat persetujuan pengunduran diri / SK pemberhentian kerja.', 'SK pemberhentian kerja'],
                ['Pegawai', 'Menyusun laporan pertanggungjawaban jabatan & serah terima pekerjaan (arsip, inventaris, akun/password).', 'Laporan pertanggungjawaban · Serah terima pekerjaan'],
                ['Pegawai', 'Serah terima jabatan dengan pegawai pengganti, diketahui Rektor.', 'Berita acara serah terima jabatan'],
                ['HRD', 'Menyampaikan surat persetujuan / SK pemberhentian ke pegawai dan menembuskannya ke pihak terkait.'],
            ],
        ],
        'peringatan' => [
            'judul' => 'Surat Peringatan & Teguran', 'ikon' => 'exclamation-octagon', 'sop' => 'Usulan alur — menunggu ketetapan pimpinan',
            'tujuan' => 'Teguran tertulis dan Surat Peringatan (SP1, SP2, SP3) yang dikelola online, berjenjang dan tercatat di profil pegawai.',
            'penanggung' => 'Wakil Rektor II (usulan)',
            'pihak' => ['Atasan langsung / Koordinator Divisi', 'HRD', 'Rektor', 'Pegawai yang bersangkutan'],
            'ketentuan' => ['Berjenjang: Teguran tertulis → SP1 → SP2 → SP3', 'Tiap surat punya masa berlaku (perlu ditetapkan, mis. 6 bulan)', 'Pelanggaran baru selama masa berlaku → naik ke jenjang berikutnya'],
            'langkah' => [
                ['Atasan langsung', 'Mengajukan teguran/SP online beserta kronologi pelanggaran dan bukti.', 'Formulir usulan & bukti'],
                ['HRD', 'Memeriksa usulan, riwayat SP aktif pegawai, dan menentukan jenjang surat.'],
                ['Rektor', 'Menyetujui dan menandatangani (SP2/SP3; teguran & SP1 cukup HRD — perlu ditetapkan).'],
                ['HRD', 'Menerbitkan surat bernomor dengan tanda tangan + QR validasi.', 'Surat Teguran / SP'],
                ['Pegawai', 'Menerima surat di akunnya dan menyatakan sudah membaca.'],
                ['Sistem', 'Mencatat di profil pegawai; status otomatis kedaluwarsa setelah masa berlaku habis.'],
            ],
        ],
    ];
}
