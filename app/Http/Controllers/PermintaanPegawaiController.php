<?php

namespace App\Http\Controllers;

use App\Models\JalurSeleksi;
use App\Models\Pejabat;
use App\Models\PermintaanPegawai;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Permintaan pegawai sesuai SOP Seleksi Rekrutmen: pemohon mengisi formulir → Rektor setuju/tolak → HRD membuka lowongan.
class PermintaanPegawaiController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::permintaan() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur permintaan pegawai belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $semua = $this->isAdmin() || $this->rektor();
        abort_unless($semua || $this->bolehAjukan(), 403);
        $status = $request->input('status', $semua ? 'Diajukan' : 'semua');
        $data = PermintaanPegawai::with('lowongan')
            ->when(!$semua, fn ($q) => $q->whereIn('staff_id', $this->myStaffIds()))
            ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(30)->withQueryString();
        $jumlah = PermintaanPegawai::when(!$semua, fn ($q) => $q->whereIn('staff_id', $this->myStaffIds()))
            ->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        return view('permintaan.index', ['data' => $data, 'status' => $status, 'jumlah' => $jumlah, 'semua' => $semua,
            'bolehAjukan' => $this->bolehAjukan()]);
    }

    public function create()
    {
        abort_unless($this->bolehAjukan(), 403);
        $s = Staff::find($this->myStaffId());
        return view('permintaan.form', ['r' => new PermintaanPegawai([
            'pemohon' => $s?->nama ?? auth('pegawai')->user()?->name, 'jabatan_pemohon' => $s?->level, 'divisi_pemohon' => $s?->divisi,
            'divisi' => $s?->divisi, 'jenis' => 'penambahan', 'status_kepegawaian' => 'kontrak', 'kategori' => 'tendik', 'level' => 'staf', 'jumlah' => 1,
        ])]);
    }

    public function store(Request $request)
    {
        abort_unless($this->bolehAjukan(), 403);
        $r = PermintaanPegawai::create($this->validasi($request) + ['kode' => PermintaanPegawai::kodeBaru(), 'staff_id' => $this->myStaffId(), 'status' => 'Diajukan']);
        return redirect()->route('permintaan.show', $r)->with('ok', "Permintaan {$r->kode} diajukan ke Rektor.");
    }

    public function show(PermintaanPegawai $permintaan)
    {
        $this->bolehLihat($permintaan);
        return view('permintaan.show', ['r' => $permintaan->load('lowongan'), 'rektor' => $this->rektor(), 'milik' => $this->milik($permintaan)]);
    }

    public function edit(PermintaanPegawai $permintaan)
    {
        $this->bolehUbah($permintaan);
        return view('permintaan.form', ['r' => $permintaan]);
    }

    public function update(Request $request, PermintaanPegawai $permintaan)
    {
        $this->bolehUbah($permintaan);
        $permintaan->update($this->validasi($request));
        return redirect()->route('permintaan.show', $permintaan)->with('ok', 'Permintaan disimpan.');
    }

    public function batal(PermintaanPegawai $permintaan)
    {
        $this->bolehUbah($permintaan);
        $permintaan->update(['status' => 'Dibatalkan']);
        return back()->with('ok', 'Permintaan dibatalkan.');
    }

    public function putuskan(Request $request, PermintaanPegawai $permintaan)
    {
        abort_unless($this->rektor(), 403, 'Persetujuan permintaan pegawai hanya oleh Rektor.');
        abort_unless($permintaan->status === 'Diajukan', 422, 'Permintaan ini sudah diputuskan.');
        $data = $request->validate(['keputusan' => ['required', Rule::in(['setuju', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:255']]);
        $setuju = $data['keputusan'] === 'setuju';
        $permintaan->update(['status' => $setuju ? 'Disetujui' : 'Ditolak', 'catatan' => $data['catatan'] ?? null,
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
        return back()->with('ok', "Permintaan {$permintaan->kode} " . ($setuju ? 'disetujui; HRD dapat membuka lowongan.' : 'ditolak.'));
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'pemohon' => ['required', 'string', 'max:150'],
            'jabatan_pemohon' => ['nullable', 'string', 'max:150'],
            'divisi_pemohon' => ['nullable', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(array_keys(PermintaanPegawai::JENIS))],
            'pengganti' => ['nullable', 'required_if:jenis,penggantian', 'string', 'max:150'],
            'status_kepegawaian' => ['required', Rule::in(array_keys(PermintaanPegawai::STATUS_KEPEGAWAIAN))],
            'kategori' => ['required', Rule::in(array_keys(JalurSeleksi::KATEGORI))],
            'jabatan' => ['required', 'string', 'max:150'],
            'level' => ['nullable', Rule::in(array_keys(PermintaanPegawai::LEVEL))],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100'],
            'tgl_mulai' => ['nullable', 'date'],
            'divisi' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'usia_min' => ['nullable', 'integer', 'between:17,70'],
            'usia_max' => ['nullable', 'integer', 'between:17,70', 'gte:usia_min'],
            'status_nikah' => ['nullable', 'string', 'max:30'],
            'pendidikan' => ['required', 'string', 'max:150'],
            'pengalaman' => ['nullable', 'string', 'max:255'],
            'kemampuan' => ['nullable', 'string', 'max:3000'],
        ], ['pengganti.required_if' => 'Isi nama pegawai yang digantikan.'], ['tgl_mulai' => 'tanggal mulai bekerja', 'usia_max' => 'usia maksimal']);
        if ($data['jenis'] !== 'penggantian') $data['pengganti'] = null;
        return $data;
    }

    private function rektor(): bool
    {
        return Pejabat::peranDari($this->myStaffIds())->contains('rektor');
    }

    private function bolehAjukan(): bool
    {
        return PermintaanPegawai::bolehAjukan($this->myStaffIds(), $this->isAdmin());
    }

    private function milik(PermintaanPegawai $r): bool
    {
        return $r->staff_id && $this->myStaffIds()->contains($r->staff_id);
    }

    private function bolehLihat(PermintaanPegawai $r): void
    {
        abort_unless($this->isAdmin() || $this->rektor() || $this->milik($r), 403);
    }

    // Pemohon (atau HRD) hanya bisa mengubah/membatalkan selama belum diputuskan Rektor
    private function bolehUbah(PermintaanPegawai $r): void
    {
        abort_unless($this->milik($r) || $this->isAdmin(), 403);
        abort_unless($r->status === 'Diajukan', 422, 'Permintaan yang sudah diputuskan tidak bisa diubah.');
    }
}
