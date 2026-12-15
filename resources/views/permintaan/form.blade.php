@extends('layout')
@section('title', $r->exists ? 'Ubah Permintaan ' . $r->kode : 'Formulir Permintaan Pegawai')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('permintaan.index') }}" class="text-decoration-none">Permintaan Pegawai</a></li>
@endsection

@section('content')
@php($v = fn ($k) => old($k, $r->$k))
<form method="post" action="{{ $r->exists ? route('permintaan.update', $r) : route('permintaan.store') }}" class="card">
    @csrf @if ($r->exists) @method('PUT') @endif
    <div class="card-header"><i class="bi bi-file-earmark-person me-1"></i> Formulir Permintaan Karyawan <small class="text-muted">FM/04/INSTITUT/HRD/05-005</small></div>
    <div class="card-body row g-3">
        <div class="col-12 fw-semibold text-primary small">Pemohon</div>
        <div class="col-md-4"><label class="form-label small mb-1">Nama *</label><input name="pemohon" value="{{ $v('pemohon') }}" class="form-control" required maxlength="150"></div>
        <div class="col-md-4"><label class="form-label small mb-1">Jabatan</label><input name="jabatan_pemohon" value="{{ $v('jabatan_pemohon') }}" class="form-control" maxlength="150" placeholder="mis. Kaprodi Informatika"></div>
        <div class="col-md-4"><label class="form-label small mb-1">Divisi / prodi</label><input name="divisi_pemohon" value="{{ $v('divisi_pemohon') }}" class="form-control" maxlength="150"></div>

        <div class="col-12 fw-semibold text-primary small mt-4">Permintaan tenaga kerja</div>
        <div class="col-md-4"><label class="form-label small mb-1">Jenis permintaan *</label>
            <select name="jenis" class="form-select" id="jenisPermintaan">@foreach (\App\Models\PermintaanPegawai::JENIS as $k => $t)<option value="{{ $k }}" @selected($v('jenis') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-4" id="kolomPengganti"><label class="form-label small mb-1">Menggantikan (nama pegawai)</label><input name="pengganti" value="{{ $v('pengganti') }}" class="form-control" maxlength="150"></div>
        <div class="col-md-4"><label class="form-label small mb-1">Status kepegawaian *</label>
            <select name="status_kepegawaian" class="form-select">@foreach (\App\Models\PermintaanPegawai::STATUS_KEPEGAWAIAN as $k => $t)<option value="{{ $k }}" @selected($v('status_kepegawaian') === $k)>{{ $t }}</option>@endforeach</select></div>

        <div class="col-12 fw-semibold text-primary small mt-4">Kebutuhan tenaga kerja</div>
        <div class="col-md-2"><label class="form-label small mb-1">Kategori *</label>
            <select name="kategori" class="form-select">@foreach (\App\Models\JalurSeleksi::KATEGORI as $k => $t)<option value="{{ $k }}" @selected($v('kategori') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label small mb-1">Jabatan *</label><input name="jabatan" value="{{ $v('jabatan') }}" class="form-control" required maxlength="150" placeholder="mis. Dosen Tetap Informatika / Staf Keuangan"></div>
        <div class="col-md-2"><label class="form-label small mb-1">Level</label>
            <select name="level" class="form-select"><option value="">-</option>@foreach (\App\Models\PermintaanPegawai::LEVEL as $k => $t)<option value="{{ $k }}" @selected($v('level') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-1"><label class="form-label small mb-1">Jumlah *</label><input type="number" name="jumlah" min="1" max="100" value="{{ $v('jumlah') }}" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label small mb-1">Tanggal mulai bekerja</label><input type="date" name="tgl_mulai" value="{{ old('tgl_mulai', $r->tgl_mulai?->format('Y-m-d')) }}" class="form-control"></div>
        <div class="col-md-4"><label class="form-label small mb-1">Divisi / prodi penempatan</label><input name="divisi" value="{{ $v('divisi') }}" class="form-control" maxlength="150"></div>
        <div class="col-12"><label class="form-label small mb-1">Deskripsi jabatan dan pekerjaan *</label><textarea name="deskripsi" rows="4" class="form-control" required maxlength="5000">{{ $v('deskripsi') }}</textarea></div>

        <div class="col-12 fw-semibold text-primary small mt-4">Kualifikasi</div>
        <div class="col-md-3"><label class="form-label small mb-1">Jenis kelamin</label>
            <select name="jenis_kelamin" class="form-select">@foreach (['' => 'Bebas', 'Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan'] as $k => $t)<option value="{{ $k }}" @selected($v('jenis_kelamin') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Usia (tahun)</label>
            <div class="input-group"><input type="number" name="usia_min" value="{{ $v('usia_min') }}" class="form-control" min="17" max="70" placeholder="min"><span class="input-group-text">s/d</span><input type="number" name="usia_max" value="{{ $v('usia_max') }}" class="form-control" min="17" max="70" placeholder="maks"></div></div>
        <div class="col-md-3"><label class="form-label small mb-1">Status</label>
            <select name="status_nikah" class="form-select">@foreach (['' => 'Bebas', 'Belum menikah' => 'Belum menikah', 'Menikah' => 'Menikah'] as $k => $t)<option value="{{ $k }}" @selected($v('status_nikah') === $k)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label small mb-1">Pendidikan *</label><input name="pendidikan" value="{{ $v('pendidikan') }}" class="form-control" required maxlength="150" placeholder="mis. S2 Informatika"></div>
        <div class="col-md-6"><label class="form-label small mb-1">Pengalaman</label><input name="pengalaman" value="{{ $v('pengalaman') }}" class="form-control" maxlength="255" placeholder="mis. minimal 1 tahun"></div>
        <div class="col-md-6"><label class="form-label small mb-1">Kemampuan lainnya</label><textarea name="kemampuan" rows="2" class="form-control" maxlength="3000">{{ $v('kemampuan') }}</textarea></div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $r->exists ? 'Simpan' : 'Ajukan ke Rektor' }}</button>
        <a href="{{ $r->exists ? route('permintaan.show', $r) : route('permintaan.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
<script>
    (function () {
        const j = document.getElementById('jenisPermintaan'), k = document.getElementById('kolomPengganti');
        const atur = () => k.style.display = j.value === 'penggantian' ? '' : 'none';
        j.addEventListener('change', atur); atur();
    })();
</script>
@endsection
