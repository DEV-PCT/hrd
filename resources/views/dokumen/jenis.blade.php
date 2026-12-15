@extends('layout')
@section('title', 'Jenis Dokumen Pegawai')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pengaturan.index') }}" class="text-decoration-none">Pengaturan</a></li>
@endsection

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    Jenis dokumen yang bisa diunggah di profil pegawai. <strong>Wajib</strong> dihitung di kelengkapan dokumen.
    <strong>Pantau berlaku</strong> (mis. SK jabatan, kontrak) meminta tanggal berlaku sampai dan diingatkan <strong>2 bulan sebelum habis</strong> di dashboard & menu <a href="{{ route('dokumen.pantau') }}">SK &amp; Kontrak Habis</a>.
    Jenis yang sudah dipakai tidak bisa dihapus, cukup dinonaktifkan.</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Urut</th><th>Nama</th><th class="text-center">Wajib</th><th class="text-center">Nomor</th><th class="text-center">Pantau berlaku</th><th class="text-center">Aktif</th><th class="text-end">Dokumen</th><th></th></tr></thead>
                @foreach ($jenis as $j)
                    <tr class="{{ $j->aktif ? '' : 'opacity-50' }}">
                        <td class="text-muted">{{ $j->urutan }}</td>
                        <td><span class="fw-medium">{{ $j->nama }}</span>@if ($j->keterangan)<br><small class="text-muted">{{ $j->keterangan }}</small>@endif</td>
                        @foreach (['wajib', 'pakai_nomor', 'pantau_berlaku', 'aktif'] as $k)
                            <td class="text-center">@if ($j->$k)<i class="bi bi-check-circle-fill text-success"></i>@else<span class="text-muted">–</span>@endif</td>
                        @endforeach
                        <td class="text-end">{{ $j->dokumen_count }}</td>
                        <td class="text-end"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#ubah{{ $j->id }}">Ubah</button></td>
                    </tr>
                    <tr class="collapse" id="ubah{{ $j->id }}"><td colspan="8" class="bg-light">
                        @include('dokumen._form-jenis', ['j' => $j])
                    </td></tr>
                @endforeach
            </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Tambah Jenis Dokumen</div>
            <div class="card-body">@include('dokumen._form-jenis', ['j' => new \App\Models\JenisDokumen(['aktif' => true])])</div>
        </div>
    </div>
</div>
@endsection
