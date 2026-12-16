<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Perubahan jabatan pegawai. Saat ini: Promosi (SOP no. 8).
class PerubahanJabatan extends Model
{
    protected $table = 'perubahan_jabatan';
    protected $guarded = ['id'];
    protected $casts = ['tes' => 'array', 'diputuskan_pada' => 'datetime', 'tgl_sk' => 'date', 'tmt' => 'date'];

    const STATUS = [
        'usulan' => ['Diperiksa HRD', 'warning'], 'dikembalikan' => ['Dikembalikan', 'secondary'], 'tes' => ['Tahap tes', 'primary'],
        'menunggu_rektor' => ['Menunggu Rektor', 'info'], 'disetujui' => ['Disetujui, SK disiapkan', 'success'], 'sk_terbit' => ['SK terbit', 'success'],
        'tidak_lulus' => ['Tidak lulus tes', 'danger'], 'ditolak' => ['Ditolak Rektor', 'danger'], 'dibatalkan' => ['Dibatalkan', 'secondary'],
    ];
    // Mutasi (SOP no. 9): status khusus; label lain sama seperti promosi
    const STATUS_MUTASI = [
        'usulan' => ['Diperiksa Warek II', 'warning'], 'hrd' => ['Disusun HRD', 'primary'], 'warek' => ['Usulan diperiksa Warek II', 'warning'],
    ];
    const JENIS = ['promosi' => 'Promosi', 'mutasi' => 'Mutasi', 'demosi' => 'Demosi', 'berhenti' => 'Pemberhentian'];

    // Demosi (SOP no. 10): usulan ke Rektor → tim investigasi → BAP → keputusan Rektor
    const STATUS_DEMOSI = [
        'usulan' => ['Menunggu Rektor (bentuk tim)', 'warning'], 'investigasi' => ['Investigasi', 'primary'],
        'menunggu_rektor' => ['BAP menunggu keputusan Rektor', 'info'], 'disetujui' => ['Disetujui, SK disiapkan', 'success'],
        'dikembalikan' => ['Dikembalikan ke Koordinator', 'secondary'],
    ];

    // Pemberhentian / pengunduran diri (SOP no. 12)
    const STATUS_BERHENTI = [
        'atasan' => ['Di atasan langsung', 'warning'], 'menunggu_rektor' => ['Menunggu persetujuan Rektor', 'info'],
        'hrd' => ['Diproses Warek II & HRD', 'primary'], 'serah_terima' => ['LPJ & serah terima', 'primary'],
        'selesai' => ['Selesai', 'success'], 'ditolak' => ['Tidak disetujui', 'danger'],
    ];
    const SERAH_TERIMA = ['arsip' => 'Arsip & dokumen pekerjaan', 'inventaris' => 'Inventaris (laptop, kunci, kartu, dll.)', 'akun' => 'Akun & password sistem', 'pekerjaan' => 'Pekerjaan berjalan'];

    public function statusLabel(): array
    {
        $khusus = ['mutasi' => self::STATUS_MUTASI, 'demosi' => self::STATUS_DEMOSI, 'berhenti' => self::STATUS_BERHENTI][$this->jenis] ?? [];
        return $khusus[$this->status] ?? self::STATUS[$this->status] ?? [$this->status, 'secondary'];
    }

    // Tes promosi menurut SOP; nilai 0–100, lulus bila rata-rata ≥ batas lulus
    const TES = ['tertulis' => 'Tes tertulis', 'wawancara' => 'Wawancara', 'presentasi' => 'Presentasi', 'psikologi' => 'Tes psikologi'];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function rataTes(): ?float
    {
        $n = collect($this->tes ?? [])->filter(fn ($v) => is_numeric($v));
        return $n->isEmpty() ? null : round($n->avg(), 1);
    }

    public static function batasLulus(): int
    {
        return (int) Pengaturan::nilai('promosi_batas_lulus', '70');
    }

    public static function nomorSk(string $jenis = 'promosi'): string
    {
        $romawi = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][now()->month];
        $urut = static::where('jenis', $jenis)->whereYear('tgl_sk', now()->year)->whereNotNull('nomor_sk')->count() + 1;
        return sprintf('%03d/SK-%s/ITB-PCT/%s/%d', $urut, strtoupper($jenis), $romawi, now()->year);
    }

    public static function kodeBaru(): string
    {
        return Str::lower(Str::random(24));
    }
}
