@extends('layout')
@section('title', 'Pratinjau Gaji · ' . $nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('gaji.index') }}" class="text-decoration-none">Proses Gaji</a></li>
@endsection

@section('content')
@php($rp = fn ($v) => number_format((int) $v, 0, ',', '.'))
@include('gaji._langkah', ['langkah' => 2])
<form method="post" action="{{ route('gaji.periode.buat') }}" class="card">@csrf
    <input type="hidden" name="bulan" value="{{ $d['bulan'] }}"><input type="hidden" name="hari_kerja" value="{{ $d['hari_kerja'] }}">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-mortarboard me-1"></i> Honor & kewajiban mengajar dosen · {{ $nama }} <span class="badge text-bg-light border">{{ $baris->count() }} dosen</span></span>
        <small class="text-muted">Beban wajib {{ \App\Support\Gaji::aturan('beban_sks') }} SKS · tarif Rp {{ $rp(\App\Support\Gaji::aturan('tarif_sks')) }}/SKS</small>
    </div>
    <div class="card-body small text-muted pb-0">
        Angka sudah terisi dari hitungan otomatis (SKS periode akademik terbaru di eUniversity). Ubah bila perlu, lalu klik <strong>Proses gaji</strong>.
        Angka yang sama dengan hitungan otomatis tidak dianggap koreksi.
        @if ($ada)<br><i class="bi bi-info-circle"></i> Periode ini sudah pernah diproses: koreksi yang tersimpan ditampilkan.@endif
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead class="table-light"><tr><th>Dosen</th><th>Periode ajar</th><th class="text-center">SKS</th><th style="width:190px">Honor mengajar (Rp)</th><th style="width:190px">Potongan kewajiban (Rp)</th></tr></thead>
        <tbody>
        @forelse ($baris as $x)
            <tr>
                <td><strong>{{ $x->nama }}</strong><br><small class="text-muted">{{ $x->nip }} · {{ $x->divisi }}</small></td>
                <td class="small text-muted">{{ $x->periode ?? '-' }}</td>
                <td class="text-center">{{ $x->sks }}</td>
                <td><input name="mengajar[{{ $x->nip }}][honor_mengajar]" data-uang value="{{ $x->isi_honor ?? $x->honor }}" class="form-control form-control-sm {{ $x->isi_honor !== null ? 'border-warning' : '' }}">
                    <small class="text-muted">otomatis {{ $rp($x->honor) }}</small></td>
                <td><input name="mengajar[{{ $x->nip }}][kewajiban_mengajar]" data-uang value="{{ $x->isi_kurang ?? $x->kurang }}" class="form-control form-control-sm {{ $x->isi_kurang !== null ? 'border-warning' : '' }}">
                    <small class="text-muted">otomatis {{ $rp($x->kurang) }}</small></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted">Tidak ada dosen dengan master gaji aktif.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">Gaji dihitung untuk {{ $jumlah }} pegawai (termasuk tenaga kependidikan).</small>
        <div><a href="{{ route('gaji.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
            <button class="btn btn-primary">Proses gaji & lanjut periksa slip <i class="bi bi-arrow-right ms-1"></i></button></div>
    </div>
</form>
@endsection
