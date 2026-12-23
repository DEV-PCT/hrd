<?php

namespace App\Support;

use App\Models\Akun;
use App\Models\DokumenPegawai;
use App\Models\Dosen;
use App\Models\JenisDokumen;
use App\Models\RiwayatPendidikan;
use App\Models\Staff;
use Illuminate\Support\Collection;

/**
 * Kelengkapan data yang diisi pegawai sendiri, per orang (NIP): dokumen wajib + riwayat pendidikan.
 * Biodata tidak dihitung karena selalu terisi dari sinkron eUniversity.
 */
class Kelengkapan
{
    const STATUS = ['lengkap' => 'Lengkap', 'sebagian' => 'Baru sebagian', 'belum' => 'Belum isi'];

    // [nip => {isi, total, kurang[], status, login}]
    public static function rekap(Collection $nip): Collection
    {
        $nip = $nip->filter()->unique()->values();
        $wajib = Fitur::dokumen() ? JenisDokumen::aktif()->where('wajib', true)->pluck('nama', 'id') : collect();
        $punya = $wajib->isEmpty() ? collect() : DokumenPegawai::whereIn('nip', $nip)->whereIn('jenis_dokumen_id', $wajib->keys())
            ->get(['nip', 'jenis_dokumen_id'])->groupBy('nip')->map(fn ($g) => $g->pluck('jenis_dokumen_id')->unique());

        // Satu orang bisa punya beberapa akun staff & data dosen: semuanya dikembalikan ke NIP
        $nipStaff = Staff::whereIn('nip', $nip)->pluck('nip', 'id');
        $nipDosen = Dosen::whereIn('staff_id', $nipStaff->keys())->pluck('staff_id', 'id')->map(fn ($s) => $nipStaff[$s]);
        $pendidikan = RiwayatPendidikan::whereIn('staff_id', $nipStaff->keys())->orWhereIn('dosen_id', $nipDosen->keys())->get(['staff_id', 'dosen_id'])
            ->map(fn ($r) => $nipStaff[$r->staff_id] ?? $nipDosen[$r->dosen_id] ?? null)->filter()->flip();
        $login = Akun::whereIn('staff_id', $nipStaff->keys())->whereNotNull('last_login_at')->get(['staff_id', 'last_login_at'])
            ->groupBy(fn ($a) => $nipStaff[$a->staff_id])->map(fn ($g) => $g->max('last_login_at'));

        $total = $wajib->count() + 1;
        return $nip->mapWithKeys(function ($n) use ($wajib, $punya, $pendidikan, $login, $total) {
            $kurang = $wajib->except(($punya[$n] ?? collect())->all())->values()->all();
            if (!isset($pendidikan[$n])) $kurang[] = 'Riwayat Pendidikan';
            $isi = $total - count($kurang);
            return [$n => (object) ['isi' => $isi, 'total' => $total, 'kurang' => $kurang, 'login' => $login[$n] ?? null,
                'status' => !$kurang ? 'lengkap' : ($isi ? 'sebagian' : 'belum')]];
        });
    }
}
