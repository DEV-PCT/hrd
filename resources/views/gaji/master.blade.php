@extends('layout')
@section('title', 'Master Gaji Pegawai')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('gaji.index') }}" class="text-decoration-none">Proses Gaji</a></li>
@endsection

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Diisi sekali per pegawai dan dipakai setiap bulan sampai diubah (mis. saat ada SK baru).
    <strong>PTKP</strong> menentukan kategori tarif PPh 21 (TER A/B/C). Pegawai tanpa master gaji tidak ikut dihitung.</div>
<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="max-width:260px" placeholder="Cari nama / NIP / divisi">
        <select name="isi" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()"><option value="">Semua</option><option value="belum" @selected(request('isi') === 'belum')>Belum diisi</option></select>
        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        <span class="ms-auto small text-muted">{{ $staff->count() }} pegawai · {{ $master->count() }} sudah diisi</span>
    </form>
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0 small">
        <thead class="table-light"><tr><th>Pegawai</th><th style="width:150px">Gaji pokok</th><th style="width:150px">Tunj. tidak tetap</th><th style="width:95px">PTKP</th><th class="text-center">BPJS</th><th class="text-center">Aktif</th><th></th></tr></thead>
        <tbody>
        @foreach ($staff as $s)
            @php($g = $master[$s->nip] ?? null)
            <tr @class(['table-warning' => !$g])>
                @php($f = 'm' . md5($s->nip))
                <td><strong>{{ $s->nama }}</strong><br><span class="text-muted">{{ $s->nip }} · {{ $s->divisi }} · {{ $s->level }}</span>
                    <form method="post" action="{{ route('gaji.master.simpan', $s->nip) }}" id="{{ $f }}">@csrf @method('PUT')</form></td>
                    <td><input type="number" form="{{ $f }}" name="gaji_pokok" min="0" data-uang value="{{ $g?->gaji_pokok }}" class="form-control form-control-sm" required></td>
                    <td><input type="number" form="{{ $f }}" name="tunjangan_tidak_tetap" min="0" data-uang value="{{ $g?->tunjangan_tidak_tetap }}" class="form-control form-control-sm"></td>
                    <td><select form="{{ $f }}" name="ptkp" class="form-select form-select-sm">@foreach (\App\Models\GajiPegawai::PTKP as $k)<option @selected(($g?->ptkp ?? 'TK/0') === $k)>{{ $k }}</option>@endforeach</select></td>
                    <td class="text-center"><input type="checkbox" form="{{ $f }}" name="ikut_bpjs" value="1" class="form-check-input" @checked($g?->ikut_bpjs ?? true)></td>
                    <td class="text-center"><input type="checkbox" form="{{ $f }}" name="aktif" value="1" class="form-check-input" @checked($g?->aktif ?? true)></td>
                    <td class="text-end"><button form="{{ $f }}" class="btn btn-sm {{ $g ? 'btn-outline-primary' : 'btn-primary' }}">Simpan</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endsection
