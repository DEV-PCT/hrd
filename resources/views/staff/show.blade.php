@extends('layout')
@section('title', $staff->nama)

@section('breadcrumb')
    @if (Gate::allows('admin'))<li class="breadcrumb-item"><a href="{{ route('staff.index') }}" class="text-decoration-none">Data Pegawai</a></li>@endif
@endsection

@section('actions')
    @if (Gate::allows('admin'))<a href="{{ route('staff.edit', $staff) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Ubah Data</a>@endif
@endsection

@section('content')
@php($profilDosen = $staff->dosen ?? \App\Models\Dosen::whereIn('staff_id', \App\Models\Staff::satuOrang([$staff->id]))->first())
<div class="row g-3">
    <div class="{{ $profilDosen ? 'col-xl-4 d-flex flex-column gap-3' : 'col-md-6' }}">
        <div class="card {{ $profilDosen ? '' : 'h-100' }}">
            @php($milikSaya = \App\Models\Staff::akunSatuOrang(auth()->user()->staff_id)->contains($staff->id))
            @php($usulan = \App\Http\Controllers\BiodataSayaController::usulan($staff))
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Data Pokok <small class="text-muted">(eUniversity)</small></span>
                @if ($milikSaya && !$usulan && !Gate::allows('admin'))<button type="button" class="btn btn-sm btn-outline-primary py-0" data-bs-toggle="modal" data-bs-target="#dialogBiodata"><i class="bi bi-pencil me-1"></i>Ubah biodata</button>@endif
            </div>
            @if ($usulan)
                <div class="alert alert-warning small m-2 mb-0">
                    <strong><i class="bi bi-hourglass-split me-1"></i>Usulan perubahan biodata</strong> <span class="text-muted">· {{ \Illuminate\Support\Carbon::parse($usulan['waktu'])->translatedFormat('d M Y H:i') }}</span>
                    <ul class="mb-2 mt-1 ps-3">@foreach ($usulan['data'] as $k => $v)<li>{{ \App\Http\Controllers\BiodataSayaController::KOLOM[$k] }}: <strong>{{ $k === 'jenis_kelamin' ? (['L' => 'Laki-laki', 'P' => 'Perempuan'][$v] ?? $v) : ($k === 'tgl_lahir' ? \Illuminate\Support\Carbon::parse($v)->format('d-m-Y') : $v) }}</strong></li>@endforeach</ul>
                    @if ($usulan['catatan'])<div class="mb-2">Catatan: {{ $usulan['catatan'] }}</div>@endif
                    <div class="d-flex gap-2 flex-wrap">
                        @if (Gate::allows('admin'))
                            <form method="post" action="{{ route('staff.biodata.terapkan', $staff) }}">@csrf<button class="btn btn-sm btn-success">Terapkan ke eUniversity</button></form>
                            <form method="post" action="{{ route('staff.biodata.tolak', $staff) }}" class="d-flex gap-1" onsubmit="return confirm('Tolak usulan ini?')">@csrf @method('delete')<input name="alasan" class="form-control form-control-sm" placeholder="Alasan (opsional)"><button class="btn btn-sm btn-outline-danger">Tolak</button></form>
                        @else
                            <span class="text-muted">Menunggu diterapkan HRD.</span>
                            <form method="post" action="{{ route('staff.biodata.tolak', $staff) }}" onsubmit="return confirm('Batalkan usulan?')">@csrf @method('delete')<button class="btn btn-sm btn-link p-0 text-danger">Batalkan</button></form>
                        @endif
                    </div>
                </div>
            @endif
            <table class="table mb-0">
                <tr><th style="width:40%">NIP</th><td>{{ $staff->nip ?? '-' }}</td></tr>
                <tr><th>Username</th><td>{{ $staff->username }}</td></tr>
                <tr><th>Divisi</th><td>{{ $staff->divisi ?? '-' }}</td></tr>
                <tr><th>Level / Jabatan</th><td>{{ $staff->level ?? '-' }}</td></tr>
                <tr><th>Mulai Kerja</th><td>{{ $staff->mulai_kerja?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><th>TTL</th><td>{{ $staff->tempat_lahir }}{{ $staff->tgl_lahir ? ', '.$staff->tgl_lahir->format('d-m-Y') : '' }}</td></tr>
                <tr><th>Jenis Kelamin</th><td>{{ ['L' => 'Laki-laki', 'P' => 'Perempuan'][$staff->jenis_kelamin] ?? '-' }}</td></tr>
                <tr><th>Agama / Gol. Darah</th><td>{{ $staff->agama ?? '-' }} / {{ $staff->gol_dar ?? '-' }}</td></tr>
                <tr><th>No. HP</th><td>{{ $staff->no_hp ?? '-' }}</td></tr>
                <tr><th>Alamat</th><td>{{ $staff->alamat ?? '-' }}</td></tr>
            </table>
        </div>
    @if (!$profilDosen)
    </div>
    <div class="col-md-6 d-flex flex-column gap-3">
    @endif
        <div class="card">
            <div class="card-header">Kepegawaian <small class="text-muted">(HRD)</small></div>
            <table class="table mb-0">
                <tr><th style="width:40%">Status</th><td>{{ $staff->status_kepegawaian ?? '-' }}</td></tr>
                <tr><th>Pendidikan Terakhir</th><td>{{ $staff->pendidikan_terakhir ?? '-' }}</td></tr>
                <tr><th>Atasan</th><td>
                    @if ($staff->atasan)
                        <a href="{{ Gate::allows('admin') ? route('staff.show', $staff->atasan) : '#' }}" class="text-decoration-none">{{ $staff->atasan->nama }}</a>
                        <br><small class="text-muted">{{ $staff->atasan->level }} · {{ $staff->atasan->divisi }}</small>
                    @else
                        <span class="text-muted">Belum diatur</span>
                    @endif
                </td></tr>
                <tr><th>Bawahan</th><td>{{ $staff->bawahan->pluck('nama')->join(', ') ?: '-' }}</td></tr>
            </table>
        </div>


        @include('riwayat._daftar', ['staffId' => $staff->id])

        @if (\App\Support\Fitur::rekrutmen())@include('training._profil')@endif

        @php($ds = $staff->dosen)
        @if ($ds || Gate::allows('admin'))
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                Data Dosen
                @if (Gate::allows('admin'))
                    <a href="{{ $ds ? route('dosen.edit', $ds) : route('dosen.create', ['staff_id' => $staff->id]) }}" class="btn btn-sm btn-outline-primary">{{ $ds ? 'Ubah' : 'Daftarkan sebagai Dosen' }}</a>
                @endif
            </div>
            @if ($ds)
            <table class="table mb-0">
                <tr><th style="width:40%">NIDN</th><td>{{ $ds->nidn ?: '-' }}</td></tr>
                <tr><th>Program Studi</th><td>{{ $ds->program_studi ?: '-' }}</td></tr>
                <tr><th>Jabatan Fungsional</th><td>{{ $ds->jabatan_fungsional ?: '-' }}</td></tr>
                <tr><th>Sertifikasi Dosen</th><td>{{ $ds->serdos ? 'Sudah' : 'Belum' }}</td></tr>
            </table>
            @else
            <div class="card-body text-muted small">Pegawai ini belum terdaftar sebagai dosen.</div>
            @endif
        </div>
        @endif
    @if ($profilDosen)
        @include('_jatah-cuti', ['jatah' => $jatah, 'ajukan' => $staff->id == auth()->user()->staff_id])
        @include('peringatan._profil')
        @include('promosi._profil')
    </div>
    {{-- Dosen: karier & capaian, kompetensi, dokumen di kolom lebar --}}
    <div class="col-xl-8 d-flex flex-column gap-3">
        @include('dosen._capaian', ['cDosen' => $profilDosen])
        @include('dosen._kompetensi', ['kDosen' => $profilDosen])
        @if (\App\Support\Fitur::dokumen())@include('dokumen._profil')@endif
    </div>
    @else
    </div>
    <div class="col-md-6">
        @if (\App\Support\Fitur::dokumen())@include('dokumen._profil')@endif
        @include('_jatah-cuti', ['jatah' => $jatah, 'ajukan' => $staff->id == auth()->user()->staff_id])
        @include('peringatan._profil')
        @include('promosi._profil')
    </div>
    @endif
</div>

@if ($milikSaya && !Gate::allows('admin'))
    {{-- Ubah biodata (usulan ke HRD) --}}
    <div class="modal fade" id="dialogBiodata" tabindex="-1" aria-hidden="true"><div class="modal-dialog">
        <form method="post" action="{{ route('staff.biodata.usul', $staff) }}" class="modal-content">@csrf
            <div class="modal-header"><h6 class="modal-title mb-0">Ubah biodata</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2 small">
                <div class="col-12 text-muted">Perubahan dikirim ke HRD dan baru berlaku setelah HRD menerapkannya. Nama, NIP, divisi, jabatan, dan tanggal mulai kerja hanya bisa diubah HRD.</div>
                <div class="col-6"><label class="form-label mb-0">Tempat lahir</label><input name="tempat_lahir" class="form-control form-control-sm" value="{{ old('tempat_lahir', $staff->tempat_lahir) }}" required></div>
                <div class="col-6"><label class="form-label mb-0">Tanggal lahir</label><input type="date" name="tgl_lahir" class="form-control form-control-sm" value="{{ old('tgl_lahir', $staff->tgl_lahir?->format('Y-m-d')) }}" required></div>
                <div class="col-6"><label class="form-label mb-0">Jenis kelamin</label><select name="jenis_kelamin" class="form-select form-select-sm">@foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $k => $l)<option value="{{ $k }}" @selected(old('jenis_kelamin', $staff->jenis_kelamin) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label mb-0">Agama</label><select name="agama" class="form-select form-select-sm">@foreach (\App\Models\Dosen::AGAMA as $a)<option @selected(old('agama', $staff->agama) === $a)>{{ $a }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label mb-0">Golongan darah</label><select name="gol_dar" class="form-select form-select-sm"><option value="">–</option>@foreach (\App\Models\Dosen::GOL_DAR as $g)<option @selected(old('gol_dar', $staff->gol_dar) === $g)>{{ $g }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label mb-0">No. HP</label><input name="no_hp" class="form-control form-control-sm" value="{{ old('no_hp', $staff->no_hp) }}" maxlength="15" required></div>
                <div class="col-12"><label class="form-label mb-0">Alamat</label><textarea name="alamat" rows="2" class="form-control form-control-sm" required>{{ old('alamat', $staff->alamat) }}</textarea></div>
                <div class="col-12"><label class="form-label mb-0">Catatan untuk HRD</label><input name="catatan" class="form-control form-control-sm" placeholder="mis. pindah alamat, nomor HP baru"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-sm btn-primary">Kirim ke HRD</button></div>
        </form>
    </div></div>
    @if ($errors->hasAny(['tempat_lahir', 'tgl_lahir', 'jenis_kelamin', 'agama', 'gol_dar', 'no_hp', 'alamat']))
        <script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('dialogBiodata')).show());</script>
    @endif

    {{-- Pengunduran diri: paling bawah, dengan peringatan --}}
    @if (Route::has('pemberhentian.index'))
        <div class="border-top mt-4 pt-3 small text-muted d-flex flex-wrap gap-2 align-items-center">
            <i class="bi bi-exclamation-triangle text-warning"></i>
            <span>Gunakan hanya bila Anda <strong>benar-benar akan berhenti bekerja</strong>. Pengajuan langsung diteruskan ke atasan, Rektor, dan HRD.</span>
            <a href="{{ route('pemberhentian.index') }}" class="link-secondary" onclick="return confirm('Anda yakin ingin membuka pengajuan PENGUNDURAN DIRI?\n\nJangan lanjutkan bila tidak ada keperluan untuk berhenti bekerja.')"><i class="bi bi-box-arrow-right me-1"></i>Pengunduran diri</a>
        </div>
    @endif
@endif
@endsection
