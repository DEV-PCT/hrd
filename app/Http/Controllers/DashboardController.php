<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\JenisCuti;
use App\Models\JenisPengajuan;
use App\Models\Pengajuan;
use App\Models\RiwayatPendidikan;
use App\Models\Staff;

class DashboardController extends Controller
{
    public function __invoke()
    {
        // Admin: ringkasan SDM ada di tab pertama Dashboard Pegawai
        return $this->isAdmin() ? redirect()->route('dashboard.pegawai') : $this->pegawai();
    }

    // Data tab Ringkasan di Dashboard Pegawai (data cuti di menu Dashboard > Cuti, data dosen di Dashboard Dosen)
    public function ringkasan(): array
    {
        $terakhirSinkron = max(Staff::max('disinkron_at'), Dosen::max('disinkron_at'));
        $hitung = fn ($q, $kolom, $kosong, $isi = '*') => $q->selectRaw("coalesce($kolom, '$kosong') k, count($isi) c")
            ->groupBy('k')->orderByDesc('c')->toBase()->pluck('c', 'k');

        $belumLengkap = \App\Support\Kelengkapan::rekap(Staff::aktif()->whereNotNull('nip')->where('nip', '!=', '')->pluck('nip'))->where('status', '!=', 'lengkap')->count();

        return [
            'kartu' => [
                ['Pegawai aktif', Staff::jumlahOrang(Staff::aktif()), 'people', route('staff.index'), ''],
                ['Pengajuan menunggu HRD', Pengajuan::tugas($this->myStaffIds(), true)->count(), 'inbox', route('pengajuan.index', ['tab' => 'tugas']), 'semua jenis pengajuan'],
                ['Studi lanjut', RiwayatPendidikan::where('status', 'Sedang Studi Lanjut')->count(), 'journal-bookmark', route('riwayat.index'), 'sedang berjalan'],
            ],
            // [label, jumlah, url, keterangan]; yang perlu dikerjakan tampil di atas
            'tindakan' => collect([
                ['Pegawai aktif belum punya atasan', Staff::jumlahOrang(Staff::aktif()->whereNull('atasan_id')), route('staff.index', ['atasan' => 'kosong']), 'Atur atasan agar alur persetujuan berjalan'],
                ['Pegawai belum melengkapi data', $belumLengkap, route('dashboard.pegawai', ['tab' => 'kelengkapan']), 'Lihat siapa yang sudah dan belum isi'],
                ['Kontrak berakhir dalam 2 bulan', Staff::aktif()->whereBetween('kontrak_berakhir', [today(), today()->addDays(60)])->count(), route('staff.index'), 'Perpanjang atau siapkan pengganti'],
                ...(\App\Support\Fitur::dokumen() ? [['SK jabatan / kontrak habis ≤ 2 bulan', \App\Models\DokumenPegawai::akanHabis()->count(), route('dokumen.pantau'), 'Siapkan SK / kontrak baru']] : []),
                ['Pengajuan menunggu HRD lebih dari 3 hari', Pengajuan::tugas($this->myStaffIds(), true)->where('updated_at', '<', now()->subDays(3))->count(), route('pengajuan.index', ['tab' => 'tugas']), 'Segera diproses'],
                ['Nonaktif tanpa tanggal keluar', Staff::where('aktif', false)->whereNull('tanggal_keluar')->count(), route('staff.index', ['status' => 'nonaktif']), 'Isi agar Turn Over terhitung'],
                ['Studi lanjut lewat target lulus', RiwayatPendidikan::where('status', 'Sedang Studi Lanjut')->where('tahun_lulus', '<', now()->year)->count(), route('riwayat.index'), 'Perbarui status studi'],
            ])->sortBy(fn ($t) => $t[1] ? 0 : 1)->values(),
            // Ulang tahun 7 hari ke depan (info)
            'ultah' => Staff::aktif()->whereNotNull('tgl_lahir')->get(['id', 'nama', 'tgl_lahir'])
                ->map(function ($st) {
                    $d = $st->tgl_lahir->copy()->year(now()->year);
                    if ($d->lt(today())) $d->addYear();
                    $st->hari = (int) today()->diffInDays($d);
                    return $st;
                })
                ->where('hari', '<=', 7)->sortBy('hari')->unique('nama')->values(),
            'terakhirSinkron' => $terakhirSinkron ? \Illuminate\Support\Carbon::parse($terakhirSinkron) : null,
            // Status pengajuan per jenis (gaya panel BAAK)
            'perJenis' => JenisPengajuan::orderBy('urutan')->get(['id', 'nama'])->map(function ($j) {
                $n = Pengajuan::where('jenis_pengajuan_id', $j->id)
                    ->selectRaw("case when status in ('Disetujui','Ditolak','Dibatalkan') then status else 'Menunggu' end s, count(*) c")
                    ->groupBy('s')->toBase()->pluck('c', 's');
                return ['id' => $j->id, 'nama' => $j->nama, 'n' => $n];
            }),
            'idDivisi' => Staff::aktif()->whereNotNull('id_divisi')->pluck('id_divisi', 'divisi'),
            'perDivisi' => $hitung(Staff::aktif()->whereNotNull('nip'), 'divisi', 'Tanpa divisi', 'distinct nip'), // per orang
        ];
    }

    // Menu Dashboard > Cuti: rekap pengajuan cuti seluruh pegawai (admin/pimpinan)
    public function cuti()
    {
        abort_unless(\App\Support\Akses::dashboardPegawai(), 403);
        $hariIni = now()->toDateString();
        $menunggu = Pengajuan::cuti()->menunggu();
        $disetujui = fn () => Pengajuan::cuti()->where('status', 'Disetujui');
        $daftar = fn ($status = null) => route('pengajuan.index', ['tab' => 'semua', 'jenis' => JenisPengajuan::where('kode', 'cuti')->value('id'), 'status' => $status]);

        return view('dashboard.cuti', [
            'kartu' => [
                ['Cuti menunggu', (clone $menunggu)->count(), 'hourglass-split', $daftar(), 'atasan / HRD'],
                ['Sedang cuti', $disetujui()->whereDate('tgl_mulai', '<=', $hariIni)->whereDate('tgl_selesai', '>=', $hariIni)->count(), 'calendar-x', $daftar('Disetujui'), 'hari ini'],
                ['Cuti disetujui ' . now()->year, $disetujui()->whereYear('tgl_mulai', now()->year)->count(), 'calendar-check', $daftar('Disetujui'), 'pengajuan'],
            ],
            'cutiMenunggu' => (clone $menunggu)->with('staff', 'jenisCuti')->orderBy('tgl_mulai')->limit(10)->get(),
            'semuaCuti' => $daftar(),
            'akanCuti' => $disetujui()->with('staff', 'jenisCuti')
                ->whereDate('tgl_selesai', '>=', $hariIni)->whereDate('tgl_mulai', '<=', now()->addDays(7))
                ->orderBy('tgl_mulai')->limit(10)->get(),
            'jenisCuti' => JenisPengajuan::where('kode', 'cuti')->value('id'),
        ]);
    }

    // Dashboard pribadi untuk admin/pejabat (yang juga pegawai): jatah cuti, cuti saya, persetujuan
    public function saya()
    {
        return $this->pegawai();
    }

    private function pegawai()
    {
        $akun = auth('pegawai')->user();
        $staff = $akun->staff()->with('atasan')->first();
        $me = $staff?->id;
        $bawahan = Staff::whereIn('atasan_id', $this->myStaffIds())->pluck('id');

        return view('dashboard.pegawai', [
            'akun' => $akun,
            'staff' => $staff,
            'jatah' => $me ? JenisCuti::rekap($this->myStaffIds()->all()) : collect(),
            // Riwayat cuti tahun ini per jenis: tampil saat donat jatah diklik
            'cutiSaya' => Pengajuan::cuti()->with('jenisCuti')->whereIn('staff_id', $this->myStaffIds())->whereYear('tgl_mulai', now()->year)
                ->latest('tgl_mulai')->get()->groupBy('jenis_cuti_id'),
            // Info kepegawaian: riwayat jabatan (promosi/mutasi/demosi) & pengunduran diri
            'jabatanSaya' => \App\Support\Fitur::promosi() ? \App\Models\PerubahanJabatan::whereIn('staff_id', $this->myStaffIds())
                ->where(fn ($q) => $q->whereIn('status', ['sk_terbit', 'selesai'])->orWhere('jenis', 'berhenti')->whereNotIn('status', ['dibatalkan']))
                ->latest('id')->limit(5)->get() : collect(),
            'pengajuanBawahan' => Pengajuan::tugas($this->myStaffIds(), false)->count(),
            'jenisCuti' => JenisPengajuan::where('kode', 'cuti')->value('id'),
            'jumlahBawahan' => $bawahan->count(),
            // Surat teguran/peringatan saya yang masih berlaku + yang belum dibaca
            'spSaya' => \App\Support\Fitur::peringatan() ? \App\Models\SuratPeringatan::whereIn('staff_id', $this->myStaffIds())->where('status', 'terbit')
                ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', today())->orWhereNull('dibaca_pada'))->orderByDesc('tanggal')->get() : collect(),
            // Rekap keterlambatan & tidak hadir pribadi tahun ini (data bulanan dari Input Kehadiran)
            'kehadiran' => \App\Models\Kehadiran::whereIn('staff_id', $this->myStaffIds())->where('tahun', now()->year)
                ->orderBy('bulan')->get()->keyBy('bulan'),
        ]);
    }
}
