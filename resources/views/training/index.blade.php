@extends('layout')
@section('title', 'Riwayat Training Pegawai')

@section('content')
@include('_kartu-angka', ['kolom' => 'row-cols-1 row-cols-md-4', 'kartu' => [
    ['Menunggu verifikasi', $jumlah['Menunggu'] ?? 0, 'hourglass-split', route('training.index', ['status' => 'Menunggu']), 'diisi pegawai', 'warning'],
    ['Disetujui', $jumlah['Disetujui'] ?? 0, 'check-circle', route('training.index', ['status' => 'Disetujui']), 'tercatat resmi', 'success'],
    ['Ditolak', $jumlah['Ditolak'] ?? 0, 'x-circle', route('training.index', ['status' => 'Ditolak']), 'menunggu perbaikan pegawai', 'danger'],
    ['Jam training ' . now()->year, $jam, 'clock', null, 'total yang disetujui', 'info'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach (['Menunggu', 'Disetujui', 'Ditolak', 'semua' => 'Semua status'] as $k => $l)
                <option value="{{ is_int($k) ? $l : $k }}" @selected($status === (is_int($k) ? $l : $k))>{{ $l }}</option>
            @endforeach
        </select>
        <select name="jenis" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            <option value="">Semua jenis</option>@foreach (\App\Models\RiwayatTraining::JENIS as $j)<option @selected(request('jenis') === $j)>{{ $j }}</option>@endforeach
        </select>
        <input type="number" name="tahun" value="{{ request('tahun') }}" class="form-control form-control-sm" style="width:90px" placeholder="Tahun">
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="max-width:240px" placeholder="Cari pegawai / training / penyelenggara">
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['jenis', 'tahun', 'q']))<a href="{{ route('training.index', ['status' => $status]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>@endif
        <span class="ms-auto small text-muted">{{ $data->total() }} data</span>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Pegawai</th><th>Training</th><th>Tanggal</th><th class="text-end">Jam</th><th>Sertifikat</th><th>Status</th><th style="min-width:230px"></th></tr></thead>
        @forelse ($data as $t)
            @php($p = $nama[$t->nip] ?? null)
            <tr>
                <td>@if ($p)<a href="{{ route('staff.show', $p) }}#training" class="fw-medium">{{ $p->nama }}</a><br><small class="text-muted">{{ $t->nip }} · {{ $p->divisi }}</small>@else{{ $t->nip }}@endif</td>
                <td><span class="fw-medium">{{ $t->nama }}</span><br><small class="text-muted">{{ $t->jenis }}@if ($t->penyelenggara) · {{ $t->penyelenggara }}@endif @if ($t->tingkat) · {{ $t->tingkat }}@endif</small></td>
                <td class="text-nowrap small">{{ $t->tgl_mulai->translatedFormat('d M Y') }}@if ($t->tgl_selesai && !$t->tgl_selesai->eq($t->tgl_mulai))<br>s.d. {{ $t->tgl_selesai->translatedFormat('d M Y') }}@endif</td>
                <td class="text-end">{{ $t->jam ?: '-' }}</td>
                <td>@if ($t->berkas)<a href="{{ route('training.berkas', $t) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>@else<span class="text-muted small">tidak ada</span>@endif</td>
                <td><span class="badge text-bg-{{ \App\Models\RiwayatTraining::WARNA[$t->status] }}">{{ $t->status }}</span>
                    @if ($t->diverifikasi_oleh)<br><small class="text-muted">{{ $t->diverifikasi_oleh }}</small>@endif
                    @if ($t->catatan_hrd)<br><small class="text-danger">{{ $t->catatan_hrd }}</small>@endif</td>
                <td>
                    @if ($t->status !== 'Disetujui')
                        <form method="post" action="{{ route('training.verifikasi', $t) }}" class="d-flex gap-1">@csrf
                            <button name="aksi" value="setujui" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                            @if ($t->status === 'Menunggu')
                                <input name="catatan_hrd" class="form-control form-control-sm" placeholder="Alasan bila ditolak">
                                <button name="aksi" value="tolak" class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                            @endif
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr>
        @endforelse
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
