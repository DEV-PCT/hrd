@extends('karier.layout')
@section('title', $l->judul)
@section('content')
<a href="{{ route('karier.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Semua lowongan</a>
<div class="row g-4 mt-1">
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <span class="badge {{ $l->kategori === 'dosen' ? 'text-bg-primary' : 'text-bg-success' }}">{{ \App\Models\JalurSeleksi::KATEGORI[$l->kategori] }}</span>
            <h3 class="mt-2 mb-1">{{ $l->judul }}</h3>
            <div class="text-muted mb-3">{{ $l->unit }} · dibutuhkan {{ $l->jumlah }} orang<br>
                <i class="bi bi-calendar-event me-1"></i>{{ $l->tutup ? 'Pendaftaran ditutup ' . $l->tutup->translatedFormat('d F Y') : 'Dibuka sampai terpenuhi' }}</div>
            @if ($l->deskripsi)<h6>Deskripsi</h6><div class="small mb-3" style="white-space:pre-line">{{ $l->deskripsi }}</div>@endif
            @if ($l->kualifikasi)<h6>Kualifikasi</h6><div class="small mb-3" style="white-space:pre-line">{{ $l->kualifikasi }}</div>@endif
            <h6>Tahap seleksi</h6>
            <ol class="langkah ps-0 small mb-0">@foreach ($l->tahap as $t)<li>{{ $t->nama }}</li>@endforeach<li>Keputusan Rektor</li></ol>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
        @if (!$l->bisaDilamar())
            <div class="text-center text-muted py-5"><i class="bi bi-lock fs-1 d-block mb-2"></i>Pendaftaran lowongan ini sudah ditutup.</div>
        @else
            <h5 class="mb-3"><i class="bi bi-send me-1"></i>Form Lamaran</h5>
            <form method="post" action="{{ route('karier.lamar', $l->kode) }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <input name="situs" class="d-none" tabindex="-1" autocomplete="off">
                <div class="col-12 fw-semibold small text-primary mt-1">Data diri</div>
                <div class="col-md-8"><label class="form-label small mb-1">Nama lengkap & gelar *</label><input name="nama" value="{{ old('nama') }}" class="form-control" required maxlength="150"></div>
                <div class="col-md-4"><label class="form-label small mb-1">Jenis kelamin *</label><select name="jenis_kelamin" class="form-select" required><option value="">Pilih</option><option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option><option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option></select></div>
                <div class="col-md-6"><label class="form-label small mb-1">Email *</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required><div class="form-text">Jadwal tes & hasil seleksi dikirim ke email ini.</div></div>
                <div class="col-md-6"><label class="form-label small mb-1">No. HP / WA *</label><input name="hp" value="{{ old('hp') }}" class="form-control" required maxlength="30"></div>
                <div class="col-md-4"><label class="form-label small mb-1">NIK</label><input name="nik" value="{{ old('nik') }}" class="form-control" inputmode="numeric" maxlength="16"></div>
                <div class="col-md-4"><label class="form-label small mb-1">Tempat lahir</label><input name="tempat_lahir" value="{{ old('tempat_lahir') }}" class="form-control"></div>
                <div class="col-md-4"><label class="form-label small mb-1">Tanggal lahir</label><input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="form-control"></div>
                <div class="col-12"><label class="form-label small mb-1">Alamat</label><input name="alamat" value="{{ old('alamat') }}" class="form-control" maxlength="255"></div>
                <div class="col-12 fw-semibold small text-primary mt-3">Pendidikan terakhir</div>
                <div class="col-md-3"><label class="form-label small mb-1">Jenjang *</label><select name="pendidikan" class="form-select" required><option value="">Pilih</option>@foreach (\App\Models\Pelamar::PENDIDIKAN as $j)<option @selected(old('pendidikan') === $j)>{{ $j }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small mb-1">Jurusan *</label><input name="jurusan" value="{{ old('jurusan') }}" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label small mb-1">Kampus / sekolah *</label><input name="institusi" value="{{ old('institusi') }}" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label small mb-1">IPK</label><input name="ipk" value="{{ old('ipk') }}" class="form-control" inputmode="decimal" placeholder="3.50"></div>
                <div class="col-12"><label class="form-label small mb-1">Pengalaman kerja / mengajar / penelitian</label><textarea name="pengalaman" rows="3" class="form-control" maxlength="3000">{{ old('pengalaman') }}</textarea></div>
                <div class="col-12 fw-semibold small text-primary mt-3">Berkas <span class="fw-normal text-muted">(PDF/JPG/PNG, maks. 5 MB per berkas)</span></div>
                @foreach ($l->berkas_wajib ?: \App\Models\Lowongan::BERKAS_BAWAAN as $i => $nama)
                    <div class="col-md-6">@php($opsional = \App\Models\Lowongan::berkasOpsional($nama))<label class="form-label small mb-1">{{ $nama }}{{ $opsional ? '' : ' *' }}</label><input type="file" name="berkas[{{ $i }}]" class="form-control form-control-sm" @required(!$opsional) accept=".pdf,.jpg,.jpeg,.png"></div>
                @endforeach
                <div class="col-12 mt-3"><div class="form-check"><input type="checkbox" name="setuju" value="1" class="form-check-input" id="setuju" required>
                    <label class="form-check-label small" for="setuju">Saya menyatakan data dan berkas yang saya kirim benar, dan bersedia mengikuti seluruh tahap seleksi.</label></div></div>
                <div class="col-12"><button class="btn btn-primary px-4"><i class="bi bi-send me-1"></i>Kirim Lamaran</button></div>
            </form>
        @endif
        </div></div>
    </div>
</div>
@endsection
