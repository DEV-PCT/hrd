<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // Surat resmi (SK, SP, SPK) diunduh sebagai PDF A4; gambar asset() diganti path lokal agar terbaca DomPDF
    protected function unduhPdf(string $view, array $data, string $nama)
    {
        $html = view($view, $data + ['pdf' => true])->render();
        $html = str_replace(rtrim(asset('/'), '/') . '/', str_replace('\\', '/', public_path()) . '/', $html);
        return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->setPaper('a4')
            ->stream(preg_replace('/[^\w.-]+/', '-', $nama) . '.pdf');
    }

    // Penandatangan surat keterangan kerja: Wakil Rektor II (bidang SDM), cadangan Rektor/penandatangan default
    protected function ttdSkk(): array
    {
        $warek2 = \App\Models\Staff::find(\App\Models\Pejabat::where('peran', 'warek2')->value('staff_id')) ?? \App\Models\Pejabat::dariRole('warek2')->first();
        return $warek2 ? [$warek2->nama, 'Wakil Rektor II'] : [\App\Models\Pengaturan::penandatangan()?->nama ?? '........................', 'Rektor'];
    }

    protected function isAdmin(): bool
    {
        return \Illuminate\Support\Facades\Gate::allows('admin');
    }

    // hrd_staffs.id milik pegawai yang login (null untuk dosen non-staff / akun belum tertaut)
    protected function myStaffId(): ?int
    {
        return auth('pegawai')->user()?->staff_id;
    }

    // Semua akun staff milik orang yang login (satu NIP bisa punya beberapa akun, mis. beda divisi)
    protected function myStaffIds(): \Illuminate\Support\Collection
    {
        return \App\Models\Staff::akunSatuOrang($this->myStaffId());
    }
}
