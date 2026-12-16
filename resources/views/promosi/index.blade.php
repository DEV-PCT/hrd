@extends('layout')
@section('title', 'Promosi Pegawai')

@section('content')
@php($PJ = \App\Models\PerubahanJabatan::class)
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    SOP no. 8: <strong>Koordinator Divisi</strong> mengusulkan → <strong>HRD</strong> memeriksa & menguji (tertulis, wawancara, presentasi, psikologi)
    → lulus diteruskan ke <strong>Rektor</strong> → HRD menerbitkan <strong>SK promosi</strong>. <a href="{{ route('alur.show', 'promosi') }}">Lihat alur</a></div>

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Diperiksa HRD', $jumlah['usulan'] ?? 0, 'hourglass-split', route('promosi.index', ['status' => 'usulan']), 'usulan baru', 'warning'],
    ['Tahap tes', $jumlah['tes'] ?? 0, 'clipboard-check', route('promosi.index', ['status' => 'tes']), 'tertulis · wawancara · presentasi · psikologi', 'primary'],
    ['Menunggu Rektor', ($jumlah['menunggu_rektor'] ?? 0) + ($jumlah['disetujui'] ?? 0), 'person-check', route('promosi.index', ['status' => 'menunggu_rektor']), ($jumlah['disetujui'] ?? 0) . ' disetujui, SK disiapkan', 'info'],
    ['SK terbit', $jumlah['sk_terbit'] ?? 0, 'award', route('promosi.index', ['status' => 'sk_terbit']), 'promosi selesai', 'success'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach ([...array_keys($PJ::STATUS), 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : $PJ::STATUS[$s][0] }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Cari nama pegawai">
        <span class="small text-muted">{{ $data->total() }} usulan</span>
        <a href="{{ route('promosi.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Usulkan Promosi</a>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Jabatan sekarang → usulan</th><th>Pengusul</th><th class="text-center">Nilai tes</th><th>Status</th><th class="pe-3"></th></tr></thead>
        <tbody>
        @forelse ($data as $pj)
            <tr>
                <td class="ps-3"><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }}</small></td>
                <td class="small">{{ $pj->jabatan_lama ?: '-' }} <i class="bi bi-arrow-right text-success"></i> <strong>{{ $pj->jabatan_baru }}</strong>
                    <br><span class="text-muted">{{ $pj->divisi_baru ?: $pj->divisi_lama }}</span></td>
                <td class="small">{{ $pj->nama_pengusul }}<br><span class="text-muted">{{ $pj->created_at->translatedFormat('d M Y') }}</span></td>
                <td class="text-center">{{ $pj->rataTes() ?? '-' }}</td>
                <td><span class="badge text-bg-{{ $PJ::STATUS[$pj->status][1] }}">{{ $PJ::STATUS[$pj->status][0] }}</span></td>
                <td class="pe-3 text-end"><a href="{{ route('promosi.show', $pj) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada usulan pada status ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
