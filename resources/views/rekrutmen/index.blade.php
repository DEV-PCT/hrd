@extends('layout')
@section('title', 'Rekrutmen')

@section('content')
@php($buka = $lowongan->where('status', 'buka'))
@include('_kartu-angka', ['kolom' => 'row-cols-1 row-cols-md-4', 'kartu' => [
    ['Lowongan dibuka', $buka->count(), 'briefcase', route('karier.index'), 'lihat halaman karier', 'info'],
    ['Pelamar baru', $lowongan->sum('baru_count'), 'person-plus', null, 'belum diproses', 'primary'],
    ['Sedang diseleksi', $lowongan->sum('proses_count'), 'hourglass-split', null, 'termasuk cadangan', 'warning'],
    ['Menunggu Rektor', $usulan, 'person-check', route('rekrutmen.keputusan'), 'usulan diterima', 'purple'],
]])

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span><i class="bi bi-briefcase me-1"></i> Lowongan</span>
        <div class="d-flex gap-2">
            <a href="{{ route('karier.index') }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1"></i>Halaman Karier</a>
            <a href="{{ route('rekrutmen.jalur') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-signpost-split me-1"></i>Jalur & Tahap</a>
            <a href="{{ route('rekrutmen.lowongan.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Lowongan Baru</a>
        </div>
    </div>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Lowongan</th><th>Kategori</th><th>Periode</th><th>Status</th><th class="text-center">Pelamar</th><th class="text-center">Diseleksi</th><th class="text-center">Diterima</th><th></th></tr></thead>
        @forelse ($lowongan as $l)
            <tr>
                <td><a href="{{ route('rekrutmen.lowongan.show', $l) }}" class="fw-medium">{{ $l->judul }}</a><br><small class="text-muted">{{ $l->kode }} · {{ $l->unit ?: '-' }} · {{ $l->jumlah }} orang</small></td>
                <td><span class="badge {{ $l->kategori === 'dosen' ? 'text-bg-primary' : 'text-bg-success' }}">{{ \App\Models\JalurSeleksi::KATEGORI[$l->kategori] }}</span></td>
                <td class="small text-nowrap">{{ $l->buka?->translatedFormat('d M') ?? '…' }} – {{ $l->tutup?->translatedFormat('d M Y') ?? '…' }}</td>
                <td><span class="badge text-bg-{{ ['buka' => 'success', 'draf' => 'secondary', 'tutup' => 'warning', 'selesai' => 'dark'][$l->status] }}">{{ \App\Models\Lowongan::STATUS[$l->status] }}</span></td>
                <td class="text-center">{{ $l->pelamar_count }}@if ($l->baru_count) <span class="badge rounded-pill text-bg-info">{{ $l->baru_count }} baru</span>@endif</td>
                <td class="text-center">{{ $l->proses_count }}</td>
                <td class="text-center">{{ $l->diterima_count }}/{{ $l->jumlah }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('rekrutmen.lowongan.show', $l) }}" class="btn btn-sm btn-primary">Seleksi</a>
                    <a href="{{ route('rekrutmen.lowongan.edit', $l) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">Belum ada lowongan. Klik <strong>Lowongan Baru</strong>.</td></tr>
        @endforelse
    </table>
    </div>
</div>
@endsection
