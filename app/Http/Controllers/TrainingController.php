<?php

namespace App\Http\Controllers;

use App\Models\RiwayatTraining;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// Riwayat training pegawai: pegawai menambah sendiri di profilnya (status Menunggu), HRD memverifikasi (Disetujui/Ditolak).
// Yang sudah disetujui terkunci untuk pegawai; HRD tetap bisa mengubah/menghapus.
class TrainingController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::rekrutmen() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur riwayat training belum aktif: migrasi database belum dijalankan.');
        });
    }

    // Daftar & verifikasi (HRD)
    public function index(Request $request)
    {
        abort_unless($this->isAdmin(), 403);
        $status = $request->input('status', 'Menunggu');
        $data = RiwayatTraining::query()
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis))
            ->when($request->filled('tahun'), fn ($q) => $q->whereYear('tgl_mulai', $request->tahun))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$request->q}%")
                ->orWhere('penyelenggara', 'like', "%{$request->q}%")
                ->orWhereIn('nip', Staff::where('nama', 'like', "%{$request->q}%")->pluck('nip'))))
            ->latest('id')->paginate(30)->withQueryString();

        $nama = Staff::whereIn('nip', $data->pluck('nip')->unique())->orderByDesc('aktif')->orderBy('id')->get()->unique('nip')->keyBy('nip');
        $jumlah = RiwayatTraining::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $jam = (int) RiwayatTraining::where('status', 'Disetujui')->whereYear('tgl_mulai', now()->year)->sum('jam');

        return view('training.index', compact('data', 'nama', 'status', 'jumlah', 'jam'));
    }

    public function store(Request $request, Staff $staff)
    {
        $this->bolehKelola($staff->nip);
        abort_unless($staff->nip, 422, 'Pegawai ini belum punya NIP.');
        $data = $this->validasi($request);
        $admin = $this->isAdmin() && !$this->milikSaya($staff->nip);   // HRD menginput untuk orang lain → langsung disetujui

        $t = new RiwayatTraining($data + ['nip' => $staff->nip, 'staff_id' => $staff->id, 'diinput_oleh' => $this->namaSaya()]);
        if ($admin) $t->fill(['status' => 'Disetujui', 'diverifikasi_oleh' => $this->namaSaya(), 'diverifikasi_pada' => now()]);
        $this->simpanBerkas($request, $t);
        $t->save();

        return back()->with('ok', $admin ? 'Riwayat training ditambahkan.' : 'Riwayat training dikirim, menunggu verifikasi HRD.');
    }

    public function update(Request $request, RiwayatTraining $training)
    {
        $this->bolehUbah($training);
        $training->fill($this->validasi($request));
        // Pegawai mengubah data yang ditolak → kembali menunggu verifikasi
        if (!$this->isAdmin()) $training->fill(['status' => 'Menunggu', 'catatan_hrd' => null, 'diverifikasi_oleh' => null, 'diverifikasi_pada' => null]);
        $this->simpanBerkas($request, $training);
        $training->save();
        return back()->with('ok', 'Riwayat training diperbarui.');
    }

    public function destroy(RiwayatTraining $training)
    {
        $this->bolehUbah($training);
        if ($training->berkas) Storage::delete($training->berkas);
        $training->delete();
        return back()->with('ok', 'Riwayat training dihapus.');
    }

    public function verifikasi(Request $request, RiwayatTraining $training)
    {
        abort_unless($this->isAdmin(), 403);
        $data = $request->validate(['aksi' => ['required', Rule::in(['setujui', 'tolak'])], 'catatan_hrd' => [$request->aksi === 'tolak' ? 'required' : 'nullable', 'string', 'max:255']],
            ['catatan_hrd.required' => 'Tulis alasan penolakan supaya pegawai bisa memperbaiki.']);
        $training->update([
            'status' => $data['aksi'] === 'setujui' ? 'Disetujui' : 'Ditolak',
            'catatan_hrd' => $data['catatan_hrd'] ?? null,
            'diverifikasi_oleh' => $this->namaSaya(), 'diverifikasi_pada' => now(),
        ]);
        return back()->with('ok', "Training \"{$training->nama}\" " . strtolower($training->status) . '.');
    }

    public function berkas(RiwayatTraining $training)
    {
        abort_unless($this->isAdmin() || $this->milikSaya($training->nip), 403);
        abort_unless($training->berkas && Storage::exists($training->berkas), 404);
        return Storage::response($training->berkas, $training->nama_berkas);
    }

    // ---------- Bantuan ----------

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:200'],
            'jenis' => ['required', Rule::in(RiwayatTraining::JENIS)],
            'penyelenggara' => ['nullable', 'string', 'max:150'],
            'tingkat' => ['nullable', Rule::in(RiwayatTraining::TINGKAT)],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'jam' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'pembiayaan' => ['nullable', Rule::in(RiwayatTraining::PEMBIAYAAN)],
            'nomor_sertifikat' => ['nullable', 'string', 'max:100'],
            'berlaku_sampai' => ['nullable', 'date'],
            'berkas' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ], [], ['nama' => 'nama training', 'tgl_mulai' => 'tanggal mulai', 'tgl_selesai' => 'tanggal selesai', 'berkas' => 'sertifikat']);
    }

    private function simpanBerkas(Request $request, RiwayatTraining $t): void
    {
        if (!$request->hasFile('berkas')) return;
        if ($t->berkas) Storage::delete($t->berkas);
        $f = $request->file('berkas');
        $t->berkas = $f->store('training/' . preg_replace('/[^A-Za-z0-9.]/', '_', $t->nip));
        $t->nama_berkas = mb_substr($f->getClientOriginalName(), 0, 255);
    }

    private function namaSaya(): ?string
    {
        return auth('pegawai')->user()?->name;
    }

    private function milikSaya(?string $nip): bool
    {
        $saya = Staff::whereKey($this->myStaffId())->value('nip');
        return $nip && $saya && $saya === $nip;
    }

    private function bolehKelola(?string $nip): void
    {
        abort_unless($this->isAdmin() || $this->milikSaya($nip), 403);
    }

    // Pegawai hanya boleh mengubah/menghapus yang belum disetujui
    private function bolehUbah(RiwayatTraining $t): void
    {
        abort_unless($this->isAdmin() || ($this->milikSaya($t->nip) && $t->status !== 'Disetujui'), 403, 'Training yang sudah disetujui HRD tidak bisa diubah. Hubungi HRD.');
    }
}
