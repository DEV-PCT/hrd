<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Pengaturan;
use App\Models\PerubahanJabatan as PJ;
use App\Models\Staff;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Promosi pegawai (SOP no. 8): Koordinator mengusulkan → HRD memeriksa → tes (tertulis, wawancara, presentasi, psikologi)
// → lulus diteruskan ke Rektor → disetujui → HRD menerbitkan SK promosi
class PromosiController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::promosi() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur promosi belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $hrd = $this->isAdmin();
        $rektor = $this->rektor();
        abort_unless($hrd || $rektor || $this->bawahanIds()->isNotEmpty(), 403);
        $status = $request->input('status', $hrd ? 'usulan' : ($rektor ? 'menunggu_rektor' : 'semua'));
        $dasar = PJ::with('staff')->where('jenis', 'promosi')
            ->when(!$hrd && !$rektor, fn ($q) => $q->whereIn('diusulkan_oleh', $this->myStaffIds()));
        $data = (clone $dasar)->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('nama', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = (clone $dasar)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('promosi.index', compact('data', 'status', 'jumlah', 'hrd', 'rektor'));
    }

    public function create(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        abort_if($pilihan->isEmpty(), 403);
        $sid = (int) $request->input('staff');
        return view('promosi.form', ['pj' => new PJ(['staff_id' => $pilihan->contains('id', $sid) ? $sid : null]), 'pilihan' => $pilihan]);
    }

    public function store(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        $d = $this->aturanUsulan($request, $pilihan);
        $s = Staff::find($d['staff_id']);
        $pj = PJ::create($d + ['jenis' => 'promosi', 'nip' => $s->nip, 'jabatan_lama' => $s->level, 'divisi_lama' => $s->divisi, 'status' => 'usulan',
            'diusulkan_oleh' => $this->myStaffId(), 'nama_pengusul' => Staff::find($this->myStaffId())?->nama ?? auth('pegawai')->user()?->name]);
        Kabar::hrd('📈 Usulan promosi baru: <b>' . e($s->nama) . '</b> → ' . e($pj->jabatan_baru) . "\nDiusulkan: " . e($pj->nama_pengusul),
            route('promosi.show', $pj), "hrd-promosi-{$pj->id}-usulan");
        return redirect()->route('promosi.show', $pj)->with('ok', 'Usulan promosi dikirim ke HRD.');
    }

    public function show(PJ $promosi)
    {
        if ($promosi->jenis !== 'promosi') return redirect()->route(($promosi->jenis === 'berhenti' ? 'pemberhentian' : $promosi->jenis) . '.show', $promosi);
        $this->bolehLihat($promosi);
        return view('promosi.show', ['pj' => $promosi->load('staff'), 'hrd' => $this->isAdmin(), 'rektor' => $this->rektor(),
            'pengusul' => $this->myStaffIds()->contains($promosi->diusulkan_oleh), 'batas' => PJ::batasLulus(),
            'spAktif' => \App\Support\Fitur::peringatan() ? \App\Models\SuratPeringatan::aktifUntuk(Staff::akunSatuOrang($promosi->staff_id))->get() : collect()]);
    }

    // Pengusul memperbaiki usulan yang dikembalikan HRD
    public function edit(PJ $promosi)
    {
        abort_unless($this->bolehUbah($promosi), 403);
        return view('promosi.form', ['pj' => $promosi, 'pilihan' => $this->bolehDiusulkan()->push($promosi->staff)->unique('id')]);
    }

    public function update(Request $request, PJ $promosi)
    {
        abort_unless($this->bolehUbah($promosi), 403);
        $d = $this->aturanUsulan($request, collect([$promosi->staff]));
        $promosi->update($d + ['status' => 'usulan']);
        Kabar::hrd('📈 Usulan promosi <b>' . e($promosi->staff?->nama) . '</b> sudah diperbaiki dan dikirim ulang.', route('promosi.show', $promosi), "hrd-promosi-{$promosi->id}-ulang-" . now()->timestamp);
        return redirect()->route('promosi.show', $promosi)->with('ok', 'Usulan diperbaiki dan dikirim ulang ke HRD.');
    }

    // HRD: periksa formulir & lampiran → lanjut ke tes, atau kembalikan ke pengusul
    public function periksa(Request $request, PJ $promosi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($promosi->status === 'usulan', 422, 'Usulan ini sudah diperiksa.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['tes', 'kembalikan'])], 'catatan' => ['nullable', 'required_if:keputusan,kembalikan', 'string', 'max:1000']],
            ['catatan.required_if' => 'Tulis alasan usulan dikembalikan.']);
        $promosi->update(['status' => $d['keputusan'] === 'tes' ? 'tes' : 'dikembalikan', 'catatan' => $d['catatan'] ?? null]);
        $this->kabariPengusul($promosi, $d['keputusan'] === 'tes' ? '📋 Usulan promosi <b>' . e($promosi->staff?->nama) . '</b> lengkap; lanjut ke tahap tes.'
            : '↩️ Usulan promosi <b>' . e($promosi->staff?->nama) . "</b> dikembalikan HRD.\nCatatan: " . e($d['catatan'] ?? '') . "\nSilakan perbaiki dan kirim ulang.");
        return back()->with('ok', $d['keputusan'] === 'tes' ? 'Usulan lengkap; lanjut ke tahap tes.' : 'Usulan dikembalikan ke pengusul.');
    }

    // HRD: nilai tes & rangkuman. Lulus → ke Rektor; tidak lulus → selesai (diinformasikan ke Koordinator)
    public function nilai(Request $request, PJ $promosi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($promosi->status === 'tes', 422, 'Usulan tidak dalam tahap tes.');
        $aturan = collect(PJ::TES)->mapWithKeys(fn ($l, $k) => ["tes.$k" => ['nullable', 'numeric', 'between:0,100']])->all();
        $d = $request->validate($aturan + ['rangkuman' => ['required', 'string', 'max:3000'], 'hasil' => ['required', Rule::in(['lulus', 'tidak_lulus'])]]);
        $promosi->update(['tes' => array_filter($d['tes'] ?? [], fn ($v) => $v !== null && $v !== ''), 'rangkuman' => $d['rangkuman'],
            'status' => $d['hasil'] === 'lulus' ? 'menunggu_rektor' : 'tidak_lulus']);
        if ($d['hasil'] === 'lulus') {
            Kabar::rektor('📈 Promosi <b>' . e($promosi->staff?->nama) . '</b> → ' . e($promosi->jabatan_baru) . " lulus tes (rata-rata {$promosi->rataTes()}) dan menunggu persetujuan Anda.",
                route('promosi.show', $promosi), "hrd-promosi-{$promosi->id}-rektor");
        } else {
            $this->kabariPengusul($promosi, '❌ Pegawai <b>' . e($promosi->staff?->nama) . '</b> belum lulus tes promosi. Rangkuman ada di aplikasi HRD.');
        }
        return back()->with('ok', $d['hasil'] === 'lulus' ? 'Hasil tes diteruskan ke Rektor.' : 'Dicatat tidak lulus; pengusul dapat melihat hasilnya.');
    }

    public function putuskan(Request $request, PJ $promosi)
    {
        abort_unless($this->rektor(), 403, 'Persetujuan promosi hanya oleh Rektor.');
        abort_unless($promosi->status === 'menunggu_rektor', 422, 'Usulan ini sudah diputuskan.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:1000']]);
        $promosi->update(['status' => $d['keputusan'] === 'setuju' ? 'disetujui' : 'ditolak',
            'catatan' => trim(($promosi->catatan ? $promosi->catatan . "\n" : '') . (($d['catatan'] ?? null) ? 'Rektor: ' . $d['catatan'] : '')) ?: null,
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
        $teks = $d['keputusan'] === 'setuju' ? '✅ Promosi <b>' . e($promosi->staff?->nama) . '</b> disetujui Rektor.' : '❌ Promosi <b>' . e($promosi->staff?->nama) . '</b> ditolak Rektor.';
        Kabar::hrd($teks . ($d['keputusan'] === 'setuju' ? "\nSilakan terbitkan SK." : ''), route('promosi.show', $promosi), "hrd-promosi-{$promosi->id}-{$promosi->status}");
        $this->kabariPengusul($promosi, $teks);
        return back()->with('ok', $d['keputusan'] === 'setuju' ? 'Promosi disetujui; HRD menerbitkan SK.' : 'Promosi ditolak.');
    }

    // HRD: terbitkan SK promosi (formulir pengesahan + SK)
    public function terbitkan(Request $request, PJ $promosi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($promosi->status === 'disetujui', 422, 'Promosi belum disetujui Rektor.');
        $d = $request->validate(['tmt' => ['required', 'date'], 'nomor_sk' => ['nullable', 'string', 'max:80', Rule::unique('perubahan_jabatan', 'nomor_sk')]]);
        $promosi->update(['status' => 'sk_terbit', 'nomor_sk' => ($d['nomor_sk'] ?? null) ?: PJ::nomorSk(), 'tgl_sk' => today(), 'tmt' => $d['tmt'],
            'penandatangan' => Pengaturan::penandatangan()?->nama ?? $promosi->diputuskan_oleh, 'kode_validasi' => PJ::kodeBaru()]);
        Kabar::pegawai([$promosi->staff_id], '🎉 Selamat! Anda dipromosikan menjadi <b>' . e($promosi->jabatan_baru) . "</b>\nSK: {$promosi->nomor_sk}\nTMT: " . $promosi->tmt->translatedFormat('d F Y'),
            route('promosi.show', $promosi), "hrd-promosi-{$promosi->id}-sk");
        $this->kabariPengusul($promosi, '🎉 SK promosi <b>' . e($promosi->staff?->nama) . "</b> sudah terbit.\nNomor: {$promosi->nomor_sk}");
        return back()->with('ok', "SK promosi {$promosi->nomor_sk} terbit.");
    }

    public function batal(PJ $promosi)
    {
        abort_unless($this->isAdmin() || $this->myStaffIds()->contains($promosi->diusulkan_oleh), 403);
        abort_unless(in_array($promosi->status, ['usulan', 'dikembalikan', 'tes'], true), 422, 'Usulan sudah melewati tahap tes.');
        $promosi->update(['status' => 'dibatalkan']);
        return back()->with('ok', 'Usulan promosi dibatalkan.');
    }

    public function sk(PJ $promosi)
    {
        $this->bolehLihat($promosi);
        abort_unless($promosi->status === 'sk_terbit', 404);
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('promosi.validasi', $promosi->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('promosi.sk', ['pj' => $promosi->load('staff'), 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'SK-Promosi-' . $promosi->staff?->nama);
    }

    public function validasi(string $kode)
    {
        return view('promosi.validasi', ['pj' => PJ::with('staff')->where('kode_validasi', $kode)->where('status', 'sk_terbit')->first()]);
    }

    private function aturanUsulan(Request $request, $pilihan): array
    {
        return $request->validate([
            'staff_id' => ['required', Rule::in($pilihan->pluck('id')->all())],
            'jabatan_baru' => ['required', 'string', 'max:150'], 'divisi_baru' => ['nullable', 'string', 'max:150'],
            'alasan' => ['required', 'string', 'max:5000'], 'nilai_kinerja' => ['nullable', 'string', 'max:100'], 'lampiran' => ['nullable', 'url', 'max:500'],
        ], [], ['staff_id' => 'pegawai', 'alasan' => 'alasan / rekomendasi atasan']);
    }

    private function kabariPengusul(PJ $pj, string $pesan): void
    {
        if ($pj->diusulkan_oleh && $pj->diusulkan_oleh !== $this->myStaffId()) {
            Kabar::pegawai([$pj->diusulkan_oleh], $pesan, route('promosi.show', $pj), "hrd-promosi-{$pj->id}-{$pj->status}-pengusul");
        }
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
        return in_array($pj->status, ['usulan', 'dikembalikan'], true) && ($this->isAdmin() || $this->myStaffIds()->contains($pj->diusulkan_oleh));
    }

    private function bolehLihat(PJ $pj): void
    {
        $mine = $this->myStaffIds();
        $diri = Staff::akunSatuOrang($pj->staff_id)->intersect($mine)->isNotEmpty() && $pj->status === 'sk_terbit';
        abort_unless($this->isAdmin() || $this->rektor() || $mine->contains($pj->diusulkan_oleh) || $diri, 403);
    }
}
