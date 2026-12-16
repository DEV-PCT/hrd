@extends('layout')
@section('title', $hrd ? 'Catat Pengunduran Diri' : 'Ajukan Pengunduran Diri')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pemberhentian.index') }}" class="text-decoration-none">Pemberhentian</a></li>
@endsection

@section('content')
<form method="post" action="{{ route('pemberhentian.store') }}" class="card" style="max-width:820px">@csrf
    <div class="card-header"><i class="bi bi-box-arrow-right me-1"></i> Surat permohonan pengunduran diri</div>
    <div class="card-body row g-3">
        <div class="col-12"><label class="form-label">Pegawai *</label>
            <select name="staff_id" class="form-select" required @if (!$hrd) readonly @endif>
                @foreach ($pilihan as $s)<option value="{{ $s->id }}" @selected(old('staff_id', $staffId) == $s->id)>{{ $s->nama }} · {{ $s->level }} · {{ $s->divisi }}</option>@endforeach
            </select></div>
        <div class="col-md-5"><label class="form-label">Tanggal terakhir bekerja *</label>
            <input type="date" name="tmt" value="{{ old('tmt', now()->addMonth()->endOfMonth()->toDateString()) }}" min="{{ $hrd ? now()->toDateString() : now()->addMonth()->toDateString() }}" class="form-control" required>
            <div class="form-text">Paling cepat {{ now()->addMonth()->translatedFormat('d F Y') }} (1 bulan dari hari ini).</div></div>
        <div class="col-md-7"><label class="form-label">Tautan surat pengunduran diri</label>
            <input type="url" name="lampiran" value="{{ old('lampiran') }}" class="form-control" placeholder="https://drive.google.com/... (surat bertanda tangan)"></div>
        <div class="col-12"><label class="form-label">Alasan *</label>
            <textarea name="alasan" rows="4" class="form-control" required>{{ old('alasan') }}</textarea></div>
        <div class="col-12"><div class="alert alert-light border small mb-0"><i class="bi bi-info-circle me-1"></i>
            Diteruskan melalui atasan langsung ke Rektor. Setelah disetujui, Anda menyusun <strong>laporan pertanggungjawaban jabatan</strong> dan <strong>serah terima</strong>
            (arsip, inventaris, akun/password, pekerjaan berjalan). Sesuai SOP, Anda tetap bertanggung jawab atas peralihan jabatan selama 3 bulan setelah serah terima.</div></div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2 py-3">
        <a href="{{ route('pemberhentian.index') }}" class="btn btn-outline-secondary">Batal</a>
        <button class="btn btn-danger" onclick="return confirm('Ajukan pengunduran diri?')"><i class="bi bi-send me-1"></i>Ajukan</button>
    </div>
</form>
@endsection
