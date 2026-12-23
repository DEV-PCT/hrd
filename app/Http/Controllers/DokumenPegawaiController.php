<?php

namespace App\Http\Controllers;

use App\Models\DokumenPegawai;
use App\Models\JenisDokumen;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// Dokumen pribadi pegawai: unggah/unduh/hapus (HRD atau pemiliknya), master jenis dokumen (HRD),
// dan pemantauan SK jabatan/kontrak yang habis berlaku ≤ 2 bulan.
class DokumenPegawaiController extends Controller
{
    public function __construct()
    {
        // Kode bisa sudah di-deploy sebelum migrasi dijalankan: tampilkan pesan, bukan error 500
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::dokumen() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur dokumen pegawai belum aktif: migrasi database belum dijalankan.');
        });
    }

    // ---------- Dokumen per pegawai ----------

    public function store(Request $request, Staff $staff)
    {
        $this->bolehKelola($staff);
        abort_unless($staff->nip, 422, 'Pegawai ini belum punya NIP, dokumen belum bisa disimpan.');
        $jenis = JenisDokumen::where('aktif', true)->findOrFail($request->jenis_dokumen_id);

        // PKWTT / pegawai tetap: dokumen dipantau tanpa tanggal akhir (berlaku_sampai kosong)
        $tanpaBatas = $jenis->pantau_berlaku && $request->boolean('tanpa_batas');
        $data = $request->validate([
            'jenis_dokumen_id' => ['required'],
            'berkas' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
            'nomor' => ['nullable', 'string', 'max:100'],
            'berlaku_mulai' => ['nullable', 'date'],
            'berlaku_sampai' => $tanpaBatas ? ['exclude'] : [$jenis->pantau_berlaku ? 'required' : 'nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [], ['berkas' => 'berkas', 'berlaku_sampai' => 'berlaku sampai', 'berlaku_mulai' => 'berlaku mulai']);

        $file = $request->file('berkas');
        DokumenPegawai::create([
            'nip' => $staff->nip, 'staff_id' => $staff->id, 'jenis_dokumen_id' => $jenis->id,
            'nomor' => $data['nomor'] ?? null, 'berlaku_mulai' => $data['berlaku_mulai'] ?? null,
            'berlaku_sampai' => $data['berlaku_sampai'] ?? null, 'catatan' => $data['catatan'] ?? null,
            'berkas' => $file->store('dokumen-pegawai/' . preg_replace('/[^A-Za-z0-9.]/', '_', $staff->nip)),
            'nama_berkas' => mb_substr($file->getClientOriginalName(), 0, 255), 'ukuran' => $file->getSize(),
            'diunggah_oleh' => auth('pegawai')->user()?->name,
        ]);

        return back()->with('ok', "Dokumen {$jenis->nama} diunggah.");
    }

    public function unduh(DokumenPegawai $dokumen)
    {
        $this->bolehLihat($dokumen);
        abort_unless(Storage::exists($dokumen->berkas), 404);
        // Berkas diambil dari disk (Google Drive) oleh aplikasi; pengguna tidak perlu akses Drive
        return Storage::response($dokumen->berkas, $dokumen->nama_berkas);
    }

    public function destroy(DokumenPegawai $dokumen)
    {
        abort_unless($this->isAdmin(), 403);   // hanya HRD yang boleh menghapus arsip
        Storage::delete($dokumen->berkas);
        $dokumen->delete();
        return back()->with('ok', 'Dokumen dihapus.');
    }

    // Daftar SK jabatan / kontrak yang sudah habis atau habis ≤ 2 bulan lagi (semua pegawai aktif)
    public function pantau()
    {
        abort_unless($this->isAdmin(), 403);
        return view('dokumen.pantau', ['dokumen' => DokumenPegawai::akanHabis()]);
    }

    // ---------- Master jenis dokumen (HRD) ----------

    public function jenis()
    {
        abort_unless($this->isAdmin(), 403);
        return view('dokumen.jenis', ['jenis' => JenisDokumen::withCount('dokumen')->orderBy('urutan')->orderBy('nama')->get()]);
    }

    public function simpanJenis(Request $request, ?JenisDokumen $jenis = null)
    {
        abort_unless($this->isAdmin(), 403);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('jenis_dokumen', 'nama')->ignore($jenis?->id)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
        foreach (['wajib', 'pakai_nomor', 'pantau_berlaku', 'aktif'] as $k) $data[$k] = $request->boolean($k);
        $data['urutan'] ??= (int) JenisDokumen::max('urutan') + 1;

        $jenis?->exists ? $jenis->update($data) : JenisDokumen::create($data);
        return redirect()->route('dokumen.jenis')->with('ok', "Jenis dokumen {$data['nama']} disimpan.");
    }

    // ---------- Akses ----------

    // Pemilik = akun yang login punya NIP yang sama (satu orang bisa punya beberapa akun)
    private function milikSaya(?string $nip): bool
    {
        $saya = Staff::whereKey($this->myStaffId())->value('nip');
        return $nip && $saya && $saya === $nip;
    }

    private function bolehKelola(Staff $staff): void
    {
        abort_unless($this->isAdmin() || $this->milikSaya($staff->nip), 403);
    }

    private function bolehLihat(DokumenPegawai $d): void
    {
        abort_unless($this->isAdmin() || $this->milikSaya($d->nip), 403);
    }
}
