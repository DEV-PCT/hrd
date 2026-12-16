<?php

namespace App\Http\Controllers;

use App\Models\Pelamar;
use App\Models\PenerimaanPegawai;
use App\Models\Pengaturan;
use App\Models\RiwayatTraining;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Pasca-lulus seleksi (HRD): data SPK & SK, cetak dokumennya, checklist orientasi, tautkan ke akun pegawai.
class PenerimaanController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($this->isAdmin(), 403);
            return \App\Support\Fitur::penerimaan() ? $next($request)
                : redirect()->route('rekrutmen.index')->withErrors('Fitur penerimaan pegawai belum aktif: migrasi database belum dijalankan.');
        });
    }

    public function index(Request $request)
    {
        $status = $request->input('status', 'Proses');
        $data = PenerimaanPegawai::with(['pelamar.lowongan', 'staff'])->when($status !== 'semua', fn ($q) => $q->where('status', $status))->latest('tgl_mulai')->get();
        // Yang sudah diterima Rektor tapi belum diproses
        $belum = Pelamar::with('lowongan')->where('status', 'Diterima')->whereDoesntHave('penerimaan')->latest('diputuskan_pada')->get();
        return view('penerimaan.index', compact('data', 'belum', 'status'));
    }

    public function show(Pelamar $pelamar)
    {
        abort_unless($pelamar->status === 'Diterima', 422, 'Hanya pelamar yang sudah diterima Rektor.');
        $pelamar->load('lowongan.permintaan');
        $p = $pelamar->penerimaan ?? new PenerimaanPegawai($this->bawaan($pelamar));
        $p->setRelation('pelamar', $pelamar);
        $staff = $p->exists && !$p->staff_id
            ? Staff::where('aktif', true)->whereNotIn('id', PenerimaanPegawai::whereNotNull('staff_id')->pluck('staff_id'))->latest('id')->limit(300)->get(['id', 'nama', 'nip', 'divisi'])
            : collect();
        return view('penerimaan.show', ['p' => $p->load('staff'), 'pl' => $pelamar, 'staffPilihan' => $staff]);
    }

    public function simpan(Request $request, Pelamar $pelamar)
    {
        abort_unless($pelamar->status === 'Diterima', 422);
        $data = $request->validate([
            'jabatan' => ['required', 'string', 'max:150'],
            'unit' => ['nullable', 'string', 'max:150'],
            'hubungan' => ['required', Rule::in(array_keys(PenerimaanPegawai::HUBUNGAN))],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['nullable', 'required_unless:hubungan,tetap', 'date', 'after:tgl_mulai'],
            'nomor_spk' => ['nullable', 'string', 'max:60'],
            'tgl_spk' => ['nullable', 'date'],
            'pihak_pertama' => ['nullable', 'string', 'max:150'],
            'saksi' => ['nullable', 'string', 'max:150'],
            'nomor_sk' => ['nullable', 'string', 'max:60'],
            'tgl_sk' => ['nullable', 'date'],
            'gaji_pokok' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'tunjangan_transpor' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], ['tgl_selesai.required_unless' => 'Isi tanggal berakhir masa percobaan / kontrak.'], ['tgl_selesai' => 'tanggal berakhir']);
        if ($data['hubungan'] === 'tetap') $data['tgl_selesai'] = null;
        if ($data['pihak_pertama']) Pengaturan::simpan(['ketua_yayasan' => $data['pihak_pertama']]);
        PenerimaanPegawai::updateOrCreate(['pelamar_id' => $pelamar->id], $data);
        return redirect()->route('penerimaan.show', $pelamar)->with('ok', 'Data penerimaan disimpan.');
    }

    // Centang / batalkan satu langkah orientasi
    public function langkah(Request $request, PenerimaanPegawai $penerimaan, string $kunci)
    {
        abort_unless(array_key_exists($kunci, $penerimaan->daftarLangkah()), 404);
        $l = $penerimaan->langkah ?? [];
        if (isset($l[$kunci])) {
            unset($l[$kunci]);
        } else {
            if ($kunci === 'riwayat' && !$penerimaan->staff_id) return back()->withErrors('Tautkan dulu ke akun pegawai sebelum memperbarui riwayat & data pegawai.');
            $l[$kunci] = ['oleh' => auth('pegawai')->user()?->name, 'pada' => now()->toDateTimeString(), 'catatan' => $request->input('catatan')];
        }
        DB::transaction(function () use ($penerimaan, $l, $kunci) {
            $penerimaan->langkah = $l;
            if ($kunci === 'riwayat' && isset($l['riwayat'])) $this->catatBasicTraining($penerimaan);
            $penerimaan->status = count(array_intersect_key($l, $penerimaan->daftarLangkah())) === count($penerimaan->daftarLangkah()) ? 'Selesai' : 'Proses';
            $penerimaan->save();
        });
        return back()->with('ok', $penerimaan->status === 'Selesai' ? 'Semua langkah selesai; pegawai baru tuntas diproses.' : 'Checklist diperbarui.');
    }

    public function tautkan(Request $request, PenerimaanPegawai $penerimaan)
    {
        $data = $request->validate(['staff_id' => ['nullable', 'integer', Rule::exists('staffs', 'id')]]);
        $l = $penerimaan->langkah ?? [];
        if ($data['staff_id']) {
            $l['akun'] ??= ['oleh' => auth('pegawai')->user()?->name, 'pada' => now()->toDateTimeString(), 'catatan' => null];
        } else {
            unset($l['akun'], $l['riwayat']);
        }
        $penerimaan->update(['staff_id' => $data['staff_id'], 'langkah' => $l, 'status' => 'Proses']);
        return back()->with('ok', $data['staff_id'] ? 'Akun pegawai ditautkan.' : 'Tautan akun dilepas.');
    }

    public function spk(PenerimaanPegawai $penerimaan)
    {
        return $this->unduhPdf('penerimaan.spk', ['p' => $penerimaan->load('pelamar.lowongan')], 'SPK-' . $penerimaan->pelamar?->nama);
    }

    public function sk(PenerimaanPegawai $penerimaan)
    {
        abort_unless($penerimaan->load('pelamar.lowongan')->dosen(), 404);
        return $this->unduhPdf('penerimaan.sk', ['p' => $penerimaan], 'SK-Pengangkatan-' . $penerimaan->pelamar?->nama);
    }

    private function bawaan(Pelamar $pl): array
    {
        $dosen = $pl->lowongan->kategori === 'dosen';
        $r = $pl->lowongan->permintaan;
        $mulai = $r?->tgl_mulai && $r->tgl_mulai->isFuture() ? $r->tgl_mulai : now()->addWeek()->startOfWeek();
        $hubungan = $r?->status_kepegawaian === 'tetap' || $dosen ? 'tetap' : 'percobaan';
        return [
            'jabatan' => $dosen ? 'Dosen Tetap' : ($r?->jabatan ?? $pl->lowongan->judul),
            'unit' => $r?->divisi ?? $pl->lowongan->unit,
            'hubungan' => $hubungan,
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $hubungan === 'tetap' ? null : $mulai->copy()->addMonths(3)->subDay(),
            'tgl_spk' => now(),
            'pihak_pertama' => Pengaturan::nilai('ketua_yayasan'),
            'saksi' => auth('pegawai')->user()?->name,
        ];
    }

    // SOP langkah 13: HRD membuat riwayat pelatihan pegawai baru (basic training)
    private function catatBasicTraining(PenerimaanPegawai $p): void
    {
        $s = Staff::find($p->staff_id);
        if (!$s?->nip || !\App\Support\Fitur::rekrutmen()) return;
        $tgl = isset($p->langkah['basic_training']) ? \Carbon\Carbon::parse($p->langkah['basic_training']['pada'])->toDateString() : $p->tgl_mulai->toDateString();
        RiwayatTraining::firstOrCreate(['nip' => $s->nip, 'nama' => 'Basic training pegawai baru'], [
            'staff_id' => $s->id, 'jenis' => 'Pelatihan', 'penyelenggara' => 'HRD ITB PalComTech', 'tingkat' => 'Internal', 'tgl_mulai' => $tgl,
            'pembiayaan' => 'Institusi', 'status' => 'Disetujui', 'diinput_oleh' => auth('pegawai')->user()?->name,
            'diverifikasi_oleh' => auth('pegawai')->user()?->name, 'diverifikasi_pada' => now(),
        ]);
    }
}
