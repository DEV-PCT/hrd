@extends('layout')
@section('title', 'Permintaan Pegawai')

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    Sesuai SOP Seleksi Rekrutmen: <strong>Kaprodi / Koordinator Divisi</strong> mengisi formulir permintaan → <strong>Rektor</strong> menyetujui →
    <strong>HRD</strong> membuka lowongan dan menyeleksi calon.</div>

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Menunggu Rektor', $jumlah['Diajukan'] ?? 0, 'hourglass-split', route('permintaan.index', ['status' => 'Diajukan']), 'belum diputuskan', 'warning'],
    ['Disetujui', $jumlah['Disetujui'] ?? 0, 'check-circle', route('permintaan.index', ['status' => 'Disetujui']), 'menunggu dibuka HRD', 'success'],
    ['Diproses', $jumlah['Diproses'] ?? 0, 'briefcase', route('permintaan.index', ['status' => 'Diproses']), 'lowongan sudah dibuka', 'primary'],
    ['Ditolak', $jumlah['Ditolak'] ?? 0, 'x-circle', route('permintaan.index', ['status' => 'Ditolak']), 'tidak diproses', 'danger'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach ([...array_keys(\App\Models\PermintaanPegawai::WARNA), 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : $s }}</option>
            @endforeach
        </select>
        <span class="small text-muted">{{ $data->total() }} permintaan</span>
        @if ($bolehAjukan)<a href="{{ route('permintaan.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Ajukan Permintaan</a>@endif
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Kode</th><th>Jabatan dibutuhkan</th><th>Pemohon</th><th>Jenis</th><th class="text-center">Jumlah</th><th>Mulai</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($data as $r)
            <tr>
                <td class="small">{{ $r->kode }}<br><span class="text-muted">{{ $r->created_at->translatedFormat('d M Y') }}</span></td>
                <td><strong>{{ $r->jabatan }}</strong><br><small class="text-muted">{{ \App\Models\JalurSeleksi::KATEGORI[$r->kategori] ?? $r->kategori }} · {{ $r->divisi }} · {{ \App\Models\PermintaanPegawai::STATUS_KEPEGAWAIAN[$r->status_kepegawaian] ?? '' }}</small></td>
                <td class="small">{{ $r->pemohon }}<br><span class="text-muted">{{ $r->jabatan_pemohon }}</span></td>
                <td class="small">{{ \App\Models\PermintaanPegawai::JENIS[$r->jenis] ?? $r->jenis }}</td>
                <td class="text-center">{{ $r->jumlah }}</td>
                <td class="small">{{ $r->tgl_mulai?->translatedFormat('d M Y') ?? '-' }}</td>
                <td><span class="badge text-bg-{{ \App\Models\PermintaanPegawai::WARNA[$r->status] ?? 'secondary' }}">{{ $r->status }}</span></td>
                <td class="text-end"><a href="{{ route('permintaan.show', $r) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada permintaan{{ $status !== 'semua' ? " berstatus $status" : '' }}.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
