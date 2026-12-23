<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Dokumen pribadi satu orang (per NIP, berlaku untuk semua akunnya). Berkas di disk default (Google Drive).
class DokumenPegawai extends Model
{
    protected $table = 'dokumen_pegawai';
    protected $guarded = [];
    protected $casts = ['berlaku_mulai' => 'date', 'berlaku_sampai' => 'date'];

    // Peringatan berlaku habis: dokumen dipantau diingatkan sejak 2 bulan sebelum tanggal berlaku_sampai
    const PERINGATAN_HARI = 60;

    public function jenis()
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    // Akun utama orang pemilik dokumen (untuk nama & tautan profil)
    public function pemilik(): ?Staff
    {
        return Staff::utama($this->nip);
    }

    // Dokumen dipantau tanpa tanggal akhir: PKWTT / pegawai tetap
    public function tanpaBatas(): bool
    {
        return !$this->berlaku_sampai && (bool) $this->jenis?->pantau_berlaku;
    }

    // 'habis' | 'segera' (≤ 60 hari) | 'berlaku' | null (tidak dipantau / tanpa tanggal)
    public function statusBerlaku(): ?string
    {
        if (!$this->berlaku_sampai) return null;
        if ($this->berlaku_sampai->lt(today())) return 'habis';
        return $this->berlaku_sampai->lte(today()->addDays(self::PERINGATAN_HARI)) ? 'segera' : 'berlaku';
    }

    /**
     * Dokumen terbaru per orang & jenis yang dipantau, yang sudah habis atau habis ≤ 60 hari lagi.
     * Dokumen lama yang sudah diganti dokumen baru (berlaku_sampai lebih jauh) tidak dihitung,
     * begitu juga bila sesudahnya diunggah dokumen tanpa batas waktu (PKWTT).
     */
    public static function akanHabis(): \Illuminate\Support\Collection
    {
        return static::with('jenis')
            ->whereHas('jenis', fn ($q) => $q->where('aktif', true)->where('pantau_berlaku', true))
            ->whereIn('nip', Staff::aktif()->whereNotNull('nip')->select('nip'))
            ->get()
            ->groupBy(fn ($d) => $d->nip . '|' . $d->jenis_dokumen_id)
            ->map(function ($g) {
                $akhir = $g->whereNotNull('berlaku_sampai')->sortByDesc('berlaku_sampai')->first();
                return $akhir && $g->whereNull('berlaku_sampai')->max('id') > $akhir->id ? null : $akhir;
            })
            ->filter(fn ($d) => $d && $d->berlaku_sampai->lte(today()->addDays(self::PERINGATAN_HARI)))
            ->sortBy('berlaku_sampai')->values();
    }
}
