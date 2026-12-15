@extends('layout')
@section('title', 'Pegawai Baru')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
@endsection

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    Setelah Rektor menerima pelamar (SOP langkah 9–13): HRD membuat <strong>Surat Perjanjian Kerja</strong> (dan <strong>SK</strong> untuk dosen tetap),
    pegawai menandatangani, Kaprodi/Koordinator menjelaskan <strong>job description</strong>, HRD memberi <strong>basic training</strong>,
    lalu riwayat pelatihan & data pegawai diperbarui.</div>

@if ($belum->isNotEmpty())
    <div class="card border-warning mb-3">
        <div class="card-header bg-warning-subtle"><i class="bi bi-hourglass-split me-1"></i> Diterima Rektor, belum diproses ({{ $belum->count() }})</div>
        <div class="list-group list-group-flush">
            @foreach ($belum as $pl)
                <a href="{{ route('penerimaan.show', $pl) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                    <span><strong>{{ $pl->nama }}</strong> <small class="text-muted">· {{ $pl->lowongan->judul }} · diterima {{ $pl->diputuskan_pada?->translatedFormat('d M Y') }}</small></span>
                    <span class="btn btn-sm btn-warning">Proses</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

<div class="card">
    <form class="card-header d-flex gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach (['Proses' => 'Sedang diproses', 'Selesai' => 'Selesai', 'semua' => 'Semua'] as $k => $t)<option value="{{ $k }}" @selected($status === $k)>{{ $t }}</option>@endforeach
        </select>
        <span class="small text-muted ms-auto">{{ $data->count() }} orang</span>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Nama</th><th>Jabatan</th><th>Hubungan kerja</th><th>Mulai</th><th>Akun pegawai</th><th style="width:180px">Orientasi</th><th></th></tr></thead>
        <tbody>
        @forelse ($data as $p)
            <tr>
                <td><strong>{{ $p->pelamar->nama }}</strong><br><small class="text-muted">{{ $p->pelamar->lowongan->judul }}</small></td>
                <td class="small">{{ $p->jabatan }}<br><span class="text-muted">{{ $p->unit }}</span></td>
                <td class="small">{{ \App\Models\PenerimaanPegawai::HUBUNGAN[$p->hubungan] }}@if ($p->tgl_selesai)<br><span class="text-muted">s/d {{ $p->tgl_selesai->translatedFormat('d M Y') }}</span>@endif</td>
                <td class="small">{{ $p->tgl_mulai->translatedFormat('d M Y') }}</td>
                <td class="small">@if ($p->staff)<a href="{{ route('staff.show', $p->staff) }}">{{ $p->staff->nama }}</a>@else<span class="text-muted">belum</span>@endif</td>
                <td><div class="progress" style="height:8px" title="{{ $p->persen() }}%"><div class="progress-bar {{ $p->persen() === 100 ? 'bg-success' : '' }}" style="width:{{ $p->persen() }}%"></div></div><small class="text-muted">{{ $p->persen() }}%</small></td>
                <td class="text-end"><a href="{{ route('penerimaan.show', $p->pelamar) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
