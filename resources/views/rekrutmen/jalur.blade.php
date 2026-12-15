@extends('layout')
@section('title', 'Jalur & Tahap Seleksi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
@endsection

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    Jalur berisi urutan tahap tes. Saat lowongan dibuat, tahap jalurnya <strong>disalin</strong> ke lowongan (bisa disesuaikan per lowongan tanpa mengubah jalur ini).
    <strong>Bobot</strong> menentukan nilai akhir (total 100%). Tahap <strong>DISC</strong> hanya informasi profil, bukan penentu lulus.
    Tahap <strong>wajib</strong> harus lulus sebelum pelamar lanjut atau diusulkan ke Rektor.</div>

@foreach ($jalur as $j)
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><span class="badge {{ $j->kategori === 'dosen' ? 'text-bg-primary' : 'text-bg-success' }} me-1">{{ \App\Models\JalurSeleksi::KATEGORI[$j->kategori] }}</span> <strong>{{ $j->nama }}</strong>
                @unless ($j->aktif)<span class="badge text-bg-secondary">Nonaktif</span>@endunless</span>
            <span class="d-flex gap-1">
                <form method="post" action="{{ route('rekrutmen.jalur.sop', $j) }}" onsubmit="return confirm('Ganti semua tahap {{ $j->nama }} dengan susunan SOP {{ \App\Models\JalurSeleksi::KATEGORI[$j->kategori] }}? Lowongan yang sudah dibuat tidak berubah.')">@csrf
                    <button class="btn btn-sm btn-outline-primary" title="Seleksi administrasi → tes → wawancara → psikotes → wawancara akhir Rektor"><i class="bi bi-journal-check me-1"></i>Terapkan susunan SOP</button></form>
                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#jalur{{ $j->id }}">Ubah jalur</button>
            </span>
        </div>
        <div class="collapse" id="jalur{{ $j->id }}"><div class="card-body bg-light border-bottom">
            <form method="post" action="{{ route('rekrutmen.jalur.ubah', $j) }}" class="row g-2 align-items-end">@csrf @method('PUT')
                <div class="col-md-4"><label class="form-label small mb-1">Nama</label><input name="nama" value="{{ $j->nama }}" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><label class="form-label small mb-1">Kategori</label><select name="kategori" class="form-select form-select-sm">@foreach (\App\Models\JalurSeleksi::KATEGORI as $k => $v)<option value="{{ $k }}" @selected($j->kategori === $k)>{{ $v }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small mb-1">Keterangan</label><input name="keterangan" value="{{ $j->keterangan }}" class="form-control form-control-sm"></div>
                <div class="col-md-1"><div class="form-check"><input type="hidden" name="aktif" value="0"><input type="checkbox" name="aktif" value="1" class="form-check-input" @checked($j->aktif)><label class="form-check-label small">Aktif</label></div></div>
                <div class="col-md-1"><button class="btn btn-sm btn-primary">Simpan</button></div>
            </form>
        </div></div>
        <div class="table-responsive">@include('rekrutmen._tahap-daftar', ['tahap' => $j->tahap, 'milik' => 'jalur', 'indukId' => $j->id])</div>
    </div>
@endforeach

<div class="card">
    <div class="card-header"><i class="bi bi-plus-lg me-1"></i> Jalur Baru</div>
    <div class="card-body">
        <form method="post" action="{{ route('rekrutmen.jalur.simpan') }}" class="row g-2 align-items-end">@csrf
            <div class="col-md-4"><label class="form-label small mb-1">Nama *</label><input name="nama" class="form-control form-control-sm" required placeholder="mis. Jalur Dosen Praktisi"></div>
            <div class="col-md-2"><label class="form-label small mb-1">Kategori</label><select name="kategori" class="form-select form-select-sm">@foreach (\App\Models\JalurSeleksi::KATEGORI as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label small mb-1">Keterangan</label><input name="keterangan" class="form-control form-control-sm"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-primary">Tambah jalur</button></div>
        </form>
    </div>
</div>
@endsection
