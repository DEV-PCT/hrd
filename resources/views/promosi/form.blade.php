@extends('layout')
@section('title', $pj->exists ? 'Perbaiki Usulan Promosi' : 'Usulkan Promosi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('promosi.index') }}" class="text-decoration-none">Promosi</a></li>
@endsection

@section('content')
@php($v = fn ($k) => old($k, $pj->$k))
<form method="post" action="{{ $pj->exists ? route('promosi.update', $pj) : route('promosi.store') }}" class="card" style="max-width:860px">@csrf
    @if ($pj->exists) @method('PUT') @endif
    <div class="card-header"><i class="bi bi-graph-up-arrow me-1"></i> Formulir usulan promosi</div>
    @if ($pj->status === 'dikembalikan' && $pj->catatan)
        <div class="alert alert-warning small m-3 mb-0"><i class="bi bi-arrow-return-left me-1"></i><strong>Dikembalikan HRD:</strong> {{ $pj->catatan }}</div>
    @endif
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Pegawai yang diusulkan *</label>
            <select name="staff_id" class="form-select" required @disabled($pj->exists)>
                <option value="">— pilih pegawai —</option>
                @foreach ($pilihan as $s)<option value="{{ $s->id }}" @selected($v('staff_id') == $s->id)>{{ $s->nama }} · {{ $s->level }} · {{ $s->divisi }}</option>@endforeach
            </select>
            @if ($pj->exists)<input type="hidden" name="staff_id" value="{{ $pj->staff_id }}">@endif
            @if (!Gate::allows('admin'))<div class="form-text">Hanya bawahan langsung Anda. Jabatan sekarang diambil dari data pegawai.</div>@endif</div>
        <div class="col-md-7"><label class="form-label">Jabatan yang diusulkan *</label>
            <input name="jabatan_baru" value="{{ $v('jabatan_baru') }}" maxlength="150" class="form-control" placeholder="mis. Koordinator Keuangan" required></div>
        <div class="col-md-5"><label class="form-label">Divisi / unit</label>
            <input name="divisi_baru" value="{{ $v('divisi_baru') }}" maxlength="150" class="form-control" placeholder="kosongkan bila tetap"></div>
        <div class="col-md-5"><label class="form-label">Hasil penilaian kinerja</label>
            <input name="nilai_kinerja" value="{{ $v('nilai_kinerja') }}" maxlength="100" class="form-control" placeholder="mis. KPI 2026: 88 (Sangat Baik)"></div>
        <div class="col-md-7"><label class="form-label">Tautan lampiran</label>
            <input name="lampiran" type="url" value="{{ $v('lampiran') }}" class="form-control" placeholder="https://drive.google.com/... (penilaian kinerja, portofolio)"></div>
        <div class="col-12"><label class="form-label">Alasan & rekomendasi atasan *</label>
            <textarea name="alasan" rows="5" class="form-control" required placeholder="Prestasi, tanggung jawab yang sudah dijalankan, kesiapan untuk jabatan baru">{{ $v('alasan') }}</textarea></div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="{{ $pj->exists ? route('promosi.show', $pj) : route('promosi.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $pj->exists ? 'Kirim ulang ke HRD' : 'Kirim ke HRD' }}</button>
    </div>
</form>
@endsection
