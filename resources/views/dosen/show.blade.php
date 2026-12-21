@extends('layout')
@section('title', $dosen->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dosen.index') }}" class="text-decoration-none">Data Dosen</a></li>
@endsection

@section('actions')
    @if ($dosen->staff)<a href="{{ route('staff.show', $dosen->staff) }}" class="btn btn-outline-secondary"><i class="bi bi-person-badge me-1"></i>Profil Pegawai</a>@endif
    <a href="{{ route('dosen.edit', $dosen) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Ubah Data</a>
@endsection

@section('content')
@include('dosen._kepala', ['kd' => $dosen])
<div class="row g-3">
    <div class="col-xl-4 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header">Data Dosen</div>
            <table class="table table-sm small mb-0">
                <tr><th class="ps-3" style="width:42%">Username</th><td>{{ $dosen->username ?? '-' }}</td></tr>
                <tr><th class="ps-3">Pendidikan Terakhir</th><td>{{ $dosen->pendidikan_terakhir ?? '-' }}</td></tr>
                <tr><th class="ps-3">Jabatan Fungsional</th><td>{{ $dosen->jabatan_fungsional ?? '-' }}{{ $dosen->tmt_jabfung ? ' (TMT '.$dosen->tmt_jabfung->format('d-m-Y').')' : '' }}</td></tr>
                <tr><th class="ps-3">Angka Kredit</th><td>{{ $dosen->angka_kredit ?? '-' }}</td></tr>
                <tr><th class="ps-3">Sertifikasi Dosen</th><td>{{ $dosen->serdos ? 'Sudah' : 'Belum' }}</td></tr>
                <tr><th class="ps-3">Mulai Kerja</th><td>{{ $dosen->mulai_kerja?->format('d-m-Y') ?? '-' }}</td></tr>
                <tr><th class="ps-3">Kontak</th><td>{{ $dosen->no_hp ?? '-' }}{{ $dosen->email ? ' · '.$dosen->email : '' }}</td></tr>
            </table>
        </div>
        @include('riwayat._daftar', ['staffId' => $dosen->staff_id, 'dosenId' => $dosen->id])
    </div>
    <div class="col-xl-8 d-flex flex-column gap-3">
        @include('dosen._capaian', ['cDosen' => $dosen])
        @include('dosen._kompetensi', ['kDosen' => $dosen])
    </div>
</div>
@endsection
