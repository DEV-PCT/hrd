@extends('layout')
@section('title', 'Usulkan Teguran / SP')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('peringatan.index') }}" class="text-decoration-none">Surat Peringatan</a></li>
@endsection

@section('content')
<form method="post" action="{{ route('peringatan.store') }}" class="card" style="max-width:820px">@csrf
    <div class="card-header"><i class="bi bi-exclamation-octagon me-1"></i> Usulan teguran / surat peringatan</div>
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Pegawai *</label>
            <select name="staff_id" class="form-select" required>
                <option value="">— pilih pegawai —</option>
                @foreach ($pilihan as $s)<option value="{{ $s->id }}" @selected(old('staff_id', $staffId) == $s->id)>{{ $s->nama }} · {{ $s->level }} · {{ $s->divisi }}</option>@endforeach
            </select>
            @if (!Gate::allows('admin'))<div class="form-text">Hanya bawahan langsung Anda.</div>@endif</div>
        <div class="col-12"><label class="form-label">Pelanggaran *</label>
            <input name="pelanggaran" value="{{ old('pelanggaran') }}" maxlength="255" class="form-control" placeholder="mis. Terlambat 3 bulan berturut-turut" required></div>
        <div class="col-12"><label class="form-label">Kronologi kejadian *</label>
            <textarea name="kronologi" rows="5" class="form-control" required placeholder="Waktu, tempat, apa yang terjadi, teguran lisan yang sudah diberikan">{{ old('kronologi') }}</textarea></div>
        <div class="col-12"><label class="form-label">Tautan bukti</label>
            <input name="bukti" type="url" value="{{ old('bukti') }}" class="form-control" placeholder="https://drive.google.com/...">
            <div class="form-text">Opsional: rekap absensi, foto, tangkapan layar, dsb.</div></div>
        <div class="col-12"><div class="alert alert-light border small mb-0"><i class="bi bi-info-circle me-1"></i>
            Jenjang surat (Teguran/SP1/SP2/SP3) ditetapkan HRD berdasarkan surat yang masih berlaku. Pegawai belum melihat usulan ini sampai surat terbit.</div></div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="{{ route('peringatan.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim ke HRD</button>
    </div>
</form>
@endsection
