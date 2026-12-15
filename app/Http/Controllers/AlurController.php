<?php

namespace App\Http\Controllers;

use App\Support\AlurSop;

// Halaman alur SOP untuk modul yang masih disiapkan (Promosi, Mutasi, Demosi, Surat Peringatan)
class AlurController extends Controller
{
    public function show(string $jenis)
    {
        abort_unless($this->isAdmin(), 403);
        abort_unless(isset(AlurSop::DATA[$jenis]), 404);
        return view('alur.show', ['a' => AlurSop::DATA[$jenis], 'jenis' => $jenis]);
    }
}
