@extends('layout')
@section('title', $pj->exists ? 'Perbaiki Formulir Mutasi' : 'Formulir Persetujuan Mutasi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('mutasi.index') }}" class="text-decoration-none">Mutasi</a></li>
@endsection

@section('content')
@php($v = fn ($k) => old($k, $pj->$k))
<form method="post" action="{{ $pj->exists ? route('mutasi.update', $pj) : route('mutasi.store') }}" class="card" style="max-width:860px">@csrf
    @if ($pj->exists) @method('PUT') @endif
    <div class="card-header"><i class="bi bi-arrow-left-right me-1"></i> Formulir persetujuan mutasi</div>
    @if ($pj->status === 'dikembalikan' && $pj->catatan)
        <div class="alert alert-warning small m-3 mb-0"><i class="bi bi-arrow-return-left me-1"></i><strong>Dikembalikan Warek II:</strong> {{ $pj->catatan }}</div>
    @endif
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Pegawai yang dimutasi *</label>
            <select name="staff_id" class="form-select" required @disabled($pj->exists)>
                <option value="">— pilih pegawai —</option>
                @foreach ($pilihan as $s)<option value="{{ $s->id }}" @selected($v('staff_id') == $s->id)>{{ $s->nama }} · {{ $s->level }} · {{ $s->divisi }}</option>@endforeach
            </select>
            @if ($pj->exists)<input type="hidden" name="staff_id" value="{{ $pj->staff_id }}">@endif
            <div class="form-text">Unit & jabatan asal diambil dari data pegawai.</div></div>
        <div class="col-md-6"><label class="form-label">Unit / divisi tujuan *</label>
            <input name="divisi_baru" value="{{ $v('divisi_baru') }}" list="daftarDivisi" maxlength="150" class="form-control" required>
            <datalist id="daftarDivisi">@foreach ($divisi as $dv)<option value="{{ $dv }}">@endforeach</datalist></div>
        <div class="col-md-6"><label class="form-label">Posisi di unit tujuan *</label>
            <input name="jabatan_baru" value="{{ $v('jabatan_baru') }}" maxlength="150" class="form-control" placeholder="mis. Staf Administrasi" required></div>
        <div class="col-md-6"><label class="form-label">Koordinator unit tujuan *</label>
            <input name="koordinator_tujuan" value="{{ old('koordinator_tujuan', $pj->tes['koordinator_tujuan'] ?? '') }}" maxlength="150" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">Hasil penilaian kinerja</label>
            <input name="nilai_kinerja" value="{{ $v('nilai_kinerja') }}" maxlength="100" class="form-control" placeholder="mis. KPI 2026: 85"></div>
        <div class="col-12"><label class="form-label">Tautan job description *</label>
            <input name="lampiran" type="url" value="{{ $v('lampiran') }}" class="form-control" placeholder="https://drive.google.com/... (job description pegawai)" required></div>
        <div class="col-12"><label class="form-label">Alasan & rekomendasi atasan *</label>
            <textarea name="alasan" rows="4" class="form-control" required>{{ $v('alasan') }}</textarea></div>
        <div class="col-12"><div class="form-check">
            <input class="form-check-input" type="checkbox" name="setuju_tujuan" value="1" id="setujuTujuan" @checked(old('setuju_tujuan', $pj->exists))>
            <label class="form-check-label" for="setujuTujuan">Mutasi ini <strong>sudah disetujui kedua belah pihak</strong> (unit asal & unit tujuan).</label></div></div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="{{ $pj->exists ? route('mutasi.show', $pj) : route('mutasi.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $pj->exists ? 'Kirim ulang ke Warek II' : 'Kirim ke Warek II' }}</button>
    </div>
</form>
@endsection
