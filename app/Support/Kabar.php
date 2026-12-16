<?php

namespace App\Support;

use App\Models\Akun;
use App\Models\Pejabat;
use App\Models\Pengajuan;
use App\Models\Pengaturan;
use App\Services\Telegram;

// Notifikasi Telegram modul karier & disiplin (SP, promosi). Penerima sama seperti alur pengajuan:
// HRD = akun admin, Rektor = pejabat rektor / penandatangan, pegawai = satu username per orang.
// Gagal kirim tidak menggagalkan proses (dicatat di log oleh Telegram::kirim).
class Kabar
{
    public static function hrd(string $pesan, string $url, string $kunci): void
    {
        Telegram::kirim(Akun::where('peran', 'admin')->pluck('username'), $pesan, ['teks' => 'Buka', 'url' => $url], $kunci);
    }

    public static function rektor(string $pesan, string $url, string $kunci): void
    {
        $ids = Pejabat::where('peran', 'rektor')->pluck('staff_id')->merge(Pejabat::dariRole('rektor')->pluck('id'))
            ->push(Pengaturan::penandatangan()?->id)->filter()->unique();
        self::pegawai($ids, $pesan, $url, $kunci);
    }

    public static function pegawai($staffIds, string $pesan, string $url, string $kunci): void
    {
        $ids = collect($staffIds)->filter()->unique();
        if ($ids->isNotEmpty()) {
            Telegram::kirim(Pengajuan::usernamePegawai($ids), $pesan, ['teks' => 'Buka', 'url' => $url], $kunci);
        }
    }
}
