<?php

namespace App\Http\Controllers;

use App\Models\Pejabat;
use App\Models\Pengaturan;
use App\Models\Staff;
use App\Models\SuratPeringatan as SP;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Surat Teguran & SP: atasan/HRD mengusulkan → HRD memeriksa & menetapkan jenjang → SP2/SP3 disetujui Rektor → terbit → pegawai membaca
class SuratPeringatanController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::peringatan() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur surat peringatan belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $hrd = $this->isAdmin();
        $rektor = $this->rektor();
        $bawahan = $this->bawahanIds();
        abort_unless($hrd || $rektor || $bawahan->isNotEmpty(), 403);
        $status = $request->input('status', $hrd ? 'usulan' : ($rektor ? 'menunggu_rektor' : 'semua'));
        $dasar = SP::with('staff')->when(!$hrd && !$rektor, fn ($q) => $q->where(fn ($w) => $w->whereIn('staff_id', $bawahan)->orWhereIn('diusulkan_oleh', $this->myStaffIds())));
        $data = (clone $dasar)->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('nama', 'like', "%{$request->q}%")))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = (clone $dasar)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('peringatan.index', compact('data', 'status', 'jumlah', 'hrd', 'rektor'));
    }

    public function create(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        abort_if($pilihan->isEmpty(), 403);
        $staffId = (int) $request->input('staff');
        return view('peringatan.form', ['pilihan' => $pilihan, 'staffId' => $pilihan->contains('id', $staffId) ? $staffId : null]);
    }

    public function store(Request $request)
    {
        $pilihan = $this->bolehDiusulkan();
        $d = $request->validate([
            'staff_id' => ['required', Rule::in($pilihan->pluck('id')->all())],
            'pelanggaran' => ['required', 'string', 'max:255'],
            'kronologi' => ['required', 'string', 'max:5000'],
            'bukti' => ['nullable', 'url', 'max:500'],
        ], [], ['staff_id' => 'pegawai', 'kronologi' => 'kronologi kejadian']);
        $s = Staff::find($d['staff_id']);
        $sp = SP::create($d + ['nip' => $s->nip, 'jenis' => SP::saranJenis(Staff::akunSatuOrang($s->id)), 'status' => 'usulan',
            'diusulkan_oleh' => $this->myStaffId(), 'nama_pengusul' => Staff::find($this->myStaffId())?->nama ?? auth('pegawai')->user()?->name]);
        Kabar::hrd("⚠️ Usulan teguran/SP baru untuk <b>" . e($s->nama) . "</b>\nPelanggaran: " . e($sp->pelanggaran) . "\nDiusulkan: " . e($sp->nama_pengusul),
            route('peringatan.show', $sp), "hrd-sp-{$sp->id}-usulan");
        return redirect()->route('peringatan.show', $sp)->with('ok', 'Usulan dikirim ke HRD untuk diperiksa.');
    }

    public function show(SP $peringatan)
    {
        $this->bolehLihat($peringatan);
        $akun = Staff::akunSatuOrang($peringatan->staff_id);
        return view('peringatan.show', [
            'sp' => $peringatan->load('staff.atasan'),
            'riwayat' => SP::whereIn('staff_id', $akun)->whereKeyNot($peringatan->id)->whereIn('status', ['terbit'])->orderByDesc('tanggal')->get(),
            'saran' => SP::saranJenis($akun), 'hrd' => $this->isAdmin(), 'rektor' => $this->rektor(),
            'milik' => $akun->intersect($this->myStaffIds())->isNotEmpty(), 'masa' => SP::masaBulan(),
        ]);
    }

    // HRD: tetapkan jenjang & masa berlaku. Teguran/SP1 langsung terbit; SP2/SP3 diteruskan ke Rektor.
    public function periksa(Request $request, SP $peringatan)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless($peringatan->status === 'usulan', 422, 'Usulan ini sudah diproses.');
        $d = $request->validate([
            'keputusan' => ['required', Rule::in(['lanjut', 'tolak'])], 'jenis' => ['required', Rule::in(array_keys(SP::JENIS))],
            'masa' => ['required', 'integer', 'between:1,24'], 'catatan' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($d['keputusan'] === 'tolak') {
            $peringatan->update(['status' => 'ditolak', 'catatan' => $d['catatan'] ?? null, 'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
            $this->kabariPengusul($peringatan, '❌ Usulan teguran/SP untuk <b>' . e($peringatan->staff?->nama) . '</b> ditolak HRD.');
            return back()->with('ok', 'Usulan ditolak.');
        }
        $peringatan->fill(['jenis' => $d['jenis'], 'catatan' => $d['catatan'] ?? null, 'berlaku_sampai' => today()->addMonths((int) $d['masa'])]);
        if (in_array($d['jenis'], SP::BUTUH_REKTOR, true)) {
            $peringatan->update(['status' => 'menunggu_rektor']);
            Kabar::rektor('📝 ' . SP::JENIS[$peringatan->jenis] . ' untuk <b>' . e($peringatan->staff?->nama) . "</b> menunggu persetujuan Anda.\nPelanggaran: " . e($peringatan->pelanggaran),
                route('peringatan.show', $peringatan), "hrd-sp-{$peringatan->id}-rektor");
            return back()->with('ok', SP::SINGKAT[$d['jenis']] . ' diteruskan ke Rektor untuk disetujui.');
        }
        $saya = Staff::find($this->myStaffId());
        $this->terbitkan($peringatan, $saya?->nama ?? auth('pegawai')->user()?->name, $saya?->level ?: 'HRD', (int) $d['masa']);
        return back()->with('ok', SP::SINGKAT[$d['jenis']] . " terbit dengan nomor {$peringatan->nomor}.");
    }

    public function putuskan(Request $request, SP $peringatan)
    {
        abort_unless($this->rektor(), 403, 'Persetujuan SP2/SP3 hanya oleh Rektor.');
        abort_unless($peringatan->status === 'menunggu_rektor', 422, 'Surat ini sudah diputuskan.');
        $d = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:1000']]);
        if ($d['keputusan'] === 'tolak') {
            $peringatan->update(['status' => 'ditolak', 'catatan' => trim($peringatan->catatan . "\nRektor: " . ($d['catatan'] ?? 'ditolak')),
                'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
            Kabar::hrd('❌ ' . SP::JENIS[$peringatan->jenis] . ' untuk <b>' . e($peringatan->staff?->nama) . '</b> ditolak Rektor.', route('peringatan.show', $peringatan), "hrd-sp-{$peringatan->id}-tolak");
            $this->kabariPengusul($peringatan, '❌ ' . SP::JENIS[$peringatan->jenis] . ' untuk <b>' . e($peringatan->staff?->nama) . '</b> ditolak Rektor.');
            return back()->with('ok', 'Surat ditolak.');
        }
        $saya = Staff::find($this->myStaffId());
        $masa = $peringatan->berlaku_sampai ? max(1, (int) round(today()->diffInMonths($peringatan->berlaku_sampai))) : SP::masaBulan();
        $this->terbitkan($peringatan, $saya?->nama ?? auth('pegawai')->user()?->name, 'Rektor', $masa);
        return back()->with('ok', SP::SINGKAT[$peringatan->jenis] . " disetujui dan terbit dengan nomor {$peringatan->nomor}.");
    }

    public function batal(SP $peringatan)
    {
        abort_unless($this->isAdmin() || $this->myStaffIds()->contains($peringatan->diusulkan_oleh), 403);
        abort_unless(in_array($peringatan->status, ['usulan', 'menunggu_rektor'], true), 422, 'Surat yang sudah terbit tidak bisa dibatalkan.');
        $peringatan->update(['status' => 'dibatalkan']);
        return back()->with('ok', 'Usulan dibatalkan.');
    }

    // Pegawai menyatakan sudah menerima & membaca surat
    public function baca(SP $peringatan)
    {
        abort_unless(Staff::akunSatuOrang($peringatan->staff_id)->intersect($this->myStaffIds())->isNotEmpty(), 403);
        abort_unless($peringatan->status === 'terbit', 422);
        $peringatan->dibaca_pada ??= now();
        $peringatan->save();
        return back()->with('ok', 'Terima kasih, surat telah dinyatakan dibaca.');
    }

    public function cetak(SP $peringatan)
    {
        $this->bolehLihat($peringatan);
        abort_unless($peringatan->status === 'terbit', 404);
        $qr = base64_encode(\Endroid\QrCode\Builder\Builder::create()->data(route('peringatan.validasi', $peringatan->kode_validasi))->size(240)->margin(0)->build()->getString());
        return $this->unduhPdf('peringatan.cetak', ['sp' => $peringatan->load('staff'), 'qr' => $qr, 'kota' => Pengaturan::nilai('kota', 'Palembang')], 'Surat-Peringatan-' . $peringatan->staff?->nama);
    }

    // Halaman publik tujuan QR: hanya ringkasan
    public function validasi(string $kode)
    {
        return view('peringatan.validasi', ['sp' => SP::with('staff')->where('kode_validasi', $kode)->where('status', 'terbit')->first()]);
    }

    private function terbitkan(SP $sp, ?string $nama, string $jabatan, int $masa): void
    {
        $sp->fill(['status' => 'terbit', 'nomor' => SP::nomorBaru($sp->jenis), 'tanggal' => today(), 'berlaku_sampai' => today()->addMonths($masa),
            'penandatangan' => $nama, 'jabatan_penandatangan' => $jabatan, 'kode_validasi' => SP::kodeBaru(),
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()])->save();
        // Pegawai menerima surat di akunnya; pengusul diberi tahu surat sudah terbit
        Kabar::pegawai([$sp->staff_id], '⚠️ Anda menerima <b>' . SP::JENIS[$sp->jenis] . "</b>\nNomor: {$sp->nomor}\nMohon dibaca dan dikonfirmasi di aplikasi HRD.",
            route('peringatan.show', $sp), "hrd-sp-{$sp->id}-terbit");
        $this->kabariPengusul($sp, '✅ ' . SP::JENIS[$sp->jenis] . ' untuk <b>' . e($sp->staff?->nama) . "</b> sudah terbit.\nNomor: {$sp->nomor}");
    }

    private function kabariPengusul(SP $sp, string $pesan): void
    {
        if ($sp->diusulkan_oleh && $sp->diusulkan_oleh !== $this->myStaffId()) {
            Kabar::pegawai([$sp->diusulkan_oleh], $pesan, route('peringatan.show', $sp), "hrd-sp-{$sp->id}-{$sp->status}-pengusul");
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

    // HRD: semua pegawai aktif; atasan: bawahan langsungnya
    private function bolehDiusulkan()
    {
        return ($this->isAdmin() ? Staff::aktif() : Staff::aktif()->whereIn('atasan_id', $this->myStaffIds()))
            ->whereNotNull('nip')->orderBy('nama')->get(['id', 'nama', 'nip', 'divisi', 'level'])->unique('nip')->values();
    }

    private function bolehLihat(SP $sp): void
    {
        $mine = $this->myStaffIds();
        abort_unless($this->isAdmin() || $this->rektor() || $mine->contains($sp->diusulkan_oleh)
            // pegawai yang bersangkutan baru melihat suratnya setelah terbit
            || (Staff::akunSatuOrang($sp->staff_id)->intersect($mine)->isNotEmpty() && $sp->status === 'terbit') || $this->bawahanIds()->contains($sp->staff_id), 403);
    }
}
