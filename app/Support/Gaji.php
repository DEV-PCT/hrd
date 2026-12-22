<?php

namespace App\Support;

use App\Models\Dosen;
use App\Models\GajiPegawai;
use App\Models\GajiPeriode;
use App\Models\GajiSlip;
use App\Models\Mengajar;
use App\Models\Pengaturan;
use App\Models\Staff;
use Illuminate\Support\Facades\DB;

// Perhitungan gaji bulanan. Komponen & urutan mengikuti contoh slip "Detail Perhitungan Gaji Staff".
class Gaji
{
    // Pengaturan gaji (Pengaturan → Penggajian). Nilai bawaan dipakai bila belum diubah.
    const ATURAN = [
        'bpjs_perusahaan' => ['Iuran jaminan sosial dibayar perusahaan (%)', 10.24, 'JHT 3,7 + JKK 0,24 + JKM 0,3 + JP 2 + Kesehatan 4'],
        'bpjs_pegawai' => ['Iuran BPJS Kesehatan & Ketenagakerjaan pegawai (%)', 4, 'JHT 2 + JP 1 + Kesehatan 1'],
        'batas_upah_bpjs' => ['Batas upah dasar BPJS (Rp, 0 = tanpa batas)', 0, 'Bila diisi, iuran dihitung dari gaji pokok maksimal sebesar ini'],
        'beban_sks' => ['Beban wajib mengajar dosen (SKS/semester)', 12, 'Sesuai SK dosen tetap: setara 12 SKS'],
        'tarif_sks' => ['Honor mengajar per SKS kelebihan per bulan (Rp)', 50000, 'Honor = (SKS diampu − beban wajib) × tarif'],
        'tarif_kurang_sks' => ['Potongan kewajiban mengajar per SKS kurang per bulan (Rp)', 50000, 'Potongan = (beban wajib − SKS diampu) × tarif'],
        'telat_30' => ['Potongan terlambat 1–30 menit (Rp)', 30000, 'Total menit terlambat sebulan dari Input Kehadiran'],
        'telat_60' => ['Potongan terlambat 31–60 menit (Rp)', 60000, ''],
        'telat_90' => ['Potongan terlambat 61–90 menit (Rp)', 100000, ''],
        'telat_lebih' => ['Potongan terlambat lebih dari 90 menit (Rp)', 150000, ''],
        'tarif_checkin' => ['Potongan tidak check in/out per kejadian (Rp)', 25000, 'Jumlah kejadian diisi HRD per slip'],
    ];

    // Nilai aturan: khusus pegawai (kunci gaji_{k}@{nip}) bila ada, lalu pengaturan umum, lalu bawaan
    public static function aturan(string $k, ?string $nip = null): float
    {
        $khusus = $nip ? Pengaturan::nilai("gaji_$k@$nip") : null;
        return (float) ($khusus ?? Pengaturan::nilai("gaji_$k") ?? self::ATURAN[$k][1]);
    }

    /** Aturan khusus milik satu pegawai: [kunci => nilai] */
    public static function aturanKhusus(string $nip): array
    {
        return Pengaturan::where('kunci', 'like', 'gaji\\_%@' . str_replace(['%', '_'], ['\\%', '\\_'], $nip))->pluck('nilai', 'kunci')
            ->mapWithKeys(fn ($v, $kunci) => [substr($kunci, 5, strrpos($kunci, '@') - 5) => (float) $v])->only(array_keys(self::ATURAN))->all();
    }

    // Tarif efektif rata-rata PPh 21 (PP 58/2023): [batas atas penghasilan bruto sebulan, tarif %]
    const TER = [
        'A' => [[5400000, 0], [5650000, .25], [5950000, .5], [6300000, .75], [6750000, 1], [7500000, 1.25], [8550000, 1.5], [9650000, 1.75], [10050000, 2], [10350000, 2.25],
            [10700000, 2.5], [11050000, 3], [11600000, 3.5], [12500000, 4], [13750000, 5], [15100000, 6], [16950000, 7], [19750000, 8], [24150000, 9], [26450000, 10],
            [28000000, 11], [30050000, 12], [32400000, 13], [35400000, 14], [39100000, 15], [43850000, 16], [47800000, 17], [51400000, 18], [56300000, 19], [62200000, 20],
            [68600000, 21], [77500000, 22], [89000000, 23], [103000000, 24], [125000000, 25], [157000000, 26], [206000000, 27], [337000000, 28], [454000000, 29],
            [550000000, 30], [695000000, 31], [910000000, 32], [1400000000, 33], [PHP_INT_MAX, 34]],
        'B' => [[6200000, 0], [6500000, .25], [6850000, .5], [7300000, .75], [9200000, 1], [10750000, 1.5], [11250000, 2], [11600000, 2.5], [12600000, 3], [13600000, 4],
            [14950000, 5], [16400000, 6], [18450000, 7], [21850000, 8], [26000000, 9], [27700000, 10], [29350000, 11], [31450000, 12], [33950000, 13], [37100000, 14],
            [41100000, 15], [45800000, 16], [49500000, 17], [53800000, 18], [58500000, 19], [64000000, 20], [71000000, 21], [80000000, 22], [93000000, 23], [109000000, 24],
            [129000000, 25], [163000000, 26], [211000000, 27], [374000000, 28], [459000000, 29], [555000000, 30], [704000000, 31], [957000000, 32], [1405000000, 33], [PHP_INT_MAX, 34]],
        'C' => [[6600000, 0], [6950000, .25], [7350000, .5], [7800000, .75], [8850000, 1], [9800000, 1.25], [10950000, 1.5], [11200000, 1.75], [12050000, 2], [12950000, 3],
            [14150000, 4], [15550000, 5], [17050000, 6], [19500000, 7], [22700000, 8], [26600000, 9], [28100000, 10], [30100000, 11], [32600000, 12], [35400000, 13],
            [38900000, 14], [43000000, 15], [47400000, 16], [51200000, 17], [55800000, 18], [60400000, 19], [66700000, 20], [74500000, 21], [83200000, 22], [95600000, 23],
            [110000000, 24], [134000000, 25], [169000000, 26], [221000000, 27], [390000000, 28], [463000000, 29], [561000000, 30], [709000000, 31], [965000000, 32], [1419000000, 33], [PHP_INT_MAX, 34]],
    ];

    public static function kategoriTer(string $ptkp): string
    {
        return match ($ptkp) { 'TK/0', 'TK/1', 'K/0' => 'A', 'TK/2', 'TK/3', 'K/1', 'K/2' => 'B', default => 'C' };
    }

    public static function pph21(int $bruto, string $ptkp): int
    {
        foreach (self::TER[self::kategoriTer($ptkp)] as [$batas, $tarif]) {
            if ($bruto <= $batas) return (int) round($bruto * $tarif / 100);
        }
        return 0;
    }

    // Buat/isi ulang slip semua pegawai aktif yang punya master gaji (koreksi manual yang sudah ada tetap dipakai)
    public static function hitungPeriode(GajiPeriode $p): int
    {
        abort_if($p->terkunci(), 422, 'Periode sudah dikunci.');
        $master = GajiPegawai::where('aktif', true)->get()->keyBy('nip');
        $staff = Staff::perOrang(Staff::aktif()->whereIn('nip', $master->keys()));
        DB::transaction(function () use ($p, $master, $staff) {
            foreach ($staff as $s) {
                $slip = GajiSlip::firstOrNew(['gaji_periode_id' => $p->id, 'nip' => $s->nip]);
                $slip->fill(['staff_id' => $s->id, 'nama' => $s->nama, 'divisi' => $s->divisi, 'level' => $s->level]);
                self::hitungSlip($slip, $master[$s->nip], $p);
                $slip->save();
            }
        });
        return $staff->count();
    }

    /**
     * Hitungan otomatis mengajar dosen: SKS periode akademik terbaru dibanding beban wajib.
     * @return array{sks:?int, periode:?string, honor:int, kurang:int} sks null = bukan dosen
     */
    public static function mengajar(string $nip, ?int $staffId = null): array
    {
        $dosen = Dosen::whereIn('staff_id', Staff::where('nip', $nip)->pluck('id')->push($staffId))->whereNotNull('api_id')->orderByDesc('aktif')->first();
        if (!$dosen) return ['sks' => null, 'periode' => null, 'honor' => 0, 'kurang' => 0];
        $periodeAjar = Mengajar::where('dosen_api_id', $dosen->api_id)->orderByDesc('id')->value('periode');
        $sks = $periodeAjar ? (int) Mengajar::where('dosen_api_id', $dosen->api_id)->where('periode', $periodeAjar)->sum('sks') : 0;
        $beban = (int) self::aturan('beban_sks', $nip);
        return ['sks' => $sks, 'periode' => $periodeAjar, 'honor' => max(0, $sks - $beban) * (int) self::aturan('tarif_sks', $nip),
            'kurang' => max(0, $beban - $sks) * (int) self::aturan('tarif_kurang_sks', $nip)];
    }

    public static function hitungSlip(GajiSlip $slip, GajiPegawai $g, GajiPeriode $p): void
    {
        $isi = $slip->isian ?? [];
        $pokok = (int) $g->gaji_pokok;
        $dasarBpjs = ($batas = (int) self::aturan('batas_upah_bpjs', $slip->nip)) > 0 ? min($pokok, $batas) : $pokok;
        $bpjsPerusahaan = $g->ikut_bpjs ? (int) round($dasarBpjs * self::aturan('bpjs_perusahaan', $slip->nip) / 100) : 0;
        $bpjsPegawai = $g->ikut_bpjs ? (int) round($dasarBpjs * self::aturan('bpjs_pegawai', $slip->nip) / 100) : 0;
        $tunjangan = (int) ($isi['tunjangan_tidak_tetap'] ?? $g->tunjangan_tidak_tetap);

        // Mengajar (khusus dosen): SKS periode akademik terbaru dibanding beban wajib
        ['sks' => $sks, 'honor' => $honor, 'kurang' => $kurang] = self::mengajar($slip->nip, $slip->staff_id);
        if (isset($isi['honor_mengajar'])) $honor = (int) $isi['honor_mengajar'];
        if (isset($isi['kewajiban_mengajar'])) $kurang = (int) $isi['kewajiban_mengajar'];

        $menit = (int) \App\Models\Kehadiran::whereIn('staff_id', Staff::where('nip', $slip->nip)->pluck('id'))->where('tahun', $p->tahun)->where('bulan', $p->bulan)->sum('terlambat_menit');
        // Potongan berjenjang dari total menit terlambat sebulan: 1–30, 31–60, 61–90, >90 menit
        $tarifTelat = match (true) { $menit <= 0 => 0, $menit <= 30 => self::aturan('telat_30', $slip->nip), $menit <= 60 => self::aturan('telat_60', $slip->nip),
            $menit <= 90 => self::aturan('telat_90', $slip->nip), default => self::aturan('telat_lebih', $slip->nip) };
        $telat = isset($isi['keterlambatan']) ? (int) $isi['keterlambatan'] : (int) $tarifTelat;
        $checkin = (int) ($isi['checkin_kali'] ?? 0) * (int) self::aturan('tarif_checkin', $slip->nip);
        $lain = (int) ($isi['potongan_lain'] ?? 0);

        $pendapatan = [
            ['Gaji Pokok', $pokok],
            ['Jaminan Sosial Yang Dibayarkan Perusahaan', $bpjsPerusahaan],
            ['Tunjangan Tidak Tetap', $tunjangan],
            ['Honor Mengajar', $honor],
        ];
        $bruto = array_sum(array_column($pendapatan, 1));
        $potongan = [
            ['BPJS Kesehatan Dan BPJS Ketenagakerjaan', $bpjsPegawai],
            ['Jaminan Sosial Yang Dibayarkan Perusahaan', $bpjsPerusahaan],
            ['Pph Pasal 21', self::pph21($bruto, $g->ptkp)],
            ['Kewajiban Mengajar', $kurang],
            ['Keterlambatan' . ($menit && !isset($isi['keterlambatan']) ? " ($menit menit)" : ''), $telat],
            ['Tidak check in/out' . (!empty($isi['checkin_kali']) ? " ({$isi['checkin_kali']}x)" : ''), $checkin],
            ['Potongan lain-lain' . (!empty($isi['ket_lain']) ? " ({$isi['ket_lain']})" : ''), $lain],
        ];
        $totalPot = array_sum(array_column($potongan, 1));
        $slip->fill([
            'pendapatan' => $pendapatan, 'potongan' => $potongan,
            'total_pendapatan' => $bruto, 'total_potongan' => $totalPot, 'bersih' => $bruto - $totalPot,
            'keterangan' => 'Gaji Periode ' . $p->nama() . ($sks !== null ? " · {$sks} SKS diampu" : ''),
        ]);
    }
}
