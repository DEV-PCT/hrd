<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Pengaturan;
use App\Models\PerubahanJabatan as PJ;
use App\Models\Staff;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Mutasi pegawai (SOP no. 9): Koordinator mengisi formulir persetujuan (unit asal & tujuan) + job description
// → Warek II memeriksa → HRD menyusun usulan mutasi → Warek II memeriksa usulan → Rektor memutuskan → HRD menerbitkan SK.
// Disimpan di tabel perubahan_jabatan (jenis = mutasi); data persetujuan unit tujuan di kolom json "tes".
class MutasiController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::promosi() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur mutasi belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $hrd = $this->isAdmin();
        $warek = $this->warek2();
        $rektor = $this->rektor();
        abort_unless($hrd || $warek || $rektor || $this->bawahanIds()->isNotEmpty(), 403);
        $status = $request->input('status', $hrd ? 'hrd' : ($warek ? 'usulan' : ($rektor ? 'menunggu_rektor' : 'semua')));
        $dasar = PJ::with('staff')->where('jenis', 'mutasi')
            ->when(!$hrd && !$warek && !$rektor, fn ($q) => $q->whereIn('diusulkan_oleh', $this->myStaffIds()));
        $data = (clone $dasar)->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('nama', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = (clone $dasar)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('mutasi.index', compact('data', 'status', 'jumlah', 'hrd', 'warek', 'rektor'));
    }

    public function create(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        abort_if($pilihan->isEmpty(), 403);
        $sid = (int) $request->input('staff');
        return view('mutasi.form', ['pj' => new PJ(['jenis' => 'mutasi', 'staff_id' => $pilihan->contains('id', $sid) ? $sid : null]), 'pilihan' => $pilihan,
            'divisi' => Staff::aktif()->whereNotNull('divisi')->distinct()->orderBy('divisi')->pluck('divisi')]);
    }

    public function store(Request $request)
    {
        [$d, $tes] = $this->aturanUsulan($request, $this->bolehDiusulkan());
        $s = Staff::find($d['staff_id']);
        $pj = PJ::create($d + ['jenis' => 'mutasi', 'tes' => $tes, 'nip' => $s->nip, 'jabatan_lama' => $s->level, 'divisi_lama' => $s->divisi, 'status' => 'usulan',
            'diusulkan_oleh' => $this->myStaffId(), 'nama_pengusul' => Staff::find($this->myStaffId())?->nama ?? auth('pegawai')->user()?->name]);
        $this->kabariWarek($pj, '🔁 Formulir persetujuan mutasi <b>' . e($s->nama) . '</b>: ' . e($s->divisi) . ' → ' . e($pj->divisi_baru) . ' menunggu pemeriksaan Anda.');
        return redirect()->route('mutasi.show', $pj)->with('ok', 'Formulir persetujuan mutasi dikirim ke Wakil Rektor II.');
    }

    public function show(PJ $mutasi)
    {
        abort_unless($mutasi->jenis === 'mutasi', 404);
        $this->bolehLihat($mutasi);
        return view('mutasi.show', ['pj' => $mutasi->load('staff'), 'hrd' => $this->isAdmin(), 'warek' => $this->warek2(), 'rektor' => $this->rektor(),
            'pengusul' => $this->myStaffIds()->contains($mutasi->diusulkan_oleh)]);
    }

    public function edit(PJ $mutasi)
    {
        abort_unless($this->bolehUbah($mutasi), 403);
        return view('mutasi.form', ['pj' => $mutasi, 'pilihan' => collect([$mutasi->staff]),
            'divisi' => Staff::aktif()->whereNotNull('divisi')->distinct()->orderBy('divisi')->pluck('divisi')]);
    }

    public function update(Request $request, PJ $mutasi)
    {
        abort_unless($this->bolehUbah($mutasi), 403);
        [$d, $tes] = $this->aturanUsulan($request, collect([$mutasi->staff]));
        $mutasi->update($d + ['tes' => $tes, 'status' => 'usulan']);
        $this->kabariWarek($mutasi, '🔁 Formulir mutasi <b>' . e($mutasi->staff?->nama) . '</b> sudah diperbaiki dan dikirim ulang.', 'ulang-' . now()->timestamp);
        return redirect()->route('mutasi.show', $mutasi)->with('ok', 'Formulir diperbaiki dan dikirim ulang ke Wakil Rektor II.');
    }

    // Warek II: periksa formulir persetujuan (tahap usulan) atau formulir usulan mutasi dari HRD (tahap warek)
    public function periksa(Request $request, PJ $mutasi)
    {
        abort_unless($this->warek2(), 403, 'Pemeriksaan mutasi oleh Wakil Rektor II.');
        abort_unless(in_array($mutasi->status, ['usulan', 'warek'], true), 422, 'Mutasi ini tidak sedang diperiksa Warek II.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['lanjut', 'kembalikan'])], 'catatan' => ['nullable', 'required_if:keputusan,kembalikan', 'string', 'max:1000']],
            ['catatan.required_if' => 'Tulis alasan dikembalikan.']);
        $nama = e($mutasi->staff?->nama);
        if ($d['keputusan'] === 'kembalikan') {
            // Formulir persetujuan → kembali ke Koordinator; usulan HRD → kembali ke HRD
            $mutasi->update(['status' => $mutasi->status === 'usulan' ? 'dikembalikan' : 'hrd', 'catatan' => $d['catatan']]);
            $mutasi->status === 'dikembalikan'
                ? $this->kabariPengusul($mutasi, "↩️ Formulir mutasi <b>$nama</b> dikembalikan Warek II.\nCatatan: " . e($d['catatan']))
                : Kabar::hrd("↩️ Usulan mutasi <b>$nama</b> dikembalikan Warek II.\nCatatan: " . e($d['catatan']), route('mutasi.show', $mutasi), "hrd-mutasi-{$mutasi->id}-kembali-" . now()->timestamp);
            return back()->with('ok', 'Dikembalikan.');
        }
        if ($mutasi->status === 'usulan') {
            $mutasi->update(['status' => 'hrd', 'catatan' => $d['catatan'] ?? null]);
            Kabar::hrd("🔁 Formulir persetujuan mutasi <b>$nama</b> disetujui Warek II. Silakan susun formulir usulan mutasi.", route('mutasi.show', $mutasi), "hrd-mutasi-{$mutasi->id}-hrd");
            $this->kabariPengusul($mutasi, "📋 Formulir mutasi <b>$nama</b> disetujui Warek II; HRD menyusun usulan mutasi.");
            return back()->with('ok', 'Formulir persetujuan disetujui; HRD menyusun usulan mutasi.');
        }
        $mutasi->update(['status' => 'menunggu_rektor']);
        Kabar::rektor("🔁 Usulan mutasi <b>$nama</b>: " . e($mutasi->divisi_lama) . ' → ' . e($mutasi->divisi_baru) . ' menunggu keputusan Anda.', route('mutasi.show', $mutasi), "hrd-mutasi-{$mutasi->id}-rektor");
        return back()->with('ok', 'Usulan mutasi diteruskan ke Rektor.');
    }

    // HRD: susun formulir usulan mutasi (rencana TMT & pertimbangan) → ke Warek II
    public function susun(Request $request, PJ $mutasi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($mutasi->status === 'hrd', 422, 'Mutasi ini tidak sedang disusun HRD.');
        $d = $request->validate(['rencana_tmt' => ['required', 'date'], 'rangkuman' => ['required', 'string', 'max:3000']], [], ['rangkuman' => 'pertimbangan HRD']);
        $mutasi->update(['status' => 'warek', 'rangkuman' => $d['rangkuman'], 'tes' => [...($mutasi->tes ?? []), 'rencana_tmt' => $d['rencana_tmt']]]);
        $this->kabariWarek($mutasi, '🔁 Formulir usulan mutasi <b>' . e($mutasi->staff?->nama) . '</b> dari HRD menunggu pemeriksaan Anda.', 'dari-hrd');
        return back()->with('ok', 'Formulir usulan mutasi dikirim ke Wakil Rektor II.');
    }

    public function putuskan(Request $request, PJ $mutasi)
    {
        abort_unless($this->rektor(), 403, 'Keputusan mutasi oleh Rektor.');
        abort_unless($mutasi->status === 'menunggu_rektor', 422, 'Mutasi ini sudah diputuskan.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:1000']]);
        $setuju = $d['keputusan'] === 'setuju';
        $mutasi->update(['status' => $setuju ? 'disetujui' : 'ditolak',
            'catatan' => trim(($mutasi->catatan ? $mutasi->catatan . "\n" : '') . (($d['catatan'] ?? null) ? 'Rektor: ' . $d['catatan'] : '')) ?: null,
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
        $teks = ($setuju ? '✅' : '❌') . ' Mutasi <b>' . e($mutasi->staff?->nama) . '</b> ' . ($setuju ? 'disetujui' : 'tidak disetujui') . ' Rektor.';
        Kabar::hrd($teks . ($setuju ? "\nSilakan terbitkan SK mutasi." : "\nBeri tahu Koordinator untuk mengulang dari awal."), route('mutasi.show', $mutasi), "hrd-mutasi-{$mutasi->id}-{$mutasi->status}");
        $this->kabariPengusul($mutasi, $teks . ($setuju ? '' : ' Pengajuan dapat diulang dari awal.'));
        return back()->with('ok', $setuju ? 'Mutasi disetujui; HRD menerbitkan SK.' : 'Mutasi tidak disetujui.');
    }

    public function terbitkan(Request $request, PJ $mutasi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($mutasi->status === 'disetujui', 422, 'Mutasi belum disetujui Rektor.');
        $d = $request->validate(['tmt' => ['required', 'date'], 'nomor_sk' => ['nullable', 'string', 'max:80', Rule::unique('perubahan_jabatan', 'nomor_sk')]]);
        $mutasi->update(['status' => 'sk_terbit', 'nomor_sk' => ($d['nomor_sk'] ?? null) ?: PJ::nomorSk('mutasi'), 'tgl_sk' => today(), 'tmt' => $d['tmt'],
            'penandatangan' => Pengaturan::penandatangan()?->nama ?? $mutasi->diputuskan_oleh, 'kode_validasi' => PJ::kodeBaru()]);
        Kabar::pegawai([$mutasi->staff_id], '🔁 Anda dimutasi ke <b>' . e($mutasi->divisi_baru) . '</b> sebagai ' . e($mutasi->jabatan_baru) . "\nSK: {$mutasi->nomor_sk}\nTMT: " . $mutasi->tmt->translatedFormat('d F Y'),
            route('mutasi.show', $mutasi), "hrd-mutasi-{$mutasi->id}-sk");
        $this->kabariPengusul($mutasi, '📄 SK mutasi <b>' . e($mutasi->staff?->nama) . "</b> sudah terbit; mohon diteruskan ke pegawai.\nNomor: {$mutasi->nomor_sk}");
        return back()->with('ok', "SK mutasi {$mutasi->nomor_sk} terbit.");
    }

    public function batal(PJ $mutasi)
    {
        abort_unless($this->isAdmin() || $this->myStaffIds()->contains($mutasi->diusulkan_oleh), 403);
        abort_unless(in_array($mutasi->status, ['usulan', 'dikembalikan', 'hrd'], true), 422, 'Mutasi sudah diproses lebih lanjut.');
        $mutasi->update(['status' => 'dibatalkan']);
        return back()->with('ok', 'Usulan mutasi dibatalkan.');
    }

    public function sk(PJ $mutasi)
    {
        $this->bolehLihat($mutasi);
        abort_unless($mutasi->status === 'sk_terbit', 404);
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('promosi.validasi', $mutasi->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('mutasi.sk', ['pj' => $mutasi->load('staff'), 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'SK-Mutasi-' . $mutasi->staff?->nama);
    }

    private function aturanUsulan(Request $request, $pilihan): array
    {
        $d = $request->validate([
            'staff_id' => ['required', Rule::in($pilihan->pluck('id')->all())],
            'divisi_baru' => ['required', 'string', 'max:150'], 'jabatan_baru' => ['required', 'string', 'max:150'],
            'alasan' => ['required', 'string', 'max:5000'], 'nilai_kinerja' => ['nullable', 'string', 'max:100'],
            'lampiran' => ['required', 'url', 'max:500'],
            'koordinator_tujuan' => ['required', 'string', 'max:150'], 'setuju_tujuan' => ['accepted'],
        ], ['setuju_tujuan.accepted' => 'Formulir harus sudah disetujui unit tujuan.'],
            ['staff_id' => 'pegawai', 'divisi_baru' => 'unit tujuan', 'jabatan_baru' => 'posisi di unit tujuan', 'lampiran' => 'tautan job description', 'koordinator_tujuan' => 'koordinator unit tujuan']);
        $tes = ['koordinator_tujuan' => $d['koordinator_tujuan'], 'setuju_tujuan' => now()->toDateString()];
        unset($d['koordinator_tujuan'], $d['setuju_tujuan']);
        return [$d, $tes];
    }

    private function kabariWarek(PJ $pj, string $pesan, string $akhiran = 'usulan'): void
    {
        $ids = Pejabat::where('peran', 'warek2')->pluck('staff_id')->merge(Pejabat::dariRole('warek2')->pluck('id'));
        $ids->isNotEmpty() ? Kabar::pegawai($ids, $pesan, route('mutasi.show', $pj), "hrd-mutasi-{$pj->id}-warek-$akhiran")
            : Kabar::hrd($pesan, route('mutasi.show', $pj), "hrd-mutasi-{$pj->id}-warek-$akhiran");
    }

    private function kabariPengusul(PJ $pj, string $pesan): void
    {
        if ($pj->diusulkan_oleh && $pj->diusulkan_oleh !== $this->myStaffId()) {
            Kabar::pegawai([$pj->diusulkan_oleh], $pesan, route('mutasi.show', $pj), "hrd-mutasi-{$pj->id}-{$pj->status}-pengusul");
        }
    }

    // Warek II = pejabat warek2; bila belum diatur, HRD yang menjalankan pemeriksaan
    private function warek2(): bool
    {
        $peran = Pejabat::peranDari($this->myStaffIds());
        return $peran->contains('warek2') || ($this->isAdmin() && !Pejabat::where('peran', 'warek2')->whereNotNull('staff_id')->exists());
    }

    private function rektor(): bool
    {
        return Pejabat::peranDari($this->myStaffIds())->contains('rektor');
    }

    private function bawahanIds()
    {
        return Staff::whereIn('atasan_id', $this->myStaffIds())->pluck('id');
    }

    private function bolehDiusulkan()
    {
        return ($this->isAdmin() ? Staff::aktif() : Staff::aktif()->whereIn('atasan_id', $this->myStaffIds()))
            ->whereNotNull('nip')->orderBy('nama')->get(['id', 'nama', 'nip', 'divisi', 'level'])->unique('nip')->values();
    }

    private function bolehUbah(PJ $pj): bool
    {
        return $pj->jenis === 'mutasi' && in_array($pj->status, ['usulan', 'dikembalikan'], true) && ($this->isAdmin() || $this->myStaffIds()->contains($pj->diusulkan_oleh));
    }

    private function bolehLihat(PJ $pj): void
    {
        $mine = $this->myStaffIds();
        $diri = Staff::akunSatuOrang($pj->staff_id)->intersect($mine)->isNotEmpty() && $pj->status === 'sk_terbit';
        abort_unless($this->isAdmin() || $this->warek2() || $this->rektor() || $mine->contains($pj->diusulkan_oleh) || $diri, 403);
    }
}
