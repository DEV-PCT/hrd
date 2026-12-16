@extends('layout')
@section('title', 'Mutasi Pegawai')

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    SOP no. 9: <strong>Koordinator</strong> mengisi formulir persetujuan (disetujui unit asal & tujuan) + job description → <strong>Warek II</strong> memeriksa
    → <strong>HRD</strong> menyusun usulan mutasi → Warek II → <strong>Rektor</strong> memutuskan → HRD menerbitkan <strong>SK mutasi</strong>.
    <a href="{{ route('alur.show', 'mutasi') }}">Lihat alur</a></div>

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Diperiksa Warek II', ($jumlah['usulan'] ?? 0) + ($jumlah['warek'] ?? 0), 'search', route('mutasi.index', ['status' => 'usulan']), 'formulir & usulan', 'warning'],
    ['Disusun HRD', $jumlah['hrd'] ?? 0, 'pencil-square', route('mutasi.index', ['status' => 'hrd']), 'formulir usulan mutasi', 'primary'],
    ['Menunggu Rektor', $jumlah['menunggu_rektor'] ?? 0, 'person-check', route('mutasi.index', ['status' => 'menunggu_rektor']), ($jumlah['disetujui'] ?? 0) . ' disetujui, SK disiapkan', 'info'],
    ['SK terbit', $jumlah['sk_terbit'] ?? 0, 'file-earmark-check', route('mutasi.index', ['status' => 'sk_terbit']), 'mutasi selesai', 'success'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach (['usulan', 'dikembalikan', 'hrd', 'warek', 'menunggu_rektor', 'disetujui', 'sk_terbit', 'ditolak', 'dibatalkan', 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : (new \App\Models\PerubahanJabatan(['jenis' => 'mutasi', 'status' => $s]))->statusLabel()[0] }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Cari nama pegawai">
        <span class="small text-muted">{{ $data->total() }} mutasi</span>
        <a href="{{ route('mutasi.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Ajukan Mutasi</a>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Unit asal → tujuan</th><th>Pengusul</th><th>Status</th><th class="pe-3"></th></tr></thead>
        <tbody>
        @forelse ($data as $pj)
            <tr>
                <td class="ps-3"><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }}</small></td>
                <td class="small">{{ $pj->divisi_lama ?: '-' }} <i class="bi bi-arrow-right text-primary"></i> <strong>{{ $pj->divisi_baru }}</strong>
                    <br><span class="text-muted">{{ $pj->jabatan_lama }} → {{ $pj->jabatan_baru }}</span></td>
                <td class="small">{{ $pj->nama_pengusul }}<br><span class="text-muted">{{ $pj->created_at->translatedFormat('d M Y') }}</span></td>
                <td><span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></td>
                <td class="pe-3 text-end"><a href="{{ route('mutasi.show', $pj) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada mutasi pada status ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
