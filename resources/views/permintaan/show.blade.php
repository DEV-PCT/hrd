@extends('layout')
@section('title', 'Permintaan ' . $r->kode)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('permintaan.index') }}" class="text-decoration-none">Permintaan Pegawai</a></li>
@endsection

@section('content')
@php($P = \App\Models\PermintaanPegawai::class)
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card" id="formulir">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-earmark-person me-1"></i> Formulir Permintaan Karyawan <small class="text-muted">FM/04/INSTITUT/HRD/05-005 · {{ $r->kode }}</small></span>
                <span class="badge text-bg-{{ $P::WARNA[$r->status] ?? 'secondary' }}">{{ $r->status }}</span>
            </div>
            <table class="table table-sm mb-0 small">
                <tr class="table-light"><th colspan="2">Pemohon</th></tr>
                <tr><th style="width:32%">Nama</th><td>{{ $r->pemohon }}</td></tr>
                <tr><th>Jabatan</th><td>{{ $r->jabatan_pemohon ?: '-' }}</td></tr>
                <tr><th>Divisi / prodi</th><td>{{ $r->divisi_pemohon ?: '-' }}</td></tr>
                <tr class="table-light"><th colspan="2">Permintaan tenaga kerja</th></tr>
                <tr><th>Jenis</th><td>{{ $P::JENIS[$r->jenis] ?? $r->jenis }}{{ $r->pengganti ? " (menggantikan {$r->pengganti})" : '' }}</td></tr>
                <tr><th>Status kepegawaian</th><td>{{ $P::STATUS_KEPEGAWAIAN[$r->status_kepegawaian] ?? $r->status_kepegawaian }}</td></tr>
                <tr class="table-light"><th colspan="2">Kebutuhan tenaga kerja</th></tr>
                <tr><th>Jabatan</th><td><strong>{{ $r->jabatan }}</strong> ({{ \App\Models\JalurSeleksi::KATEGORI[$r->kategori] ?? $r->kategori }})</td></tr>
                <tr><th>Level</th><td>{{ $P::LEVEL[$r->level] ?? '-' }}</td></tr>
                <tr><th>Jumlah kebutuhan</th><td>{{ $r->jumlah }} orang</td></tr>
                <tr><th>Tanggal mulai bekerja</th><td>{{ $r->tgl_mulai?->translatedFormat('d F Y') ?? '-' }}</td></tr>
                <tr><th>Divisi / prodi</th><td>{{ $r->divisi ?: '-' }}</td></tr>
                <tr><th>Deskripsi jabatan & pekerjaan</th><td style="white-space:pre-line">{{ $r->deskripsi }}</td></tr>
                <tr class="table-light"><th colspan="2">Kualifikasi</th></tr>
                <tr><th>Jenis kelamin</th><td>{{ $r->jenis_kelamin ?: 'Bebas' }}</td></tr>
                <tr><th>Usia</th><td>{{ $r->usia() ?? 'Bebas' }}</td></tr>
                <tr><th>Status</th><td>{{ $r->status_nikah ?: 'Bebas' }}</td></tr>
                <tr><th>Pendidikan</th><td>{{ $r->pendidikan }}</td></tr>
                <tr><th>Pengalaman</th><td>{{ $r->pengalaman ?: '-' }}</td></tr>
                <tr><th>Kemampuan lainnya</th><td style="white-space:pre-line">{{ $r->kemampuan ?: '-' }}</td></tr>
                <tr class="table-light"><th colspan="2">Persetujuan</th></tr>
                <tr><th>Diajukan</th><td>{{ $r->created_at->translatedFormat('d F Y H:i') }} oleh {{ $r->pemohon }}</td></tr>
                <tr><th>Keputusan Rektor</th><td>@if ($r->diputuskan_pada){{ $r->status === 'Ditolak' ? 'Ditolak' : 'Disetujui' }} oleh {{ $r->diputuskan_oleh }}, {{ $r->diputuskan_pada->translatedFormat('d F Y H:i') }}@if ($r->catatan)<br><span class="text-muted">{{ $r->catatan }}</span>@endif @else <span class="text-muted">Belum diputuskan</span>@endif</td></tr>
            </table>
        </div>
    </div>

    <div class="col-lg-4 d-flex flex-column gap-3">
        @if ($rektor && $r->status === 'Diajukan')
            <div class="card border-warning">
                <div class="card-header bg-warning-subtle"><i class="bi bi-person-check me-1"></i> Keputusan Rektor</div>
                <form method="post" action="{{ route('permintaan.putuskan', $r) }}" class="card-body d-flex flex-column gap-2">@csrf
                    <textarea name="catatan" rows="2" class="form-control form-control-sm" maxlength="255" placeholder="Catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-success flex-fill"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger flex-fill" onclick="return confirm('Tolak permintaan ini?')"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                    </div>
                </form>
            </div>
        @endif

        @can('admin')
            @if ($r->status === 'Disetujui')
                <div class="card border-success"><div class="card-body">
                    <p class="small mb-2">Disetujui Rektor. Buka lowongan dari permintaan ini; isian lowongan diambil dari formulir.</p>
                    <a href="{{ route('rekrutmen.lowongan.create', ['permintaan' => $r->id]) }}" class="btn btn-success w-100"><i class="bi bi-briefcase me-1"></i>Buka Lowongan</a>
                </div></div>
            @endif
        @endcan

        @if ($r->lowongan->isNotEmpty())
            <div class="card"><div class="card-header"><i class="bi bi-briefcase me-1"></i> Lowongan</div>
                <div class="list-group list-group-flush small">
                    @foreach ($r->lowongan as $l)
                        @can('admin')<a href="{{ route('rekrutmen.lowongan.show', $l) }}" class="list-group-item list-group-item-action">@else<div class="list-group-item">@endcan
                            {{ $l->judul }} <span class="badge text-bg-light border">{{ \App\Models\Lowongan::STATUS[$l->status] ?? $l->status }}</span>
                        @can('admin')</a>@else</div>@endcan
                    @endforeach
                </div></div>
        @endif

        <div class="card"><div class="card-body d-flex flex-wrap gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak</button>
            @if ($r->status === 'Diajukan' && ($milik || Gate::allows('admin')))
                <a href="{{ route('permintaan.edit', $r) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Ubah</a>
                <form method="post" action="{{ route('permintaan.batal', $r) }}" onsubmit="return confirm('Batalkan permintaan ini?')">@csrf
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Batalkan</button></form>
            @endif
        </div></div>
    </div>
</div>
<style>@media print { .sidebar, header, nav, .breadcrumb, .col-lg-4 { display: none !important; } .col-lg-8 { width: 100% !important; } }</style>
@endsection
