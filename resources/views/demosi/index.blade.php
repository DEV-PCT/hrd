@extends('layout')
@section('title', 'Demosi Pegawai')

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    SOP no. 10: <strong>Koordinator</strong> mengusulkan ke <strong>Rektor</strong> → Rektor membentuk <strong>tim investigasi</strong> (atasan langsung, Koordinator, HRD)
    → tim membuat <strong>BAP</strong> → Rektor memutuskan → HRD menyusun <strong>SK demosi</strong>. Usulan bersifat rahasia sampai SK terbit.
    <a href="{{ route('alur.show', 'demosi') }}">Lihat alur</a></div>

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Menunggu Rektor', ($jumlah['usulan'] ?? 0) + ($jumlah['menunggu_rektor'] ?? 0), 'person-check', route('demosi.index', ['status' => 'usulan']), 'bentuk tim / putuskan BAP', 'warning'],
    ['Investigasi', $jumlah['investigasi'] ?? 0, 'search', route('demosi.index', ['status' => 'investigasi']), 'tim menyusun BAP', 'primary'],
    ['Disetujui', $jumlah['disetujui'] ?? 0, 'check-circle', route('demosi.index', ['status' => 'disetujui']), 'SK disiapkan HRD', 'info'],
    ['SK terbit', $jumlah['sk_terbit'] ?? 0, 'file-earmark-check', route('demosi.index', ['status' => 'sk_terbit']), 'demosi selesai', 'purple'],
]])

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach (['usulan', 'investigasi', 'menunggu_rektor', 'disetujui', 'sk_terbit', 'dikembalikan', 'dibatalkan', 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : (new \App\Models\PerubahanJabatan(['jenis' => 'demosi', 'status' => $s]))->statusLabel()[0] }}</option>
            @endforeach
        </select>
        <input name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Cari nama pegawai">
        <span class="small text-muted">{{ $data->total() }} usulan</span>
        <a href="{{ route('demosi.create') }}" class="btn btn-sm btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Usulkan Demosi</a>
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Jabatan sekarang → setelah demosi</th><th>Pengusul</th><th>Status</th><th class="pe-3"></th></tr></thead>
        <tbody>
        @forelse ($data as $pj)
            <tr>
                <td class="ps-3"><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->divisi_lama }}</small></td>
                <td class="small">{{ $pj->jabatan_lama ?: '-' }} <i class="bi bi-arrow-right text-danger"></i> <strong>{{ $pj->jabatan_baru }}</strong></td>
                <td class="small">{{ $pj->nama_pengusul }}<br><span class="text-muted">{{ $pj->created_at->translatedFormat('d M Y') }}</span></td>
                <td><span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></td>
                <td class="pe-3 text-end"><a href="{{ route('demosi.show', $pj) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada usulan pada status ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
