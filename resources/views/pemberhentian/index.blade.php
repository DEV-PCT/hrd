@extends('layout')
@section('title', 'Pemberhentian Pegawai')

@section('content')
<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>
    SOP no. 12: pegawai mengajukan pengunduran diri <strong>paling lambat 1 bulan sebelumnya</strong> melalui atasan langsung → <strong>Rektor</strong> menyetujui & mendisposisikan ke Warek II
    → <strong>HRD</strong> membuat surat persetujuan / SK pemberhentian (ditandatangani Rektor Yayasan) → pegawai menyusun <strong>LPJ & serah terima</strong> → selesai.
    <a href="{{ route('alur.show', 'pemberhentian') }}">Lihat alur</a></div>

@if ($hrd || $rektor)
@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Menunggu Rektor', ($jumlah['atasan'] ?? 0) + ($jumlah['menunggu_rektor'] ?? 0), 'person-check', route('pemberhentian.index', ['status' => 'menunggu_rektor']), ($jumlah['atasan'] ?? 0) . ' masih di atasan', 'warning'],
    ['Diproses HRD', $jumlah['hrd'] ?? 0, 'pencil-square', route('pemberhentian.index', ['status' => 'hrd']), 'surat persetujuan / SK', 'primary'],
    ['Serah terima', $jumlah['serah_terima'] ?? 0, 'box-seam', route('pemberhentian.index', ['status' => 'serah_terima']), 'LPJ & serah terima', 'info'],
    ['Selesai', $jumlah['selesai'] ?? 0, 'check-circle', route('pemberhentian.index', ['status' => 'selesai']), 'sudah berhenti', 'purple'],
]])
@endif

<div class="card">
    <form class="card-header d-flex flex-wrap gap-2 align-items-center">
        <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.requestSubmit()">
            @foreach (['atasan', 'menunggu_rektor', 'hrd', 'serah_terima', 'selesai', 'ditolak', 'dibatalkan', 'semua'] as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ $s === 'semua' ? 'Semua status' : (new \App\Models\PerubahanJabatan(['jenis' => 'berhenti', 'status' => $s]))->statusLabel()[0] }}</option>
            @endforeach
        </select>
        @if ($hrd || $rektor)<input name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Cari nama pegawai">@endif
        <span class="small text-muted">{{ $data->total() }} pengajuan</span>
        @if ($hrd || !$punyaAktif)<a href="{{ route('pemberhentian.create') }}" class="btn btn-sm btn-outline-danger ms-auto"><i class="bi bi-box-arrow-right me-1"></i>{{ $hrd ? 'Catat pengunduran diri' : 'Ajukan pengunduran diri' }}</a>@endif
    </form>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Jabatan / unit</th><th>Terakhir bekerja</th><th>Diajukan</th><th>Status</th><th class="pe-3"></th></tr></thead>
        <tbody>
        @forelse ($data as $pj)
            <tr>
                <td class="ps-3"><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }}</small></td>
                <td class="small">{{ $pj->jabatan_lama }}<br><span class="text-muted">{{ $pj->divisi_lama }}</span></td>
                <td class="small">{{ $pj->tmt?->translatedFormat('d M Y') }}</td>
                <td class="small">{{ $pj->created_at->translatedFormat('d M Y') }}</td>
                <td><span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></td>
                <td class="pe-3 text-end"><a href="{{ route('pemberhentian.show', $pj) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada pengajuan pada status ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    @if ($data->hasPages())<div class="card-footer">{{ $data->links() }}</div>@endif
</div>
@endsection
