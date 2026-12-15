@extends('layout')
@section('title', 'Surat Peringatan')

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    Berjenjang <strong>Teguran → SP1 → SP2 → SP3</strong>. Atasan mengusulkan → <strong>HRD</strong> memeriksa & menetapkan jenjang
    (Teguran & SP1 langsung terbit) → <strong>SP2/SP3</strong> disetujui Rektor → pegawai menerima di akunnya.
    <a href="{{ route('alur.show', 'peringatan') }}">Lihat alur</a></div>

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Diperiksa HRD', $jumlah['usulan'] ?? 0, 'hourglass-split', route('peringatan.index', ['status' => 'usulan']), 'usulan baru', 'warning'],
    ['Menunggu Rektor', $jumlah['menunggu_rektor'] ?? 0, 'person-check', route('peringatan.index', ['status' => 'menunggu_rektor']), 'SP2 / SP3', 'info'],
    ['Terbit', $jumlah['terbit'] ?? 0, 'file-earmark-text', route('peringatan.index', ['status' => 'terbit']), 'termasuk yang kedaluwarsa', 'danger'],
    ['Ditolak', $jumlah['ditolak'] ?? 0, 'x-circle', route('peringatan.index', ['status' => 'ditolak']), 'tidak diterbitkan', 'secondary'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach ([...array_keys(\App\Models\SuratPeringatan::STATUS), 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : \App\Models\SuratPeringatan::STATUS[$s][0] }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Cari nama pegawai">
        <span class="small text-muted">{{ $data->total() }} surat</span>
        <a href="{{ route('peringatan.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Usulkan Teguran / SP</a>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Jenis</th><th>Pelanggaran</th><th>Nomor / tanggal</th><th>Berlaku s.d.</th><th>Status</th><th class="pe-3"></th></tr></thead>
        <tbody>
        @forelse ($data as $sp)
            <tr>
                <td class="ps-3"><strong>{{ $sp->staff?->nama }}</strong><br><small class="text-muted">{{ $sp->staff?->divisi }}</small></td>
                <td><span class="badge text-bg-dark">{{ \App\Models\SuratPeringatan::SINGKAT[$sp->jenis] }}</span></td>
                <td class="small">{{ \Illuminate\Support\Str::limit($sp->pelanggaran, 70) }}<br><span class="text-muted">diusulkan {{ $sp->nama_pengusul }} · {{ $sp->created_at->translatedFormat('d M Y') }}</span></td>
                <td class="small">{{ $sp->nomor ?? '-' }}<br><span class="text-muted">{{ $sp->tanggal?->translatedFormat('d M Y') }}</span></td>
                <td class="small">{{ $sp->berlaku_sampai?->translatedFormat('d M Y') ?? '-' }}</td>
                <td><span class="badge text-bg-{{ $sp->warna() }}">{{ $sp->label() }}</span></td>
                <td class="pe-3 text-end"><a href="{{ route('peringatan.show', $sp) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada surat pada status ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
