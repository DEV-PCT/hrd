<?php

namespace App\Http\Controllers;

use App\Mail\PesanRekrutmen;
use App\Models\Lowongan;
use App\Models\Pelamar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Halaman karier publik (tanpa login): daftar lowongan, form lamaran, cek status lamaran (nomor lamaran + email).
class KarierController extends Controller
{
    public function __construct()
    {
        $this->middleware(fn ($request, $next) => \App\Support\Fitur::rekrutmen() ? $next($request) : abort(404));
    }

    public function index()
    {
        return view('karier.index', ['lowongan' => Lowongan::terbuka()->orderBy('tutup')->get()]);
    }

    public function show(string $kode)
    {
        return view('karier.show', ['l' => Lowongan::where('kode', $kode)->whereIn('status', ['buka', 'tutup', 'selesai'])->firstOrFail()]);
    }

    public function lamar(Request $request, string $kode)
    {
        $l = Lowongan::where('kode', $kode)->firstOrFail();
        abort_unless($l->bisaDilamar(), 410, 'Lowongan ini sudah ditutup.');
        if ($request->filled('situs')) abort(422);   // honeypot: diisi bot

        $berkasWajib = $l->berkas_wajib ?: Lowongan::BERKAS_BAWAAN;
        $aturan = [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('pelamar')->where('lowongan_id', $l->id)],
            'hp' => ['required', 'string', 'max:30'],
            'nik' => ['nullable', 'digits:16'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'pendidikan' => ['required', Rule::in(Pelamar::PENDIDIKAN)],
            'jurusan' => ['required', 'string', 'max:150'],
            'institusi' => ['required', 'string', 'max:150'],
            'ipk' => ['nullable', 'numeric', 'between:0,4'],
            'pengalaman' => ['nullable', 'string', 'max:3000'],
            'setuju' => ['accepted'],
        ];
        foreach ($berkasWajib as $i => $nama) $aturan["berkas.$i"] = [Lowongan::berkasOpsional($nama) ? 'nullable' : 'required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png'];
        $data = $request->validate($aturan, [
            'email.unique' => 'Email ini sudah dipakai melamar lowongan ini. Cek status lamaran Anda.',
            'berkas.*.required' => 'Semua berkas wajib diunggah.',
            'berkas.*.max' => 'Ukuran berkas maksimal 5 MB.',
            'setuju.accepted' => 'Centang pernyataan bahwa data yang diisi benar.',
        ], collect($berkasWajib)->mapWithKeys(fn ($n, $i) => ["berkas.$i" => $n])->all() + ['hp' => 'nomor HP/WA', 'ipk' => 'IPK']);

        $p = DB::transaction(function () use ($request, $l, $data, $berkasWajib) {
            $p = $l->pelamar()->create(collect($data)->except(['setuju', 'berkas'])->all() + [
                'kode' => Pelamar::kodeBaru(), 'status' => 'Baru', 'lowongan_tahap_id' => $l->tahap()->value('id'),
            ]);
            foreach ($berkasWajib as $i => $nama) {
                $f = $request->file("berkas.$i");
                if (!$f) continue;   // berkas opsional yang tidak diunggah
                $p->berkas()->create(['nama' => $nama, 'berkas' => $f->store("rekrutmen/{$l->kode}/{$p->kode}"),
                    'nama_berkas' => mb_substr($f->getClientOriginalName(), 0, 255), 'ukuran' => $f->getSize()]);
            }
            return $p;
        });

        $email = PesanRekrutmen::kirim($p, 'Lamaran diterima', [
            'Terima kasih, lamaran Anda sudah kami terima dan akan diseleksi.',
            'Simpan nomor lamaran di bawah. Informasi jadwal tes dan hasil seleksi akan dikirim ke email ini, dan bisa dicek kapan saja di halaman status lamaran.',
        ]);
        return redirect()->route('karier.status', ['kode' => $p->kode])->with('ok', 'Lamaran terkirim. Simpan nomor lamaran Anda: ' . $p->kode . ($email ? '. Konfirmasi juga dikirim ke email Anda.' : '.'));
    }

    // Cek status: nomor lamaran + email harus cocok (nomor dari email/redirect sudah terisi)
    public function status(Request $request)
    {
        $p = null;
        if ($request->filled('kode') && ($request->filled('email') || session('ok'))) {
            $p = Pelamar::with(['lowongan', 'tahap', 'nilai.tahap'])->where('kode', trim($request->kode))
                ->when(!session('ok'), fn ($q) => $q->where('email', trim($request->email)))->first();
            if (!$p && $request->filled('email')) return back()->withInput()->withErrors('Nomor lamaran atau email tidak cocok.');
        }
        return view('karier.status', ['p' => $p]);
    }
}
