<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Pengaturan;
use App\Models\PerubahanJabatan as PJ;
use App\Models\Staff;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Pemberhentian / pengunduran diri (SOP no. 12): pegawai mengajukan lewat atasan langsung (≥ 1 bulan sebelumnya) → Rektor menyetujui
// & mendisposisikan ke Warek II → HRD membuat surat persetujuan / SK pemberhentian (ditandatangani Rektor Yayasan)
// → pegawai menyusun LPJ & serah terima → HRD menutup dan menyampaikan SK. Tabel perubahan_jabatan (jenis = berhenti).
class PemberhentianController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::promosi() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur pemberhentian belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $hrd = $this->isAdmin();
        $rektor = $this->rektor();
        $mine = $this->myStaffIds();
        $status = $request->input('status', $hrd ? 'hrd' : ($rektor ? 'menunggu_rektor' : 'semua'));
        $dasar = PJ::with('staff')->where('jenis', 'berhenti')
            ->when(!$hrd && !$rektor && !$this->warek2(), fn ($q) => $q->where(fn ($w) => $w->whereIn('staff_id', $mine)
                ->orWhereIn('staff_id', Staff::whereIn('atasan_id', $mine)->pluck('id'))));
        $data = (clone $dasar)->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('nama', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = (clone $dasar)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $punyaAktif = PJ::where('jenis', 'berhenti')->whereIn('staff_id', $mine)->whereNotIn('status', ['ditolak', 'dibatalkan'])->exists();
        return view('pemberhentian.index', compact('data', 'status', 'jumlah', 'hrd', 'rektor', 'punyaAktif'));
    }

    // Pegawai mengajukan untuk dirinya; HRD dapat mencatatkan atas nama pegawai
    public function create(Request $request)
    {
        $pilihan = $this->isAdmin() ? Staff::aktif()->whereNotNull('nip')->orderBy('nama')->get(['id', 'nama', 'nip', 'divisi', 'level'])->unique('nip')->values()
            : Staff::whereKey($this->myStaffId())->get();
        abort_if($pilihan->isEmpty(), 403, 'Akun Anda belum tertaut ke data pegawai.');
        $sid = (int) $request->input('staff');
        return view('pemberhentian.form', ['pilihan' => $pilihan, 'staffId' => $pilihan->contains('id', $sid) ? $sid : $pilihan->first()->id, 'hrd' => $this->isAdmin()]);
    }

    public function store(Request $request)
    {
        $hrd = $this->isAdmin();
        $boleh = $hrd ? Staff::aktif()->pluck('id') : collect([$this->myStaffId()]);
        $d = $request->validate([
            'staff_id' => ['required', Rule::in($boleh->all())],
            'tmt' => ['required', 'date', $hrd ? 'after_or_equal:today' : 'after_or_equal:' . today()->addMonth()->toDateString()],
            'alasan' => ['required', 'string', 'max:5000'], 'lampiran' => ['nullable', 'url', 'max:500'],
        ], ['tmt.after_or_equal' => 'Sesuai SOP, pengunduran diri diajukan paling lambat 1 bulan sebelum tanggal berhenti.'],
            ['tmt' => 'tanggal terakhir bekerja', 'alasan' => 'alasan pengunduran diri', 'lampiran' => 'tautan surat pengunduran diri']);
        $s = Staff::find($d['staff_id']);
        abort_if(PJ::where('jenis', 'berhenti')->whereIn('staff_id', Staff::akunSatuOrang($s->id))->whereNotIn('status', ['ditolak', 'dibatalkan'])->exists(), 422, 'Pengunduran diri pegawai ini sudah diajukan.');
        $pj = PJ::create($d + ['jenis' => 'berhenti', 'jabatan_baru' => 'Berhenti', 'nip' => $s->nip, 'jabatan_lama' => $s->level, 'divisi_lama' => $s->divisi,
            'status' => $s->atasan_id ? 'atasan' : 'menunggu_rektor', 'diusulkan_oleh' => $this->myStaffId(),
            'nama_pengusul' => Staff::find($this->myStaffId())?->nama ?? auth('pegawai')->user()?->name]);
        $teks = '📤 Pengunduran diri <b>' . e($s->nama) . '</b> (' . e($s->level) . ', ' . e($s->divisi) . ")\nTerakhir bekerja: " . $pj->tmt->translatedFormat('d F Y');
        $pj->status === 'atasan'
            ? Kabar::pegawai([$s->atasan_id], $teks . "\nMohon diketahui dan diteruskan ke Rektor.", route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-atasan")
            : Kabar::rektor($teks, route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-rektor");
        return redirect()->route('pemberhentian.show', $pj)->with('ok', 'Pengunduran diri diajukan ' . ($pj->status === 'atasan' ? 'ke atasan langsung.' : 'ke Rektor.'));
    }

    public function show(PJ $pemberhentian)
    {
        abort_unless($pemberhentian->jenis === 'berhenti', 404);
        $this->bolehLihat($pemberhentian);
        $mine = $this->myStaffIds();
        return view('pemberhentian.show', ['pj' => $pemberhentian->load('staff.atasan'), 'hrd' => $this->isAdmin(), 'rektor' => $this->rektor(),
            'diri' => Staff::akunSatuOrang($pemberhentian->staff_id)->intersect($mine)->isNotEmpty(),
            'atasan' => $pemberhentian->staff?->atasan_id && $mine->contains($pemberhentian->staff->atasan_id),
            'yayasan' => Pengaturan::nilai('rektor_yayasan')]);
    }

    // Atasan langsung: mengetahui & meneruskan ke Rektor
    public function teruskan(Request $request, PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        abort_unless(($pj->staff?->atasan_id && $this->myStaffIds()->contains($pj->staff->atasan_id)) || $this->isAdmin(), 403);
        abort_unless($pj->status === 'atasan', 422, 'Sudah diteruskan.');
        $d = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);
        $pj->update(['status' => 'menunggu_rektor', 'catatan' => ($d['catatan'] ?? null) ? 'Atasan: ' . $d['catatan'] : null]);
        Kabar::rektor('📤 Pengunduran diri <b>' . e($pj->staff?->nama) . '</b> (' . e($pj->divisi_lama) . ') diteruskan atasan langsung.' . "\nTerakhir bekerja: " . $pj->tmt->translatedFormat('d F Y'),
            route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-rektor");
        return back()->with('ok', 'Diteruskan ke Rektor.');
    }

    // Rektor: setujui & disposisi ke Warek II (diproses HRD), atau tidak setuju
    public function putuskan(Request $request, PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        abort_unless($this->rektor(), 403, 'Persetujuan pengunduran diri oleh Rektor.');
        abort_unless($pj->status === 'menunggu_rektor', 422, 'Sudah diputuskan.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:1000']]);
        $setuju = $d['keputusan'] === 'setuju';
        $pj->update(['status' => $setuju ? 'hrd' : 'ditolak', 'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now(),
            'catatan' => trim(($pj->catatan ? $pj->catatan . "\n" : '') . (($d['catatan'] ?? null) ? 'Rektor: ' . $d['catatan'] : '')) ?: null]);
        $nama = e($pj->staff?->nama);
        if ($setuju) {
            $ids = Pejabat::where('peran', 'warek2')->pluck('staff_id')->merge(Pejabat::dariRole('warek2')->pluck('id'));
            Kabar::pegawai($ids, "📤 Disposisi Rektor: pengunduran diri <b>$nama</b> disetujui. Mohon diproses melalui HRD.", route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-warek");
            Kabar::hrd("📤 Pengunduran diri <b>$nama</b> disetujui Rektor. Silakan buat surat persetujuan / SK pemberhentian.", route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-hrd");
        }
        Kabar::pegawai([$pj->staff_id], ($setuju ? '✅' : '❌') . ' Pengunduran diri Anda ' . ($setuju ? 'disetujui Rektor dan diproses HRD.' : 'tidak disetujui Rektor.') . (($d['catatan'] ?? null) ? "\nCatatan: " . e($d['catatan']) : ''),
            route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-{$pj->status}-pegawai");
        return back()->with('ok', $setuju ? 'Disetujui dan didisposisikan ke Warek II / HRD.' : 'Pengunduran diri tidak disetujui.');
    }

    // HRD: surat persetujuan / SK pemberhentian yang ditandatangani Rektor Yayasan → pegawai mulai LPJ & serah terima
    public function terbitkan(Request $request, PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        abort_unless($this->isAdmin(), 403);
        abort_unless($pj->status === 'hrd', 422, 'Belum disetujui Rektor.');
        $d = $request->validate(['tmt' => ['required', 'date'], 'penandatangan' => ['required', 'string', 'max:150'],
            'nomor_sk' => ['nullable', 'string', 'max:80', Rule::unique('perubahan_jabatan', 'nomor_sk')]], [], ['penandatangan' => 'Rektor Yayasan', 'tmt' => 'tanggal berhenti']);
        Pengaturan::simpan(['rektor_yayasan' => $d['penandatangan']]);
        $pj->update(['status' => 'serah_terima', 'nomor_sk' => ($d['nomor_sk'] ?? null) ?: PJ::nomorSk('berhenti'), 'tgl_sk' => today(), 'tmt' => $d['tmt'],
            'penandatangan' => $d['penandatangan'], 'kode_validasi' => PJ::kodeBaru()]);
        Kabar::pegawai([$pj->staff_id], "📄 Surat persetujuan pengunduran diri Anda sudah terbit.\nNomor: {$pj->nomor_sk}\nSilakan susun laporan pertanggungjawaban & serah terima pekerjaan sebelum " . $pj->tmt->translatedFormat('d F Y') . '.',
            route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-sk");
        return back()->with('ok', "Surat {$pj->nomor_sk} terbit; menunggu LPJ & serah terima.");
    }

    // Pegawai (atau HRD): LPJ jabatan & serah terima pekerjaan / jabatan
    public function serahTerima(Request $request, PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        $diri = Staff::akunSatuOrang($pj->staff_id)->intersect($this->myStaffIds())->isNotEmpty();
        abort_unless($diri || $this->isAdmin(), 403);
        abort_unless($pj->status === 'serah_terima', 422, 'Belum tahap serah terima.');
        $aturan = collect(PJ::SERAH_TERIMA)->mapWithKeys(fn ($l, $k) => ["serah.$k" => ['nullable', 'boolean']])->all();
        $d = $request->validate($aturan + ['lpj' => ['required', 'url', 'max:500'], 'pengganti' => ['nullable', 'string', 'max:150'], 'ba' => ['nullable', 'url', 'max:500'],
            'rangkuman' => ['nullable', 'string', 'max:3000']], [], ['lpj' => 'tautan laporan pertanggungjawaban', 'ba' => 'tautan berita acara serah terima']);
        $pj->update(['rangkuman' => $d['rangkuman'] ?? $pj->rangkuman, 'tes' => [...($pj->tes ?? []), 'lpj' => $d['lpj'], 'pengganti' => $d['pengganti'] ?? null,
            'ba' => $d['ba'] ?? null, 'serah' => array_keys(array_filter($d['serah'] ?? [])), 'lpj_dikirim' => now()->toDateTimeString()]]);
        if ($diri) {
            Kabar::hrd('📦 LPJ & serah terima <b>' . e($pj->staff?->nama) . '</b> sudah dikirim. Mohon diperiksa.', route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-lpj-" . now()->timestamp);
        }
        return back()->with('ok', 'LPJ & serah terima disimpan.');
    }

    // HRD menutup: serah terima lengkap, SK disampaikan ke pegawai & ditembuskan
    public function selesai(PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        abort_unless($this->isAdmin(), 403);
        abort_unless($pj->status === 'serah_terima' && !empty($pj->tes['lpj']), 422, 'LPJ & serah terima belum dikirim.');
        $pj->update(['status' => 'selesai']);
        Kabar::pegawai(collect([$pj->staff_id, $pj->staff?->atasan_id])->filter(), '✅ Proses pemberhentian <b>' . e($pj->staff?->nama) . "</b> selesai.\nSK: {$pj->nomor_sk}\nSurat Keterangan Kerja dapat diunduh dari halaman ini.\nTerima kasih atas pengabdiannya.",
            route('pemberhentian.show', $pj), "hrd-berhenti-{$pj->id}-selesai");
        return back()->with('ok', 'Proses pemberhentian selesai. Surat Keterangan Kerja dapat diunduh. Nonaktifkan akun pegawai di eUniversity setelah tanggal berhenti.');
    }

    public function batal(PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        $diri = Staff::akunSatuOrang($pj->staff_id)->intersect($this->myStaffIds())->isNotEmpty();
        abort_unless($diri || $this->isAdmin(), 403);
        abort_unless(in_array($pj->status, ['atasan', 'menunggu_rektor'], true), 422, 'Sudah disetujui; hubungi HRD untuk membatalkan.');
        $pj->update(['status' => 'dibatalkan']);
        return back()->with('ok', 'Pengunduran diri dibatalkan.');
    }

    public function sk(PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        $this->bolehLihat($pj);
        abort_unless(in_array($pj->status, ['serah_terima', 'selesai'], true), 404);
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('promosi.validasi', $pj->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('pemberhentian.sk', ['pj' => $pj->load('staff'), 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'SK-Pemberhentian-' . $pj->staff?->nama);
    }

    // Surat Keterangan Kerja (paklaring) untuk pegawai yang proses pemberhentiannya selesai; nomor disimpan saat pertama dibuat
    public function skk(PJ $pemberhentian)
    {
        $pj = $pemberhentian;
        $this->bolehLihat($pj);
        abort_unless($pj->status === 'selesai', 404);
        if (empty($pj->tes['nomor_skk'])) {
            $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month];
            $urut = PJ::where('jenis', 'berhenti')->whereNotNull('tes->nomor_skk')->where('tes->tgl_skk', 'like', now()->year . '%')->count() + 1;
            $pj->update(['tes' => [...($pj->tes ?? []), 'nomor_skk' => sprintf('%03d/SKK/HRD-ITB-PCT/%s/%d', $urut, $romawi, now()->year), 'tgl_skk' => now()->toDateString()]]);
        }
        [$ttd, $jabatanTtd] = $this->ttdSkk();
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('promosi.validasi', $pj->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('pengajuan.skk', ['s' => $pj->staff, 'nomor' => $pj->tes['nomor_skk'], 'tanggal' => \Carbon\Carbon::parse($pj->tes['tgl_skk']),
            'jabatan' => $pj->jabatan_lama, 'divisi' => $pj->divisi_lama, 'sampai' => $pj->tmt, 'mengajar' => false, 'keperluan' => null, 'tujuan' => null,
            'penandatangan' => $ttd, 'jabatanTtd' => $jabatanTtd, 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'Surat-Keterangan-Kerja-' . $pj->staff?->nama);
    }

    private function rektor(): bool
    {
        return Pejabat::peranDari($this->myStaffIds())->contains('rektor');
    }

    private function warek2(): bool
    {
        return Pejabat::peranDari($this->myStaffIds())->contains('warek2');
    }

    private function bolehLihat(PJ $pj): void
    {
        $mine = $this->myStaffIds();
        abort_unless($this->isAdmin() || $this->rektor() || $this->warek2() || Staff::akunSatuOrang($pj->staff_id)->intersect($mine)->isNotEmpty()
            || ($pj->staff?->atasan_id && $mine->contains($pj->staff->atasan_id)), 403);
    }
}
