@extends('layout')
@section('title', $a['judul'])

@section('content')
@php($warna = ['Rektor' => 'danger', 'Rektor Yayasan' => 'danger', 'HRD' => 'primary', 'Wakil Rektor II' => 'warning', 'Koordinator Divisi' => 'success', 'Tim investigasi' => 'info', 'Atasan langsung' => 'success', 'Pegawai' => 'secondary', 'Sistem' => 'dark'])
<div class="alert alert-warning d-flex align-items-center gap-2 small"><i class="bi bi-cone-striped fs-5"></i>
    <div><strong>Modul sedang disiapkan.</strong> Halaman ini menampilkan alur kerjanya dulu sebagai panduan; pengajuan dan persetujuan online menyusul.</div></div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-{{ $a['ikon'] }} me-1"></i> Alur {{ $a['judul'] }} <small class="text-muted">· {{ $a['sop'] }}</small></div>
            <div class="card-body">
                <p class="text-muted small">{{ $a['tujuan'] }}</p>
                <ol class="list-unstyled mb-0 position-relative">
                    <li class="d-flex gap-3 pb-3"><span class="badge rounded-pill text-bg-light border" style="width:2rem">●</span><span class="small text-muted">Mulai</span></li>
                    @foreach ($a['langkah'] as $i => $l)
                        <li class="d-flex gap-3 pb-3">
                            <span class="badge rounded-pill text-bg-primary align-self-start" style="width:2rem">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 border-start ps-3">
                                <span class="badge text-bg-{{ $warna[$l[0]] ?? 'secondary' }} mb-1">{{ $l[0] }}</span>
                                <div>{{ $l[1] }}</div>
                                @if (!empty($l[2]))<small class="text-muted"><i class="bi bi-file-earmark-text me-1"></i>{{ $l[2] }}</small>@endif
                            </div>
                        </li>
                    @endforeach
                    <li class="d-flex gap-3"><span class="badge rounded-pill text-bg-success" style="width:2rem"><i class="bi bi-check-lg"></i></span><span class="small text-muted">Selesai</span></li>
                </ol>
            </div>
        </div>
    </div>
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card"><div class="card-header small fw-semibold">Penanggung jawab</div><div class="card-body small">{{ $a['penanggung'] }}</div></div>
        <div class="card"><div class="card-header small fw-semibold">Pihak terkait</div>
            <ul class="list-group list-group-flush small">@foreach ($a['pihak'] as $x)<li class="list-group-item">{{ $x }}</li>@endforeach</ul></div>
        <div class="card"><div class="card-header small fw-semibold">Ketentuan</div>
            <ul class="list-group list-group-flush small">@foreach ($a['ketentuan'] as $x)<li class="list-group-item">{{ $x }}</li>@endforeach</ul></div>
        <div class="card"><div class="card-header small fw-semibold">Dokumen terkait</div>
            <ul class="list-group list-group-flush small">@foreach (collect($a['langkah'])->pluck(2)->filter()->unique() as $x)<li class="list-group-item"><i class="bi bi-file-earmark-text me-1"></i>{{ $x }}</li>@endforeach</ul></div>
    </div>
</div>
@endsection
