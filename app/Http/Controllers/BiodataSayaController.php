<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Pengaturan;
use App\Models\Staff;
use App\Services\PctApi;
use App\Support\Kabar;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Ubah biodata oleh pegawai sendiri. Biodata induknya di eUniversity dan hanya akun berizin (HRD) yang boleh menulis,
 * jadi isian pegawai disimpan sebagai usulan (Pengaturan "biodata_usulan@{staff_id}") lalu HRD menerapkan atau menolak.
 */
class BiodataSayaController extends Controller
{
    use BiodataApi;

    const KOLOM = ['tempat_lahir' => 'Tempat lahir', 'tgl_lahir' => 'Tanggal lahir', 'jenis_kelamin' => 'Jenis kelamin', 'agama' => 'Agama',
        'gol_dar' => 'Golongan darah', 'no_hp' => 'No. HP', 'alamat' => 'Alamat'];

    public static function usulan(Staff $s): ?array
    {
        $v = Pengaturan::nilai("biodata_usulan@{$s->id}");
        return $v ? json_decode($v, true) : null;
    }

    public function usul(Request $r, Staff $staff)
    {
        abort_unless(Staff::akunSatuOrang($this->myStaffId())->contains($staff->id), 403);
        $d = $r->validate([
            'tempat_lahir' => 'required|string|max:100', 'tgl_lahir' => 'required|date|before:today',
            'jenis_kelamin' => 'required|in:L,P', 'agama' => ['required', Rule::in(Dosen::AGAMA)],
            'gol_dar' => ['nullable', Rule::in(Dosen::GOL_DAR)], 'no_hp' => 'required|string|max:15', 'alamat' => 'required|string|max:500',
            'catatan' => 'nullable|string|max:300',
        ]);
        // Simpan hanya yang berubah
        $ubah = collect(self::KOLOM)->keys()->filter(fn ($k) => (string) $d[$k] !== (string) ($k === 'tgl_lahir' ? $staff->tgl_lahir?->format('Y-m-d') : $staff->$k))
            ->mapWithKeys(fn ($k) => [$k => $d[$k]])->all();
        if (!$ubah) return back()->with('ok', 'Tidak ada data yang berubah.');
        Pengaturan::simpan(["biodata_usulan@{$staff->id}" => json_encode(['data' => $ubah, 'catatan' => $d['catatan'] ?? null, 'waktu' => now()->toDateTimeString()])]);
        Kabar::hrd("📝 {$staff->nama} mengusulkan perubahan biodata (" . collect($ubah)->keys()->map(fn ($k) => self::KOLOM[$k])->join(', ') . ').',
            route('staff.show', $staff), "biodata-{$staff->id}-" . md5(json_encode($ubah)));
        return back()->with('ok', 'Usulan perubahan biodata terkirim ke HRD. Data berubah setelah HRD menerapkannya.');
    }

    public function terapkan(Staff $staff, PctApi $api)
    {
        abort_unless($this->isAdmin(), 403);
        $u = self::usulan($staff);
        abort_unless($u, 404);
        $this->wajibScope('staff.update');
        $baru = $u['data'] + ['tempat_lahir' => $staff->tempat_lahir, 'tgl_lahir' => $staff->tgl_lahir?->format('Y-m-d'), 'jenis_kelamin' => $staff->jenis_kelamin,
            'agama' => $staff->agama, 'gol_dar' => $staff->gol_dar, 'no_hp' => $staff->no_hp, 'alamat' => $staff->alamat];
        $payload = ['nama' => $staff->nama, 'username' => $staff->username, 'jenis_kelamin' => $baru['jenis_kelamin'] === 'P' ? 'Wanita' : 'Pria',
            'tempat_lahir' => $baru['tempat_lahir'], 'tgl_lahir' => $baru['tgl_lahir'], 'agama' => $baru['agama'], 'telp' => $baru['no_hp'],
            'alamat' => $baru['alamat'], 'gol_dar' => $baru['gol_dar'], 'mulai_kerja' => $staff->mulai_kerja?->format('Y-m-d'),
            'nip' => $staff->nip, 'id_divisi' => $staff->id_divisi, 'id_level' => $staff->id_level];
        if ($staff->api_id) $this->keApi(fn () => $api->tulis('PATCH', "/staff/{$staff->api_id}", $payload));
        $lokal = collect($baru)->only(array_keys(self::KOLOM))->all();
        Staff::whereIn('id', Staff::satuOrang([$staff->id]))->update($lokal);
        Pengaturan::whereKey("biodata_usulan@{$staff->id}")->delete();
        Kabar::pegawai([$staff->id], '✅ Perubahan biodata Anda sudah diterapkan HRD.', route('staff.show', $staff), "biodata-ok-{$staff->id}-" . now()->timestamp);
        return back()->with('ok', 'Biodata diperbarui di eUniversity & HRD.');
    }

    public function tolak(Request $r, Staff $staff)
    {
        abort_unless($this->isAdmin() || Staff::akunSatuOrang($this->myStaffId())->contains($staff->id), 403);
        Pengaturan::whereKey("biodata_usulan@{$staff->id}")->delete();
        if ($this->isAdmin() && $staff->id != $this->myStaffId()) {
            $alasan = $r->validate(['alasan' => 'nullable|string|max:300'])['alasan'] ?? null;
            Kabar::pegawai([$staff->id], '❌ Usulan perubahan biodata ditolak HRD.' . ($alasan ? " Alasan: $alasan" : ''), route('staff.show', $staff), "biodata-tolak-{$staff->id}-" . now()->timestamp);
        }
        return back()->with('ok', 'Usulan perubahan biodata dibatalkan.');
    }
}
