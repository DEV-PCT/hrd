<?php

namespace App\Http\Controllers;

use App\Mail\PesanRekrutmen;
use App\Models\JalurSeleksi;
use App\Models\Lowongan;
use App\Models\LowonganTahap;
use App\Models\Pejabat;
use App\Models\Pelamar;
use App\Models\PelamarBerkas;
use App\Models\PelamarNilai;
use App\Models\PermintaanPegawai;
use App\Models\TahapSeleksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// Rekrutmen (HRD): jalur & tahap seleksi, lowongan, papan seleksi pelamar, nilai per tahap, usulan ke Rektor.
// Keputusan akhir oleh Rektor (peran 'rektor' = penandatangan dokumen).
class RekrutmenController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::rekrutmen() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur rekrutmen belum aktif: migrasi database belum dijalankan.');
        });
    }

    // ---------- Lowongan ----------

    public function index()
    {
        $this->hrd();
        $lowongan = Lowongan::withCount(['pelamar', 'pelamar as proses_count' => fn ($q) => $q->whereIn('status', ['Baru', 'Proses', 'Cadangan']),
            'pelamar as diterima_count' => fn ($q) => $q->where('status', 'Diterima'), 'pelamar as baru_count' => fn ($q) => $q->where('status', 'Baru')])
            ->orderByRaw("field(status, 'buka', 'draf', 'tutup', 'selesai')")->latest('id')->get();
        return view('rekrutmen.index', [
            'lowongan' => $lowongan,
            'usulan' => Pelamar::where('status', 'Diusulkan')->count(),
        ]);
    }

    public function create(Request $request)
    {
        $this->hrd();
        $l = new Lowongan(['kategori' => 'tendik', 'jumlah' => 1, 'status' => 'draf', 'berkas_wajib' => Lowongan::BERKAS_BAWAAN]);
        // Dari permintaan pegawai yang sudah disetujui Rektor: isi otomatis dari formulirnya
        if ($request->filled('permintaan') && \App\Support\Fitur::permintaan()) {
            $r = PermintaanPegawai::where('status', 'Disetujui')->findOrFail($request->permintaan);
            $kual = collect([
                $r->pendidikan ? "Pendidikan: {$r->pendidikan}" : null,
                $r->pengalaman ? "Pengalaman: {$r->pengalaman}" : null,
                $r->usia() ? "Usia: {$r->usia()}" : null,
                $r->jenis_kelamin ? "Jenis kelamin: {$r->jenis_kelamin}" : null,
                $r->status_nikah ? "Status: {$r->status_nikah}" : null,
                $r->kemampuan ? "Kemampuan lainnya: {$r->kemampuan}" : null,
            ])->filter()->map(fn ($x) => "- $x")->implode("\n");
            $l->fill(['judul' => $r->jabatan, 'kategori' => $r->kategori, 'unit' => $r->divisi, 'jumlah' => $r->jumlah,
                'deskripsi' => $r->deskripsi, 'kualifikasi' => $kual, 'permintaan_pegawai_id' => $r->id]);
        }
        return view('rekrutmen.lowongan-form', ['l' => $l, 'jalur' => JalurSeleksi::where('aktif', true)->get()]);
    }

    public function store(Request $request)
    {
        $this->hrd();
        $data = $this->validasiLowongan($request);
        $r = $request->filled('permintaan_pegawai_id') && \App\Support\Fitur::permintaan()
            ? PermintaanPegawai::whereIn('status', ['Disetujui', 'Diproses'])->findOrFail($request->permintaan_pegawai_id) : null;
        $l = Lowongan::create($data + ['kode' => Lowongan::kodeBaru(), 'dibuat_oleh' => auth('pegawai')->user()?->name, 'permintaan_pegawai_id' => $r?->id]);
        $r?->update(['status' => 'Diproses']);
        if ($l->jalur) $l->salinTahap($l->jalur);
        return redirect()->route('rekrutmen.lowongan.edit', $l)->with('ok', 'Lowongan dibuat. Tahap seleksi disalin dari ' . ($l->jalur->nama ?? 'jalur') . ' dan bisa disesuaikan di bawah.');
    }

    public function edit(Lowongan $lowongan)
    {
        $this->hrd();
        return view('rekrutmen.lowongan-form', ['l' => $lowongan->load('tahap'), 'jalur' => JalurSeleksi::where('aktif', true)->get()]);
    }

    public function update(Request $request, Lowongan $lowongan)
    {
        $this->hrd();
        $data = $this->validasiLowongan($request);
        unset($data['jalur_seleksi_id']);   // tahap sudah disalin; ubah tahap langsung di bawah
        $lowongan->update($data);
        return back()->with('ok', 'Lowongan disimpan.');
    }

    private function validasiLowongan(Request $request): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(JalurSeleksi::KATEGORI))],
            'jalur_seleksi_id' => ['nullable', 'exists:jalur_seleksi,id'],
            'unit' => ['nullable', 'string', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:500'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'kualifikasi' => ['nullable', 'string', 'max:5000'],
            'berkas_wajib' => ['nullable', 'string', 'max:1000'],
            'buka' => ['nullable', 'date'],
            'tutup' => ['nullable', 'date', 'after_or_equal:buka'],
            'status' => ['required', Rule::in(array_keys(Lowongan::STATUS))],
        ]);
        // Satu berkas per baris
        $data['berkas_wajib'] = collect(preg_split('/\r?\n/', $data['berkas_wajib'] ?? ''))->map(fn ($b) => trim($b))->filter()->unique()->values()->all() ?: null;
        return $data;
    }

    // ---------- Tahap (master jalur & per lowongan) ----------

    public function jalur()
    {
        $this->hrd();
        return view('rekrutmen.jalur', ['jalur' => JalurSeleksi::with('tahap')->get()]);
    }

    public function simpanJalur(Request $request, ?JalurSeleksi $jalur = null)
    {
        $this->hrd();
        $data = $request->validate(['nama' => ['required', 'string', 'max:100'], 'kategori' => ['required', Rule::in(array_keys(JalurSeleksi::KATEGORI))], 'keterangan' => ['nullable', 'string', 'max:255']]);
        $data['aktif'] = $request->boolean('aktif', true);
        $jalur?->exists ? $jalur->update($data) : JalurSeleksi::create($data);
        return back()->with('ok', "Jalur {$data['nama']} disimpan.");
    }

    public function terapkanSop(JalurSeleksi $jalur)
    {
        $this->hrd();
        $jalur->terapkanSop();
        return back()->with('ok', "Tahap {$jalur->nama} diganti dengan susunan SOP.");
    }

    // Cetak Form Proses Lamaran Kerja (format SOP)
    public function cetakForm(Pelamar $pelamar)
    {
        $this->hrd(true);
        $pelamar->load(['lowongan.tahap', 'berkas', 'nilai.tahap']);
        return view('rekrutmen.form-lamaran', ['p' => $pelamar]);
    }

    // $milik: 'jalur' (master) atau 'lowongan'
    public function tambahTahap(Request $request, string $milik, int $id)
    {
        $this->hrd();
        $data = $this->validasiTahap($request);
        $induk = $milik === 'jalur' ? JalurSeleksi::findOrFail($id) : Lowongan::findOrFail($id);
        $data['urutan'] ??= (int) $induk->tahap()->max('urutan') + 1;
        $induk->tahap()->create($data);
        return back()->with('ok', "Tahap {$data['nama']} ditambahkan.");
    }

    public function ubahTahap(Request $request, string $milik, int $tahap)
    {
        $this->hrd();
        $t = ($milik === 'jalur' ? TahapSeleksi::class : LowonganTahap::class)::findOrFail($tahap);
        $t->update($this->validasiTahap($request));
        return back()->with('ok', "Tahap {$t->nama} disimpan.");
    }

    public function hapusTahap(string $milik, int $tahap)
    {
        $this->hrd();
        $t = ($milik === 'jalur' ? TahapSeleksi::class : LowonganTahap::class)::findOrFail($tahap);
        if ($t instanceof LowonganTahap && PelamarNilai::where('lowongan_tahap_id', $t->id)->whereNotNull('dinilai_pada')->exists()) {
            return back()->withErrors("Tahap {$t->nama} sudah berisi nilai pelamar, tidak bisa dihapus.");
        }
        if ($t instanceof LowonganTahap) Pelamar::where('lowongan_tahap_id', $t->id)->update(['lowongan_tahap_id' => null]);
        $t->delete();
        return back()->with('ok', 'Tahap dihapus.');
    }

    private function validasiTahap(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jenis_nilai' => ['required', Rule::in(array_keys(TahapSeleksi::JENIS))],
            'batas_lulus' => ['nullable', 'numeric', 'between:0,100'],
            'bobot' => ['nullable', 'integer', 'between:0,100'],
            'penilai' => ['nullable', 'string', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['bobot'] = in_array($data['jenis_nilai'], ['lulus', 'disc']) ? 0 : (int) ($data['bobot'] ?? 0);
        if (in_array($data['jenis_nilai'], ['lulus', 'disc'])) $data['batas_lulus'] = null;
        $data['wajib'] = $request->boolean('wajib');
        return $data;
    }

    // ---------- Papan seleksi & pelamar ----------

    public function papan(Request $request, Lowongan $lowongan)
    {
        $this->hrd();
        $lowongan->load('tahap');
        $pelamar = $lowongan->pelamar()->with(['nilai.tahap'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$request->q}%")->orWhere('kode', 'like', "%{$request->q}%")))
            ->orderByDesc('nilai_akhir')->orderBy('id')->get();
        return view('rekrutmen.papan', ['l' => $lowongan, 'pelamar' => $pelamar]);
    }

    public function pelamar(Pelamar $pelamar)
    {
        $this->hrd(true);
        $pelamar->load(['lowongan.tahap', 'berkas', 'nilai.tahap']);
        return view('rekrutmen.pelamar', ['p' => $pelamar, 'rektor' => $this->rektor()]);
    }

    public function berkas(PelamarBerkas $berkas)
    {
        $this->hrd(true);
        abort_unless(Storage::exists($berkas->berkas), 404);
        return Storage::response($berkas->berkas, $berkas->nama_berkas);
    }

    // Jadwal tahap untuk banyak pelamar sekaligus + email undangan
    public function jadwal(Request $request, Lowongan $lowongan)
    {
        $this->hrd();
        $data = $request->validate([
            'pelamar' => ['required', 'array'], 'pelamar.*' => ['integer'],
            'lowongan_tahap_id' => ['required', Rule::exists('lowongan_tahap', 'id')->where('lowongan_id', $lowongan->id)],
            'jadwal' => ['required', 'date'], 'tempat' => ['required', 'string', 'max:255'], 'pesan' => ['nullable', 'string', 'max:1000'],
        ], ['pelamar.required' => 'Pilih (centang) pelamar yang dijadwalkan.']);
        $tahap = LowonganTahap::find($data['lowongan_tahap_id']);
        $terkirim = 0;
        $daftar = $lowongan->pelamar()->whereIn('id', $data['pelamar'])->whereNotIn('status', Pelamar::SELESAI)->get();
        foreach ($daftar as $p) {
            PelamarNilai::updateOrCreate(['pelamar_id' => $p->id, 'lowongan_tahap_id' => $tahap->id], ['jadwal' => $data['jadwal'], 'tempat' => $data['tempat']]);
            $p->update(['lowongan_tahap_id' => $tahap->id, 'status' => $p->status === 'Baru' ? 'Proses' : $p->status]);
            $jam = \Carbon\Carbon::parse($data['jadwal'])->translatedFormat('l, d F Y \p\u\k\u\l H:i');
            $terkirim += PesanRekrutmen::kirim($p, 'Undangan ' . $tahap->nama, array_filter([
                "Anda diundang mengikuti tahap {$tahap->nama} pada:\n{$jam}\nTempat: {$data['tempat']}",
                $data['pesan'] ?? null,
                'Mohon hadir 15 menit sebelum jadwal dan membawa kartu identitas.',
            ])) ? 1 : 0;
        }
        return back()->with('ok', "{$daftar->count()} pelamar dijadwalkan untuk {$tahap->nama}; {$terkirim} email undangan terkirim.");
    }

    public function nilai(Request $request, Pelamar $pelamar, LowonganTahap $tahap)
    {
        $this->hrd();
        abort_unless($tahap->lowongan_id === $pelamar->lowongan_id, 404);
        $aturan = ['catatan' => ['nullable', 'string', 'max:255']];
        $aturan += match ($tahap->jenis_nilai) {
            'angka' => ['nilai' => ['required', 'numeric', 'between:0,100']],
            'lulus' => ['hasil' => ['required', Rule::in(['lulus', 'tidak'])]],
            'disc' => ['disc' => ['required', 'regex:/^[DISCdisc]{1,4}$/'], 'skor' => ['nullable', 'array'], 'skor.*' => ['nullable', 'integer', 'between:0,100']],
            'wawancara' => ['aspek' => ['required', 'array'], 'aspek.*' => ['required', 'integer', 'between:1,5']],
        };
        $data = $request->validate($aturan, ['disc.regex' => 'Profil DISC hanya berisi huruf D, I, S, C (mis. D, DI, SC).']);

        $isi = ['catatan' => $data['catatan'] ?? null, 'dinilai_oleh' => auth('pegawai')->user()?->name, 'dinilai_pada' => now()];
        $isi += match ($tahap->jenis_nilai) {
            'angka' => ['nilai' => $data['nilai']],
            'lulus' => ['hasil' => $data['hasil']],
            'disc' => ['disc' => strtoupper($data['disc']), 'rincian' => array_filter($data['skor'] ?? [], fn ($v) => $v !== null)],
            'wawancara' => ['rincian' => $data['aspek'], 'nilai' => round(collect($data['aspek'])->avg() / 5 * 100, 2)],
        };
        $n = PelamarNilai::updateOrCreate(['pelamar_id' => $pelamar->id, 'lowongan_tahap_id' => $tahap->id], $isi);
        $pelamar->update(['nilai_akhir' => $pelamar->hitungNilaiAkhir(), 'status' => $pelamar->status === 'Baru' ? 'Proses' : $pelamar->status]);

        $lulus = $n->load('tahap')->lulus();
        return back()->with('ok', "Nilai {$tahap->nama} disimpan" . ($lulus === false ? ' — di bawah batas lulus.' : '.'));
    }

    // Aksi status: lanjut ke tahap berikutnya, tidak lolos, cadangan, usulkan ke Rektor, mundur, aktifkan kembali
    public function status(Request $request, Pelamar $pelamar)
    {
        $this->hrd();
        $aksi = $request->validate(['aksi' => ['required', Rule::in(['lanjut', 'tidak_lolos', 'cadangan', 'usulkan', 'mundur', 'aktifkan'])], 'catatan' => ['nullable', 'string', 'max:255']])['aksi'];
        $pelamar->load(['lowongan.tahap', 'nilai.tahap']);
        $tahapan = $pelamar->lowongan->tahap;
        $nilaiDi = fn ($t) => $pelamar->nilai->firstWhere('lowongan_tahap_id', $t->id);

        switch ($aksi) {
            case 'lanjut':
                $kini = $pelamar->tahap;
                if ($kini && $kini->wajib && $nilaiDi($kini)?->lulus() !== true) {
                    return back()->withErrors("Tahap {$kini->nama} belum dinilai atau belum memenuhi batas lulus.");
                }
                $berikut = $kini ? $tahapan->first(fn ($t) => [$t->urutan, $t->id] > [$kini->urutan, $kini->id]) : null;
                $pelamar->update(['lowongan_tahap_id' => $berikut?->id, 'status' => 'Proses']);
                $pesan = $berikut ? "Lanjut ke tahap {$berikut->nama}." : 'Semua tahap selesai; siap diusulkan ke Rektor.';
                break;
            case 'tidak_lolos':
                $pelamar->update(['status' => 'Tidak Lolos', 'catatan' => $request->catatan]);
                PesanRekrutmen::kirim($pelamar, 'Hasil seleksi', ['Terima kasih telah mengikuti seleksi. Dengan berat hati kami sampaikan bahwa Anda belum lolos pada tahap ' . ($pelamar->tahap->nama ?? 'seleksi') . '.', 'Semoga sukses untuk kesempatan berikutnya.']);
                $pesan = 'Pelamar ditandai tidak lolos; email pemberitahuan dikirim.';
                break;
            case 'cadangan':
                $pelamar->update(['status' => 'Cadangan', 'catatan' => $request->catatan]);
                $pesan = 'Pelamar dijadikan cadangan.';
                break;
            case 'usulkan':
                $kurang = $tahapan->filter(fn ($t) => $t->wajib && $nilaiDi($t)?->lulus() !== true);
                if ($kurang->isNotEmpty()) return back()->withErrors('Belum bisa diusulkan; tahap wajib belum lulus: ' . $kurang->pluck('nama')->join(', ') . '.');
                $pelamar->update(['status' => 'Diusulkan', 'lowongan_tahap_id' => null, 'catatan' => $request->catatan]);
                $pesan = 'Pelamar diusulkan ke Rektor untuk diputuskan.';
                break;
            case 'mundur':
                $pelamar->update(['status' => 'Mundur', 'catatan' => $request->catatan]);
                $pesan = 'Pelamar ditandai mengundurkan diri.';
                break;
            default: // aktifkan kembali (salah tandai / cadangan dipanggil)
                $pelamar->update(['status' => 'Proses', 'diputuskan_oleh' => null, 'diputuskan_pada' => null]);
                $pesan = 'Pelamar diaktifkan kembali.';
        }
        return back()->with('ok', $pesan);
    }

    // ---------- Keputusan Rektor ----------

    public function keputusan()
    {
        abort_unless($this->rektor() || $this->isAdmin(), 403);
        $usulan = Pelamar::with(['lowongan', 'nilai.tahap'])->where('status', 'Diusulkan')->orderBy('lowongan_id')->orderByDesc('nilai_akhir')->get();
        $riwayat = Pelamar::with('lowongan')->whereIn('status', ['Diterima', 'Ditolak'])->whereNotNull('diputuskan_pada')->latest('diputuskan_pada')->limit(20)->get();
        return view('rekrutmen.keputusan', ['usulan' => $usulan, 'riwayat' => $riwayat, 'rektor' => $this->rektor()]);
    }

    public function putuskan(Request $request, Pelamar $pelamar)
    {
        abort_unless($this->rektor(), 403, 'Keputusan penerimaan hanya oleh Rektor.');
        abort_unless($pelamar->status === 'Diusulkan', 422, 'Pelamar ini tidak sedang diusulkan.');
        $data = $request->validate(['keputusan' => ['required', Rule::in(['terima', 'tolak'])], 'catatan' => ['nullable', 'string', 'max:255']]);
        $terima = $data['keputusan'] === 'terima';
        $pelamar->update(['status' => $terima ? 'Diterima' : 'Ditolak', 'catatan' => $data['catatan'] ?? $pelamar->catatan,
            'diputuskan_oleh' => auth('pegawai')->user()?->name, 'diputuskan_pada' => now()]);
        PesanRekrutmen::kirim($pelamar, $terima ? 'Selamat, Anda diterima' : 'Hasil seleksi', $terima
            ? ['Selamat! Berdasarkan hasil seluruh tahap seleksi, Anda dinyatakan DITERIMA.', 'HRD akan menghubungi Anda untuk penawaran kerja dan proses selanjutnya.']
            : ['Terima kasih telah mengikuti seluruh tahap seleksi. Dengan berat hati kami sampaikan bahwa Anda belum dapat kami terima pada kesempatan ini.', 'Semoga sukses untuk kesempatan berikutnya.']);
        return back()->with('ok', "{$pelamar->nama} " . ($terima ? 'diterima' : 'ditolak') . '; email pemberitahuan dikirim.');
    }

    // ---------- Akses ----------

    private function rektor(): bool
    {
        return Pejabat::peranDari($this->myStaffIds())->contains('rektor');
    }

    // HRD; $lihat = Rektor juga boleh melihat detail pelamar & berkasnya
    private function hrd(bool $lihat = false): void
    {
        abort_unless($this->isAdmin() || ($lihat && $this->rektor()), 403);
    }
}
