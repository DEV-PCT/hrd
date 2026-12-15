@extends('layout')
@section('title', $l->exists ? 'Ubah Lowongan' : 'Lowongan Baru')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-briefcase me-1"></i> {{ $l->exists ? $l->judul : 'Lowongan Baru' }}</span>
        @if ($l->exists)
            <div class="d-flex gap-2">
                @if ($l->status !== 'draf')<a href="{{ route('karier.show', $l->kode) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1"></i>Lihat di Karier</a>@endif
                <a href="{{ route('rekrutmen.lowongan.show', $l) }}" class="btn btn-sm btn-primary">Papan Seleksi</a>
            </div>
        @endif
    </div>
    <div class="card-body">
        <form method="post" action="{{ $l->exists ? route('rekrutmen.lowongan.update', $l) : route('rekrutmen.lowongan.store') }}" class="row g-3">
            @csrf
            @if ($l->exists) @method('PUT') @endif
            @if ($l->permintaan_pegawai_id)
                @unless ($l->exists)<input type="hidden" name="permintaan_pegawai_id" value="{{ $l->permintaan_pegawai_id }}">@endunless
                <div class="col-12"><div class="alert alert-success small mb-0"><i class="bi bi-file-earmark-check me-1"></i>Berdasarkan
                    <a href="{{ route('permintaan.show', $l->permintaan_pegawai_id) }}" target="_blank">permintaan pegawai {{ $l->permintaan?->kode }}</a> yang disetujui Rektor{{ $l->exists ? '' : '; isian di bawah diambil dari formulirnya' }}.</div></div>
            @endif
            <div class="col-md-6"><label class="form-label">Judul / posisi *</label><input name="judul" value="{{ old('judul', $l->judul) }}" class="form-control" required maxlength="150" placeholder="mis. Dosen Tetap Prodi Informatika"></div>
            <div class="col-md-2"><label class="form-label">Kategori *</label><select name="kategori" class="form-select" id="kategoriLowongan">@foreach (\App\Models\JalurSeleksi::KATEGORI as $k => $v)<option value="{{ $k }}" @selected(old('kategori', $l->kategori) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Unit / prodi</label><input name="unit" value="{{ old('unit', $l->unit) }}" class="form-control" maxlength="100"></div>
            <div class="col-md-1"><label class="form-label">Jumlah *</label><input type="number" name="jumlah" min="1" value="{{ old('jumlah', $l->jumlah) }}" class="form-control" required></div>
            @unless ($l->exists)
                <div class="col-md-4"><label class="form-label">Jalur seleksi *</label>
                    <select name="jalur_seleksi_id" class="form-select" required>@foreach ($jalur as $j)<option value="{{ $j->id }}" data-kategori="{{ $j->kategori }}" @selected(old('jalur_seleksi_id') == $j->id)>{{ $j->nama }} ({{ $j->tahap->count() }} tahap)</option>@endforeach</select>
                    <div class="form-text">Tahapnya disalin ke lowongan ini dan bisa disesuaikan setelah disimpan.</div></div>
            @endunless
            <div class="col-md-2"><label class="form-label">Dibuka</label><input type="date" name="buka" value="{{ old('buka', $l->buka?->toDateString()) }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Ditutup</label><input type="date" name="tutup" value="{{ old('tutup', $l->tutup?->toDateString()) }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label">Status *</label><select name="status" class="form-select">@foreach (\App\Models\Lowongan::STATUS as $k => $v)<option value="{{ $k }}" @selected(old('status', $l->status) === $k)>{{ $v }}</option>@endforeach</select>
                <div class="form-text">Hanya "Dibuka" yang tampil di halaman karier.</div></div>
            <div class="col-md-6"><label class="form-label">Deskripsi pekerjaan</label><textarea name="deskripsi" rows="5" class="form-control">{{ old('deskripsi', $l->deskripsi) }}</textarea></div>
            <div class="col-md-6"><label class="form-label">Kualifikasi</label><textarea name="kualifikasi" rows="5" class="form-control" placeholder="- Minimal S2 Informatika&#10;- IPK minimal 3,25">{{ old('kualifikasi', $l->kualifikasi) }}</textarea></div>
            <div class="col-md-6"><label class="form-label">Berkas wajib dari pelamar <small class="text-muted">(satu per baris)</small></label>
                <textarea name="berkas_wajib" rows="5" class="form-control">{{ old('berkas_wajib', implode("\n", $l->berkas_wajib ?? [])) }}</textarea></div>
            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button> <a href="{{ route('rekrutmen.index') }}" class="btn btn-outline-secondary">Kembali</a></div>
        </form>
    </div>
</div>

@if ($l->exists)
<div class="card">
    <div class="card-header"><i class="bi bi-list-ol me-1"></i> Tahap Seleksi Lowongan Ini <small class="text-muted fw-normal">· tambah tes lain sesuai posisi (mis. tes portofolio, tes coding)</small></div>
    <div class="table-responsive">@include('rekrutmen._tahap-daftar', ['tahap' => $l->tahap, 'milik' => 'lowongan', 'indukId' => $l->id])</div>
</div>
@else
<script>
    // Pilih jalur yang sesuai kategori
    document.getElementById('kategoriLowongan').addEventListener('change', e => {
        const s = document.querySelector('[name=jalur_seleksi_id]'), o = [...s.options].find(o => o.dataset.kategori === e.target.value);
        if (o) s.value = o.value;
    });
</script>
@endif
@endsection
