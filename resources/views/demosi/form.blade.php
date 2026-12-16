@extends('layout')
@section('title', $pj->exists ? 'Perbaiki Usulan Demosi' : 'Usulan Demosi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demosi.index') }}" class="text-decoration-none">Demosi</a></li>
@endsection

@section('content')
@php($v = fn ($k) => old($k, $pj->$k))
<form method="post" action="{{ $pj->exists ? route('demosi.update', $pj) : route('demosi.store') }}" class="card" style="max-width:860px">@csrf
    @if ($pj->exists) @method('PUT') @endif
    <div class="card-header"><i class="bi bi-graph-down-arrow me-1"></i> Formulir usulan demosi (perubahan status)</div>
    @if ($pj->status === 'dikembalikan' && $pj->catatan)
        <div class="alert alert-warning small m-3 mb-0"><i class="bi bi-arrow-return-left me-1"></i><strong>Dikembalikan:</strong> {{ $pj->catatan }}</div>
    @endif
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Pegawai yang diusulkan *</label>
            <select name="staff_id" class="form-select" required @disabled($pj->exists)>
                <option value="">— pilih pegawai —</option>
                @foreach ($pilihan as $s)<option value="{{ $s->id }}" @selected($v('staff_id') == $s->id)>{{ $s->nama }} · {{ $s->level }} · {{ $s->divisi }}</option>@endforeach
            </select>
            @if ($pj->exists)<input type="hidden" name="staff_id" value="{{ $pj->staff_id }}">@endif</div>
        <div class="col-md-7"><label class="form-label">Jabatan / status setelah demosi *</label>
            <input name="jabatan_baru" value="{{ $v('jabatan_baru') }}" maxlength="150" class="form-control" placeholder="mis. Staf (semula Koordinator)" required></div>
        <div class="col-md-5"><label class="form-label">Divisi / unit</label>
            <input name="divisi_baru" value="{{ $v('divisi_baru') }}" maxlength="150" class="form-control" placeholder="kosongkan bila tetap"></div>
        <div class="col-md-5"><label class="form-label">Hasil penilaian kinerja</label>
            <input name="nilai_kinerja" value="{{ $v('nilai_kinerja') }}" maxlength="100" class="form-control" placeholder="mis. KPI 2026: 55 (Kurang)"></div>
        <div class="col-md-7"><label class="form-label">Tautan lampiran</label>
            <input name="lampiran" type="url" value="{{ $v('lampiran') }}" class="form-control" placeholder="https://drive.google.com/... (laporan atasan, bukti)"></div>
        <div class="col-12"><label class="form-label">Laporan atasan & alasan usulan *</label>
            <textarea name="alasan" rows="5" class="form-control" required placeholder="Kronologi, pelanggaran/kinerja, pembinaan yang sudah dilakukan">{{ $v('alasan') }}</textarea></div>
        <div class="col-12"><div class="alert alert-light border small mb-0"><i class="bi bi-shield-lock me-1"></i>Usulan diteruskan ke Rektor dan bersifat rahasia; pegawai baru melihatnya setelah SK terbit.</div></div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="{{ $pj->exists ? route('demosi.show', $pj) : route('demosi.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $pj->exists ? 'Ajukan ulang ke Rektor' : 'Ajukan ke Rektor' }}</button>
    </div>
</form>
@endsection
