<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Pengaturan;
use App\Models\PerubahanJabatan as PJ;
use App\Models\Staff;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Demosi pegawai (SOP no. 10): Koordinator mengusulkan ke Rektor → Rektor membentuk tim investigasi (atasan langsung,
// Koordinator, HRD) → tim membuat BAP → Rektor memutuskan → HRD menyusun SK → diserahkan lewat atasan langsung.
// Tabel perubahan_jabatan (jenis = demosi); anggota tim & tautan BAP di kolom json "tes", hasil BAP di "rangkuman".
class DemosiController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::promosi() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur demosi belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $hrd = $this->isAdmin();
        $rektor = $this->rektor();
        abort_unless($hrd || $rektor || $this->bawahanIds()->isNotEmpty(), 403);
        $status = $request->input('status', $rektor ? 'usulan' : ($hrd ? 'investigasi' : 'semua'));
        $dasar = PJ::with('staff')->where('jenis', 'demosi')
            ->when(!$hrd && !$rektor, fn ($q) => $q->whereIn('diusulkan_oleh', $this->myStaffIds()));
        $data = (clone $dasar)->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('nama', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = (clone $dasar)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('demosi.index', compact('data', 'status', 'jumlah', 'hrd', 'rektor'));
    }

    public function create(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        abort_if($pilihan->isEmpty(), 403);
        $sid = (int) $request->input('staff');
        return view('demosi.form', ['pj' => new PJ(['jenis' => 'demosi', 'staff_id' => $pilihan->contains('id', $sid) ? $sid : null]), 'pilihan' => $pilihan]);
    }

    public function store(Request $request)
    {
        $d = $this->aturanUsulan($request, $this->bolehDiusulkan());
        $s = Staff::find($d['staff_id']);
        $pj = PJ::create($d + ['jenis' => 'demosi', 'nip' => $s->nip, 'jabatan_lama' => $s->level, 'divisi_lama' => $s->divisi, 'status' => 'usulan',
            'diusulkan_oleh' => $this->myStaffId(), 'nama_pengusul' => Staff::find($this->myStaffId())?->nama ?? auth('pegawai')->user()?->name]);
        Kabar::rektor('📉 Usulan demosi <b>' . e($s->nama) . '</b> (' . e($s->level) . ' → ' . e($pj->jabatan_baru) . ")\nDiusulkan: " . e($pj->nama_pengusul) . "\nMohon bentuk tim investigasi.",
            route('demosi.show', $pj), "hrd-demosi-{$pj->id}-usulan");
        return redirect()->route('demosi.show', $pj)->with('ok', 'Usulan demosi dikirim ke Rektor.');
    }

    public function show(PJ $demosi)
    {
        abort_unless($demosi->jenis === 'demosi', 404);
        $this->bolehLihat($demosi);
        $s = $demosi->staff;
        return view('demosi.show', ['pj' => $demosi->load('staff'), 'hrd' => $this->isAdmin(), 'rektor' => $this->rektor(),
            'pengusul' => $this->myStaffIds()->contains($demosi->diusulkan_oleh), 'anggotaTim' => $this->anggotaTim($demosi),
            'spAktif' => \App\Support\Fitur::peringatan() && $s ? \App\Models\SuratPeringatan::aktifUntuk(Staff::akunSatuOrang($s->id))->get() : collect()]);
    }

    public function edit(PJ $demosi)
    {
        abort_unless($this->bolehUbah($demosi), 403);
        return view('demosi.form', ['pj' => $demosi, 'pilihan' => collect([$demosi->staff])]);
    }

    public function update(Request $request, PJ $demosi)
    {
        abort_unless($this->bolehUbah($demosi), 403);
        $demosi->update($this->aturanUsulan($request, collect([$demosi->staff])) + ['status' => 'usulan']);
        Kabar::rektor('📉 Usulan demosi <b>' . e($demosi->staff?->nama) . '</b> sudah diperbaiki dan diajukan ulang.', route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-ulang-" . now()->timestamp);
        return redirect()->route('demosi.show', $demosi)->with('ok', 'Usulan diperbaiki dan diajukan ulang ke Rektor.');
    }

    // Rektor membentuk tim investigasi, atau mengembalikan usulan
    public function bentukTim(Request $request, PJ $demosi)
    {
        abort_unless($this->rektor(), 403, 'Tim investigasi dibentuk oleh Rektor.');
        abort_unless($demosi->status === 'usulan', 422, 'Usulan ini sudah diproses.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['tim', 'kembalikan'])], 'tim' => ['nullable', 'required_if:keputusan,tim', 'string', 'max:1000'],
            'catatan' => ['nullable', 'required_if:keputusan,kembalikan', 'string', 'max:1000']],
            ['tim.required_if' => 'Isi anggota tim investigasi.', 'catatan.required_if' => 'Tulis alasan dikembalikan.']);
        $nama = e($demosi->staff?->nama);
        if ($d['keputusan'] === 'kembalikan') {
            $demosi->update(['status' => 'dikembalikan', 'catatan' => $d['catatan']]);
            $this->kabariPengusul($demosi, "↩️ Usulan demosi <b>$nama</b> dikembalikan Rektor.\nCatatan: " . e($d['catatan']));
            return back()->with('ok', 'Usulan dikembalikan ke Koordinator.');
        }
        $demosi->update(['status' => 'investigasi', 'tes' => [...($demosi->tes ?? []), 'tim' => trim($d['tim']), 'tim_dibentuk' => now()->toDateString()]]);
        Kabar::hrd("🔍 Rektor membentuk tim investigasi demosi <b>$nama</b>.\nTim: " . e(str_replace("\n", ', ', trim($d['tim']))) . "\nSusun BAP setelah investigasi.",
            route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-tim");
        $this->kabariPengusul($demosi, "🔍 Tim investigasi untuk usulan demosi <b>$nama</b> sudah dibentuk Rektor.");
        return back()->with('ok', 'Tim investigasi dibentuk.');
    }

    // Tim (dicatat HRD): laporan hasil investigasi dalam Berita Acara Pemeriksaan
    public function bap(Request $request, PJ $demosi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($demosi->status === 'investigasi', 422, 'Usulan tidak dalam tahap investigasi.');
        $d = $request->validate(['tgl_bap' => ['required', 'date'], 'rangkuman' => ['required', 'string', 'max:5000'],
            'rekomendasi' => ['required', Rule::in(['demosi', 'tidak'])], 'link_bap' => ['nullable', 'url', 'max:500']], [], ['rangkuman' => 'hasil investigasi']);
        $demosi->update(['status' => 'menunggu_rektor', 'rangkuman' => $d['rangkuman'],
            'tes' => [...($demosi->tes ?? []), 'tgl_bap' => $d['tgl_bap'], 'rekomendasi' => $d['rekomendasi'], 'link_bap' => $d['link_bap'] ?? null]]);
        Kabar::rektor('📄 BAP investigasi demosi <b>' . e($demosi->staff?->nama) . '</b> selesai (rekomendasi tim: ' . ($d['rekomendasi'] === 'demosi' ? 'demosi' : 'tidak didemosi') . ').\nMohon keputusan Anda.',
            route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-bap");
        return back()->with('ok', 'BAP disimpan dan diteruskan ke Rektor.');
    }

    public function putuskan(Request $request, PJ $demosi)
    {
        abort_unless($this->rektor(), 403, 'Keputusan demosi oleh Rektor.');
        abort_unless($demosi->status === 'menunggu_rektor', 422, 'Demosi ini sudah diputuskan.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:1000']]);
        $setuju = $d['keputusan'] === 'setuju';
        $demosi->update(['status' => $setuju ? 'disetujui' : 'dikembalikan',
            'catatan' => trim(($d['catatan'] ?? null) ? 'Rektor: ' . $d['catatan'] : ($setuju ? '' : 'Rektor tidak menyetujui demosi.')) ?: null,
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
        $teks = ($setuju ? '✅' : '↩️') . ' Demosi <b>' . e($demosi->staff?->nama) . '</b> ' . ($setuju ? 'disetujui Rektor.' : 'tidak disetujui Rektor; formulir dikembalikan ke Koordinator.');
        Kabar::hrd($teks . ($setuju ? "\nSilakan susun SK demosi." : ''), route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-{$demosi->status}");
        $this->kabariPengusul($demosi, $teks);
        return back()->with('ok', $setuju ? 'Demosi disetujui; HRD menyusun SK.' : 'Demosi tidak disetujui; dikembalikan ke Koordinator.');
    }

    public function terbitkan(Request $request, PJ $demosi)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($demosi->status === 'disetujui', 422, 'Demosi belum disetujui Rektor.');
        $d = $request->validate(['tmt' => ['required', 'date'], 'nomor_sk' => ['nullable', 'string', 'max:80', Rule::unique('perubahan_jabatan', 'nomor_sk')]]);
        $demosi->update(['status' => 'sk_terbit', 'nomor_sk' => ($d['nomor_sk'] ?? null) ?: PJ::nomorSk('demosi'), 'tgl_sk' => today(), 'tmt' => $d['tmt'],
            'penandatangan' => Pengaturan::penandatangan()?->nama ?? $demosi->diputuskan_oleh, 'kode_validasi' => PJ::kodeBaru()]);
        // SOP: SK diserahkan ke atasan langsung, lalu ke pegawai
        $atasan = $demosi->staff?->atasan_id;
        Kabar::pegawai(collect([$atasan, $demosi->diusulkan_oleh])->filter()->unique()->reject(fn ($id) => $id === $this->myStaffId()),
            '📄 SK demosi <b>' . e($demosi->staff?->nama) . "</b> sudah terbit.\nNomor: {$demosi->nomor_sk}\nMohon diserahkan kepada pegawai yang bersangkutan.",
            route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-sk-atasan");
        Kabar::pegawai([$demosi->staff_id], '📄 Anda menerima <b>SK Demosi</b> menjadi ' . e($demosi->jabatan_baru) . "\nNomor: {$demosi->nomor_sk}\nTMT: " . $demosi->tmt->translatedFormat('d F Y'),
            route('demosi.show', $demosi), "hrd-demosi-{$demosi->id}-sk");
        return back()->with('ok', "SK demosi {$demosi->nomor_sk} terbit.");
    }

    public function batal(PJ $demosi)
    {
        abort_unless($this->isAdmin() || $this->myStaffIds()->contains($demosi->diusulkan_oleh), 403);
        abort_unless(in_array($demosi->status, ['usulan', 'dikembalikan'], true), 422, 'Demosi sudah diproses lebih lanjut.');
        $demosi->update(['status' => 'dibatalkan']);
        return back()->with('ok', 'Usulan demosi dibatalkan.');
    }

    public function sk(PJ $demosi)
    {
        $this->bolehLihat($demosi);
        abort_unless($demosi->status === 'sk_terbit', 404);
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('promosi.validasi', $demosi->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('demosi.sk', ['pj' => $demosi->load('staff'), 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'SK-Demosi-' . $demosi->staff?->nama);
    }

    private function aturanUsulan(Request $request, $pilihan): array
    {
        return $request->validate([
            'staff_id' => ['required', Rule::in($pilihan->pluck('id')->all())],
            'jabatan_baru' => ['required', 'string', 'max:150'], 'divisi_baru' => ['nullable', 'string', 'max:150'],
            'alasan' => ['required', 'string', 'max:5000'], 'nilai_kinerja' => ['nullable', 'string', 'max:100'], 'lampiran' => ['nullable', 'url', 'max:500'],
        ], [], ['staff_id' => 'pegawai', 'jabatan_baru' => 'jabatan/status setelah demosi', 'alasan' => 'laporan & alasan']);
    }

    // Usulan anggota tim sesuai SOP: atasan langsung, Koordinator pengusul, HRD
    private function anggotaTim(PJ $pj): string
    {
        return collect([Staff::find($pj->staff?->atasan_id)?->nama ? 'Atasan langsung: ' . Staff::find($pj->staff->atasan_id)->nama : null,
            'Koordinator Divisi: ' . $pj->nama_pengusul, 'HRD: ' . (Staff::find($this->myStaffId())?->nama ?? 'HRD')])->filter()->join("\n");
    }

    private function kabariPengusul(PJ $pj, string $pesan): void
    {
        if ($pj->diusulkan_oleh && $pj->diusulkan_oleh !== $this->myStaffId()) {
            Kabar::pegawai([$pj->diusulkan_oleh], $pesan, route('demosi.show', $pj), "hrd-demosi-{$pj->id}-{$pj->status}-pengusul");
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
        return $pj->jenis === 'demosi' && in_array($pj->status, ['usulan', 'dikembalikan'], true) && ($this->isAdmin() || $this->myStaffIds()->contains($pj->diusulkan_oleh));
    }

    // Usulan demosi bersifat rahasia: pegawai baru melihat setelah SK terbit
    private function bolehLihat(PJ $pj): void
    {
        $mine = $this->myStaffIds();
        $diri = Staff::akunSatuOrang($pj->staff_id)->intersect($mine)->isNotEmpty() && $pj->status === 'sk_terbit';
        abort_unless($this->isAdmin() || $this->rektor() || $mine->contains($pj->diusulkan_oleh) || $diri, 403);
    }
}
