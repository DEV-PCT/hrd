<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardDosenController;
use App\Http\Controllers\DashboardPegawaiController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\JenisCutiController;
use App\Http\Controllers\HariLiburController;
use App\Http\Controllers\JenisPengajuanController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\RaporDosenController;
use App\Http\Controllers\SinkronController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// Halaman publik tujuan QR tanda tangan (tanpa login). Dibatasi 30 permintaan/menit supaya kode tidak bisa ditebak beruntun.
Route::get('validasi/{kode}', [PengajuanController::class, 'validasi'])->middleware('throttle:30,1')->name('validasi');
Route::get('validasi-promosi/{kode}', [\App\Http\Controllers\PromosiController::class, 'validasi'])->middleware('throttle:30,1')->name('promosi.validasi');
Route::get('validasi-sp/{kode}', [\App\Http\Controllers\SuratPeringatanController::class, 'validasi'])->middleware('throttle:30,1')->name('peringatan.validasi');

// Karier publik: lowongan, lamaran online, cek status (tanpa login)
Route::prefix('karier')->name('karier.')->controller(\App\Http\Controllers\KarierController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::match(['get', 'post'], 'status', 'status')->middleware('throttle:20,1')->name('status');
    Route::get('{kode}', 'show')->name('show');
    Route::post('{kode}', 'lamar')->middleware('throttle:5,1')->name('lamar');
});

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // Login NIP/NIDN + OTP Telegram
    Route::post('login/otp', [OtpController::class, 'kirim'])->middleware('throttle:5,1')->name('login.otp.kirim');
    Route::get('login/otp', [OtpController::class, 'formKode'])->name('login.otp');
    Route::post('login/otp/verifikasi', [OtpController::class, 'verifikasi'])->middleware('throttle:10,1')->name('login.otp.verifikasi');
    // Shortcut dari aplikasi keuangan: link HMAC berisi NIP → langsung kirim OTP ke Telegram NIP itu
    Route::get('login/shortcut', [OtpController::class, 'shortcut'])->middleware('throttle:5,1')->name('login.shortcut');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('ganti-akun/{username}', [AuthController::class, 'gantiAkun'])->middleware('throttle:5,1')->name('ganti-akun');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('saya', [DashboardController::class, 'saya'])->name('dashboard.saya');
    Route::get('sinkron', [SinkronController::class, 'index'])->name('sinkron.index');
    Route::post('sinkron/{langkah}', [SinkronController::class, 'jalankan'])->name('sinkron.jalankan');
    Route::get('dashboard/dosen', DashboardDosenController::class)->name('dashboard.dosen');
    Route::get('dashboard/dosen/mk', [DashboardDosenController::class, 'mk'])->name('dashboard.dosen.mk');
    Route::post('dashboard/dosen/mk', [DashboardDosenController::class, 'simpanMk'])->name('dashboard.dosen.mk.simpan');
    Route::post('dashboard/dosen/mk/tambah', [DashboardDosenController::class, 'tambahMk'])->name('dashboard.dosen.mk.tambah');
    Route::delete('dashboard/dosen/mk/{mk}', [DashboardDosenController::class, 'hapusMk'])->name('dashboard.dosen.mk.hapus');
    Route::get('dashboard/dosen/kompetensi', [DashboardDosenController::class, 'kompetensi'])->name('dashboard.dosen.kompetensi');
    Route::get('dashboard/dosen/rapor', [RaporDosenController::class, 'index'])->name('dashboard.dosen.rapor.index');
    Route::get('dashboard/dosen/rapor/{dosen}', [RaporDosenController::class, 'show'])->name('dashboard.dosen.rapor');
    Route::post('dashboard/dosen/rapor/{dosen}', [RaporDosenController::class, 'simpan'])->name('dashboard.dosen.rapor.simpan');
    Route::put('dashboard/dosen/capaian/{capaian}/ubah', [RaporDosenController::class, 'ubah'])->name('dashboard.dosen.capaian.ubah');
    Route::patch('dashboard/dosen/capaian/{capaian}', [RaporDosenController::class, 'status'])->name('dashboard.dosen.capaian.status');
    Route::delete('dashboard/dosen/capaian/{capaian}', [RaporDosenController::class, 'hapus'])->name('dashboard.dosen.capaian.hapus');
    Route::post('dashboard/dosen/kompetensi/{dosen}', [DashboardDosenController::class, 'simpanKompetensi'])->name('dashboard.dosen.kompetensi.simpan');
    Route::get('dashboard/pegawai', DashboardPegawaiController::class)->name('dashboard.pegawai');
    Route::post('dashboard/pegawai/kehadiran', [DashboardPegawaiController::class, 'simpan'])->name('dashboard.pegawai.simpan');
    Route::post('dashboard/pegawai/disc', [DashboardPegawaiController::class, 'simpanDisc'])->name('dashboard.pegawai.disc');
    Route::prefix('input')->name('input.')->controller(\App\Http\Controllers\InputController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('kehadiran', 'kehadiran')->name('kehadiran');
        Route::post('kehadiran/impor', 'impor')->name('kehadiran.impor');
        Route::get('kehadiran/template', 'template')->name('kehadiran.template');
        Route::get('disc', 'disc')->name('disc');
    });
    // Pegawai = staff eUniversity (URL /pegawai, nama route staff.*)
    Route::get('pegawai/atasan', [StaffController::class, 'atasan'])->name('staff.atasan');
    Route::post('pegawai/atasan', [StaffController::class, 'aturAtasan'])->name('staff.atasan.simpan');
    Route::post('pegawai/{staff}/biodata', [\App\Http\Controllers\BiodataSayaController::class, 'usul'])->name('staff.biodata.usul');
    Route::post('pegawai/{staff}/biodata/terapkan', [\App\Http\Controllers\BiodataSayaController::class, 'terapkan'])->name('staff.biodata.terapkan');
    Route::delete('pegawai/{staff}/biodata', [\App\Http\Controllers\BiodataSayaController::class, 'tolak'])->name('staff.biodata.tolak');
    Route::resource('pegawai', StaffController::class)->parameters(['pegawai' => 'staff'])->names('staff');
    // Dokumen pribadi pegawai (SK, KTP, NPWP, BPJS, ...) + pemantauan SK/kontrak yang akan habis
    Route::post('pegawai/{staff}/dokumen', [\App\Http\Controllers\DokumenPegawaiController::class, 'store'])->name('staff.dokumen.simpan');
    Route::prefix('dokumen')->name('dokumen.')->controller(\App\Http\Controllers\DokumenPegawaiController::class)->group(function () {
        Route::get('pantau', 'pantau')->name('pantau');
        Route::get('jenis', 'jenis')->name('jenis');
        Route::post('jenis', 'simpanJenis')->name('jenis.simpan');
        Route::put('jenis/{jenis}', 'simpanJenis')->name('jenis.ubah');
        Route::get('{dokumen}/unduh', 'unduh')->name('unduh');
        Route::delete('{dokumen}', 'destroy')->name('hapus');
    });
    Route::resource('dosen', DosenController::class);
    // Riwayat training: pegawai menambah di profilnya, HRD memverifikasi
    Route::post('pegawai/{staff}/training', [\App\Http\Controllers\TrainingController::class, 'store'])->name('staff.training.simpan');
    Route::prefix('training')->name('training.')->controller(\App\Http\Controllers\TrainingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('{training}', 'update')->name('ubah');
        Route::delete('{training}', 'destroy')->name('hapus');
        Route::post('{training}/verifikasi', 'verifikasi')->name('verifikasi');
        Route::get('{training}/berkas', 'berkas')->name('berkas');
    });
    // Permintaan pegawai (Kaprodi/Koordinator → Rektor → HRD)
    Route::prefix('permintaan-pegawai')->name('permintaan.')->controller(\App\Http\Controllers\PermintaanPegawaiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{permintaan}', 'show')->name('show');
        Route::get('{permintaan}/ubah', 'edit')->name('edit');
        Route::put('{permintaan}', 'update')->name('update');
        Route::post('{permintaan}/batal', 'batal')->name('batal');
        Route::post('{permintaan}/putuskan', 'putuskan')->name('putuskan');
    });
    // Promosi pegawai (SOP no. 8)
    Route::prefix('promosi')->name('promosi.')->controller(\App\Http\Controllers\PromosiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{promosi}', 'show')->name('show');
        Route::get('{promosi}/ubah', 'edit')->name('edit');
        Route::put('{promosi}', 'update')->name('update');
        Route::post('{promosi}/periksa', 'periksa')->name('periksa');
        Route::post('{promosi}/nilai', 'nilai')->name('nilai');
        Route::post('{promosi}/putuskan', 'putuskan')->name('putuskan');
        Route::post('{promosi}/terbitkan', 'terbitkan')->name('terbitkan');
        Route::post('{promosi}/batal', 'batal')->name('batal');
        Route::get('{promosi}/sk', 'sk')->name('sk');
    });
    // Mutasi pegawai (SOP no. 9)
    Route::prefix('mutasi')->name('mutasi.')->controller(\App\Http\Controllers\MutasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{mutasi}', 'show')->name('show');
        Route::get('{mutasi}/ubah', 'edit')->name('edit');
        Route::put('{mutasi}', 'update')->name('update');
        Route::post('{mutasi}/periksa', 'periksa')->name('periksa');
        Route::post('{mutasi}/susun', 'susun')->name('susun');
        Route::post('{mutasi}/putuskan', 'putuskan')->name('putuskan');
        Route::post('{mutasi}/terbitkan', 'terbitkan')->name('terbitkan');
        Route::post('{mutasi}/batal', 'batal')->name('batal');
        Route::get('{mutasi}/sk', 'sk')->name('sk');
    });
    // Demosi pegawai (SOP no. 10)
    Route::prefix('demosi')->name('demosi.')->controller(\App\Http\Controllers\DemosiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{demosi}', 'show')->name('show');
        Route::get('{demosi}/ubah', 'edit')->name('edit');
        Route::put('{demosi}', 'update')->name('update');
        Route::post('{demosi}/tim', 'bentukTim')->name('tim');
        Route::post('{demosi}/bap', 'bap')->name('bap');
        Route::post('{demosi}/putuskan', 'putuskan')->name('putuskan');
        Route::post('{demosi}/terbitkan', 'terbitkan')->name('terbitkan');
        Route::post('{demosi}/batal', 'batal')->name('batal');
        Route::get('{demosi}/sk', 'sk')->name('sk');
    });
    // Pemberhentian / pengunduran diri (SOP no. 12)
    Route::prefix('pemberhentian')->name('pemberhentian.')->controller(\App\Http\Controllers\PemberhentianController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{pemberhentian}', 'show')->name('show');
        Route::post('{pemberhentian}/teruskan', 'teruskan')->name('teruskan');
        Route::post('{pemberhentian}/putuskan', 'putuskan')->name('putuskan');
        Route::post('{pemberhentian}/terbitkan', 'terbitkan')->name('terbitkan');
        Route::post('{pemberhentian}/serah-terima', 'serahTerima')->name('serah');
        Route::post('{pemberhentian}/selesai', 'selesai')->name('selesai');
        Route::post('{pemberhentian}/batal', 'batal')->name('batal');
        Route::get('{pemberhentian}/sk', 'sk')->name('sk');
        Route::get('{pemberhentian}/surat-keterangan-kerja', 'skk')->name('skk');
    });
    // Surat teguran & peringatan (SP1–SP3)
    Route::prefix('surat-peringatan')->name('peringatan.')->controller(\App\Http\Controllers\SuratPeringatanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{peringatan}', 'show')->name('show');
        Route::post('{peringatan}/periksa', 'periksa')->name('periksa');
        Route::post('{peringatan}/putuskan', 'putuskan')->name('putuskan');
        Route::post('{peringatan}/batal', 'batal')->name('batal');
        Route::post('{peringatan}/baca', 'baca')->name('baca');
        Route::get('{peringatan}/cetak', 'cetak')->name('cetak');
    });
    // Penggajian (HRD) & slip gaji pegawai
    Route::prefix('gaji')->name('gaji.')->controller(\App\Http\Controllers\GajiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('saya', 'saya')->name('saya');
        Route::get('pratinjau', 'pratinjau')->name('pratinjau');
        Route::post('periode', 'buatPeriode')->name('periode.buat');
        Route::get('periode/{periode}', 'periode')->name('periode');
        Route::post('periode/{periode}/hitung', 'hitungUlang')->name('periode.hitung');
        Route::post('periode/{periode}/kunci', 'kunci')->name('periode.kunci');
        Route::delete('periode/{periode}', 'hapusPeriode')->name('periode.hapus');
        Route::put('slip/{slip}', 'ubahSlip')->name('slip.ubah');
        Route::get('slip/{slip}/pdf', 'pdf')->name('slip.pdf');
        Route::get('master', 'master')->name('master');
        Route::put('master/{nip}', 'simpanMaster')->name('master.simpan');
        Route::get('pengaturan', 'pengaturan')->name('pengaturan');
        Route::put('pengaturan', 'simpanPengaturan')->name('pengaturan.simpan');
        Route::put('pengaturan/pegawai/{nip}', 'simpanKhusus')->name('pengaturan.khusus');
        Route::delete('pengaturan/pegawai/{nip}', 'hapusKhusus')->name('pengaturan.khusus.hapus');
    });
    // Alur SOP modul yang sedang disiapkan (promosi, mutasi, demosi, surat peringatan)
    Route::get('alur/{jenis}', [\App\Http\Controllers\AlurController::class, 'show'])->whereIn('jenis', array_keys(\App\Support\AlurSop::DATA))->name('alur.show');
    // Pegawai baru setelah diterima Rektor: SPK/SK & orientasi (HRD)
    Route::prefix('rekrutmen/pegawai-baru')->name('penerimaan.')->controller(\App\Http\Controllers\PenerimaanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{pelamar}', 'show')->whereNumber('pelamar')->name('show');
        Route::post('{pelamar}', 'simpan')->whereNumber('pelamar')->name('simpan');
        Route::post('data/{penerimaan}/langkah/{kunci}', 'langkah')->name('langkah');
        Route::post('data/{penerimaan}/tautkan', 'tautkan')->name('tautkan');
        Route::get('data/{penerimaan}/spk', 'spk')->name('spk');
        Route::get('data/{penerimaan}/sk', 'sk')->name('sk');
    });
    // Rekrutmen (HRD) & keputusan Rektor
    Route::prefix('rekrutmen')->name('rekrutmen.')->controller(\App\Http\Controllers\RekrutmenController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('keputusan', 'keputusan')->name('keputusan');
        Route::get('jalur', 'jalur')->name('jalur');
        Route::post('jalur', 'simpanJalur')->name('jalur.simpan');
        Route::put('jalur/{jalur}', 'simpanJalur')->name('jalur.ubah');
        Route::post('jalur/{jalur}/sop', 'terapkanSop')->name('jalur.sop');
        Route::post('{milik}/{id}/tahap', 'tambahTahap')->whereIn('milik', ['jalur', 'lowongan'])->whereNumber('id')->name('tahap.tambah');
        Route::put('{milik}/tahap/{tahap}', 'ubahTahap')->whereIn('milik', ['jalur', 'lowongan'])->name('tahap.ubah');
        Route::delete('{milik}/tahap/{tahap}', 'hapusTahap')->whereIn('milik', ['jalur', 'lowongan'])->name('tahap.hapus');
        Route::get('lowongan/baru', 'create')->name('lowongan.create');
        Route::post('lowongan', 'store')->name('lowongan.store');
        Route::get('lowongan/{lowongan}', 'papan')->name('lowongan.show');
        Route::get('lowongan/{lowongan}/ubah', 'edit')->name('lowongan.edit');
        Route::put('lowongan/{lowongan}', 'update')->name('lowongan.update');
        Route::post('lowongan/{lowongan}/jadwal', 'jadwal')->name('lowongan.jadwal');
        Route::get('pelamar/{pelamar}', 'pelamar')->name('pelamar');
        Route::get('pelamar/{pelamar}/form', 'cetakForm')->name('pelamar.form');
        Route::post('pelamar/{pelamar}/nilai/{tahap}', 'nilai')->name('pelamar.nilai');
        Route::post('pelamar/{pelamar}/status', 'status')->name('pelamar.status');
        Route::post('pelamar/{pelamar}/putuskan', 'putuskan')->name('pelamar.putuskan');
        Route::get('berkas/{berkas}', 'berkas')->name('berkas');
    });

    Route::get('riwayat/impor', [RiwayatController::class, 'imporForm'])->name('riwayat.impor');
    Route::post('riwayat/impor', [RiwayatController::class, 'impor']);
    Route::get('riwayat/template', [RiwayatController::class, 'template'])->name('riwayat.template');
    Route::get('riwayat/{riwayat}/berkas', [RiwayatController::class, 'berkas'])->name('riwayat.berkas');
    Route::resource('riwayat', RiwayatController::class)->except('show');
    Route::prefix('laporan')->name('laporan.')->controller(LaporanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('cuti', 'cuti')->name('cuti');
        Route::get('pegawai', 'pegawai')->name('pegawai');
        Route::get('dosen', 'dosen')->name('dosen');
        Route::get('pendidikan', 'pendidikan')->name('pendidikan');
        Route::get('pengajuan', 'pengajuan')->name('pengajuan');
    });

    Route::prefix('pengaturan')->name('pengaturan.')->controller(PengaturanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('dokumen', 'dokumen')->name('dokumen');
        Route::post('dokumen', 'simpanDokumen')->name('dokumen.simpan');
        Route::get('pejabat', 'pejabat')->name('pejabat');
        Route::post('pejabat', 'tambahPejabat')->name('pejabat.tambah');
        Route::delete('pejabat/{pejabat}', 'hapusPejabat')->name('pejabat.hapus');
        Route::get('api', 'api')->name('api');
        Route::get('kelengkapan', \App\Http\Controllers\KelengkapanController::class)->name('kelengkapan');
        Route::get('audit', \App\Http\Controllers\AuditController::class)->name('audit');
        Route::post('api/cek', 'cekApi')->name('api.cek');
    });

    Route::get('pengajuan/cuti', [DashboardController::class, 'cuti'])->name('cuti.rekap'); // sebelum resource agar tidak tertangkap {pengajuan}
    Route::resource('pengajuan', PengajuanController::class)->only('index', 'create', 'store', 'show');
    Route::post('pengajuan/{pengajuan}/proses', [PengajuanController::class, 'proses'])->name('pengajuan.proses');
    Route::post('pengajuan/{pengajuan}/ingatkan', [PengajuanController::class, 'ingatkan'])->name('pengajuan.ingatkan');
    Route::post('pengajuan/{pengajuan}/batal', [PengajuanController::class, 'batal'])->name('pengajuan.batal');
    Route::get('pengajuan/{pengajuan}/pdf', [PengajuanController::class, 'pdf'])->name('pengajuan.pdf');
    Route::get('pengajuan/{pengajuan}/berkas/{key}', [PengajuanController::class, 'berkas'])->name('pengajuan.berkas');
    Route::resource('jenis-cuti', JenisCutiController::class)->only('index', 'store', 'update');
    Route::delete('hari-libur/reset/{tahun}', [HariLiburController::class, 'reset'])->whereNumber('tahun')->name('hari-libur.reset');
    Route::post('hari-libur/impor', [HariLiburController::class, 'impor'])->name('hari-libur.impor');
    Route::get('hari-libur/template', [HariLiburController::class, 'template'])->name('hari-libur.template');
    Route::resource('hari-libur', HariLiburController::class)->only('index', 'store', 'destroy');
    Route::resource('jenis-pengajuan', JenisPengajuanController::class)->except('show', 'destroy');

});
