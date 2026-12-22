<?php

namespace App\Http\Controllers;

use App\Models\GajiPegawai;
use App\Models\GajiPeriode;
use App\Models\GajiSlip;
use App\Models\Pengaturan;
use App\Models\Staff;
use App\Support\Gaji;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Penggajian (HRD): pengaturan, master gaji, proses gaji bulanan, slip PDF. Pegawai melihat slipnya sendiri setelah periode dikunci.
class GajiController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            return \App\Support\Fitur::gaji() ? $next($request)
                : redirect()->route('dashboard')->withErrors('Fitur penggajian belum aktif: migrasi database belum dijalankan.');
        });
    }

    // ---------- Proses gaji ----------

    public function index()
    {
        $this->hrd();
        $periode = GajiPeriode::withCount('slip')->withSum('slip', 'bersih')->orderByDesc('tahun')->orderByDesc('bulan')->get();
        return view('gaji.index', ['periode' => $periode, 'master' => GajiPegawai::where('aktif', true)->count()]);
    }

    public function buatPeriode(Request $request)
    {
        $this->hrd();
        $d = $request->validate(['bulan' => ['required', 'date_format:Y-m'], 'hari_kerja' => ['required', 'integer', 'between:1,31']]);
        [$th, $bl] = array_map('intval', explode('-', $d['bulan']));
        $p = GajiPeriode::firstOrCreate(['tahun' => $th, 'bulan' => $bl], ['hari_kerja' => $d['hari_kerja']]);
        if ($p->terkunci()) return redirect()->route('gaji.periode', $p)->withErrors('Periode ini sudah dikunci.');
        $p->update(['hari_kerja' => $d['hari_kerja']]);
        $n = Gaji::hitungPeriode($p);
        // Isian dari pratinjau: angka yang beda dari hitungan otomatis disimpan sebagai koreksi manual, sama = kembali otomatis
        $ubah = 0;
        foreach ((array) $request->input('mengajar', []) as $nip => $v) {
            if (!$slip = $p->slip()->where('nip', $nip)->first()) continue;
            $auto = Gaji::mengajar($nip, $slip->staff_id);
            $isi = $slip->isian ?? [];
            foreach (['honor_mengajar' => 'honor', 'kewajiban_mengajar' => 'kurang'] as $k => $a) {
                $nilai = isset($v[$k]) && $v[$k] !== '' ? (int) preg_replace('/\D/', '', $v[$k]) : null;
                if ($nilai === null || $nilai === $auto[$a]) unset($isi[$k]); else $isi[$k] = $nilai;
            }
            if ($isi !== ($slip->isian ?? [])) {
                $slip->isian = $isi;
                Gaji::hitungSlip($slip, GajiPegawai::where('nip', $nip)->firstOrFail(), $p);
                $slip->save();
                $ubah++;
            }
        }
        return redirect()->route('gaji.periode', $p)->with('ok', "Gaji {$p->nama()} dihitung untuk $n pegawai" . ($ubah ? ", $ubah dosen dengan honor/kewajiban mengajar manual." : "."));
    }

    // Pratinjau sebelum proses: honor mengajar & kewajiban mengajar dosen bisa diubah manual dulu
    public function pratinjau(Request $request)
    {
        $this->hrd();
        $d = $request->validate(['bulan' => ['required', 'date_format:Y-m'], 'hari_kerja' => ['required', 'integer', 'between:1,31']]);
        [$th, $bl] = array_map('intval', explode('-', $d['bulan']));
        $ada = GajiPeriode::where(['tahun' => $th, 'bulan' => $bl])->first();
        if ($ada?->terkunci()) return redirect()->route('gaji.periode', $ada)->withErrors('Periode ini sudah dikunci.');
        $isian = $ada ? $ada->slip()->pluck('isian', 'nip') : collect();
        $master = GajiPegawai::where('aktif', true)->pluck('nip');
        $baris = Staff::perOrang(Staff::aktif()->whereIn('nip', $master))->map(function ($s) use ($isian) {
            $m = Gaji::mengajar($s->nip, $s->id);
            $i = $isian[$s->nip] ?? [];
            return (object) [...$m, 'nip' => $s->nip, 'nama' => $s->nama, 'divisi' => $s->divisi,
                'isi_honor' => $i['honor_mengajar'] ?? null, 'isi_kurang' => $i['kewajiban_mengajar'] ?? null];
        })->filter(fn ($x) => $x->sks !== null)->sortBy('nama')->values();
        return view('gaji.pratinjau', ['d' => $d, 'nama' => GajiPeriode::make(['tahun' => $th, 'bulan' => $bl])->nama(), 'baris' => $baris,
            'jumlah' => Staff::jumlahOrang(Staff::aktif()->whereIn('nip', $master)), 'ada' => $ada]);
    }

    public function periode(Request $request, GajiPeriode $periode)
    {
        $this->hrd();
        $slip = $periode->slip()->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$request->q}%")->orWhere('nip', 'like', "%{$request->q}%")->orWhere('divisi', 'like', "%{$request->q}%")))->get();
        return view('gaji.periode', ['p' => $periode, 'slip' => $slip, 'belumMaster' => $this->belumMaster()]);
    }

    public function hitungUlang(Request $request, GajiPeriode $periode)
    {
        $this->hrd();
        $periode->update($request->validate(['hari_kerja' => ['required', 'integer', 'between:1,31']]));
        $n = Gaji::hitungPeriode($periode);
        return back()->with('ok', "Dihitung ulang untuk $n pegawai (koreksi manual tetap dipakai).");
    }

    public function kunci(GajiPeriode $periode)
    {
        $this->hrd();
        $kunci = !$periode->terkunci();
        $periode->update($kunci ? ['status' => 'kunci', 'dikunci_oleh' => auth('pegawai')->user()?->name, 'dikunci_pada' => now()]
            : ['status' => 'draf', 'dikunci_oleh' => null, 'dikunci_pada' => null]);
        return back()->with('ok', $kunci ? 'Periode dikunci; slip bisa dilihat pegawai di Dashboard Saya.' : 'Kunci dibuka; slip disembunyikan dari pegawai sampai dikunci lagi.');
    }

    public function hapusPeriode(GajiPeriode $periode)
    {
        $this->hrd();
        abort_if($periode->terkunci(), 422, 'Buka kunci dulu sebelum menghapus.');
        $nama = $periode->nama();
        $periode->delete();
        return redirect()->route('gaji.index')->with('ok', "Periode $nama dihapus.");
    }

    // Koreksi manual satu slip (bulan ini saja)
    public function ubahSlip(Request $request, GajiSlip $slip)
    {
        $this->hrd();
        abort_if($slip->periode->terkunci(), 422, 'Periode sudah dikunci.');
        $d = $request->validate([
            'tunjangan_tidak_tetap' => ['nullable', 'integer', 'min:0'], 'honor_mengajar' => ['nullable', 'integer', 'min:0'],
            'kewajiban_mengajar' => ['nullable', 'integer', 'min:0'], 'keterlambatan' => ['nullable', 'integer', 'min:0'],
            'checkin_kali' => ['nullable', 'integer', 'min:0', 'max:31'], 'potongan_lain' => ['nullable', 'integer', 'min:0'],
            'ket_lain' => ['nullable', 'string', 'max:60'],
        ]);
        $slip->isian = array_filter($d, fn ($v) => $v !== null && $v !== '');
        $g = GajiPegawai::where('nip', $slip->nip)->firstOrFail();
        Gaji::hitungSlip($slip, $g, $slip->periode);
        $slip->save();
        return back()->with('ok', "Slip {$slip->nama} diperbarui.");
    }

    // ---------- Slip PDF (HRD, atau pegawai pemilik setelah periode dikunci) ----------

    public function pdf(GajiSlip $slip)
    {
        $milik = Staff::whereIn('id', $this->myStaffIds())->where('nip', $slip->nip)->exists();
        abort_unless($this->isAdmin() || ($milik && $slip->periode->terkunci()), 403);
        $nama = 'Slip Gaji ' . $slip->periode->nama() . ' - ' . $slip->nama . '.pdf';
        return Pdf::loadView('gaji.slip', ['s' => $slip, 'p' => $slip->periode])->setPaper('a4')->stream($nama);
    }

    public function saya()
    {
        $nip = Staff::whereIn('id', $this->myStaffIds())->whereNotNull('nip')->value('nip');
        $slip = $nip ? GajiSlip::with('periode')->where('nip', $nip)->whereHas('periode', fn ($q) => $q->where('status', 'kunci'))
            ->get()->sortByDesc(fn ($s) => $s->periode->tahun * 100 + $s->periode->bulan) : collect();
        return view('gaji.saya', ['slip' => $slip]);
    }

    // ---------- Master gaji ----------

    public function master(Request $request)
    {
        $this->hrd();
        $staff = Staff::perOrang(Staff::aktif()->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$request->q}%")->orWhere('nip', 'like', "%{$request->q}%")->orWhere('divisi', 'like', "%{$request->q}%"))));
        $master = GajiPegawai::whereIn('nip', $staff->pluck('nip'))->get()->keyBy('nip');
        if ($request->input('isi') === 'belum') $staff = $staff->reject(fn ($s) => isset($master[$s->nip]))->values();
        return view('gaji.master', ['staff' => $staff, 'master' => $master]);
    }

    public function simpanMaster(Request $request, string $nip)
    {
        $this->hrd();
        abort_unless(Staff::where('nip', $nip)->exists(), 404);
        $d = $request->validate([
            'gaji_pokok' => ['required', 'integer', 'min:0'], 'tunjangan_tidak_tetap' => ['nullable', 'integer', 'min:0'],
            'ptkp' => ['required', Rule::in(GajiPegawai::PTKP)], 'catatan' => ['nullable', 'string', 'max:255'],
        ]);
        $d['tunjangan_tidak_tetap'] ??= 0; // kolom tidak boleh null; kosong = 0
        GajiPegawai::updateOrCreate(['nip' => $nip], $d + ['ikut_bpjs' => $request->boolean('ikut_bpjs'), 'aktif' => $request->boolean('aktif')]);
        return back()->with('ok', 'Master gaji disimpan.');
    }

    // ---------- Pengaturan ----------

    public function pengaturan(Request $request)
    {
        $this->hrd();
        // Aturan khusus per pegawai: kunci gaji_{aturan}@{nip}
        $khusus = Pengaturan::where('kunci', 'like', 'gaji\\_%@%')->pluck('nilai', 'kunci')
            ->groupBy(fn ($v, $k) => substr($k, strrpos($k, '@') + 1), true)
            ->map(fn ($g) => $g->mapWithKeys(fn ($v, $k) => [substr($k, 5, strrpos($k, '@') - 5) => (float) $v])->only(array_keys(Gaji::ATURAN)))
            ->filter->isNotEmpty();
        $pegawai = Staff::aktif()->whereNotNull('nip')->orderBy('nama')->get(['nip', 'nama', 'divisi', 'level'])->unique('nip')->keyBy('nip');
        $nip = $request->query('nip');
        return view('gaji.pengaturan', [
            'nilai' => collect(Gaji::ATURAN)->map(fn ($a, $k) => Gaji::aturan($k)),
            'khusus' => $khusus, 'pegawai' => $pegawai,
            'pilih' => $nip && $pegawai->has($nip) ? $nip : null,
        ]);
    }

    public function simpanKhusus(Request $request, string $nip)
    {
        $this->hrd();
        abort_unless(Staff::where('nip', $nip)->exists(), 404);
        $d = $request->validate(collect(Gaji::ATURAN)->map(fn () => ['nullable', 'numeric', 'min:0'])->all());
        foreach (array_keys(Gaji::ATURAN) as $k) {
            ($d[$k] ?? null) === null
                ? Pengaturan::whereKey("gaji_$k@$nip")->delete()
                : Pengaturan::simpan(["gaji_$k@$nip" => $d[$k]]);
        }
        return redirect()->route('gaji.pengaturan')->with('ok', 'Pengaturan khusus ' . Staff::where('nip', $nip)->value('nama') . ' disimpan. Berlaku saat periode dihitung (ulang).');
    }

    public function hapusKhusus(string $nip)
    {
        $this->hrd();
        Pengaturan::where('kunci', 'like', 'gaji\\_%@' . str_replace(['%', '_'], ['\\%', '\\_'], $nip))->delete();
        return redirect()->route('gaji.pengaturan')->with('ok', 'Pengaturan khusus dihapus; pegawai kembali memakai pengaturan umum.');
    }

    public function simpanPengaturan(Request $request)
    {
        $this->hrd();
        $d = $request->validate(collect(Gaji::ATURAN)->map(fn () => ['required', 'numeric', 'min:0'])->all());
        Pengaturan::simpan(collect($d)->mapWithKeys(fn ($v, $k) => ["gaji_$k" => $v])->all());
        return back()->with('ok', 'Pengaturan gaji disimpan. Berlaku saat periode dihitung (ulang).');
    }

    private function belumMaster(): int
    {
        return Staff::jumlahOrang(Staff::aktif()->whereNotIn('nip', GajiPegawai::pluck('nip')));
    }

    private function hrd(): void
    {
        abort_unless($this->isAdmin(), 403);
    }
}
