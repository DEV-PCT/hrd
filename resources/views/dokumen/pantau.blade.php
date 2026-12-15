@extends('layout')
@section('title', 'SK & Kontrak Akan Habis')

@section('content')
@php($habis = $dokumen->filter(fn ($d) => $d->statusBerlaku() === 'habis'))
@php($segera = $dokumen->filter(fn ($d) => $d->statusBerlaku() === 'segera'))
@include('_kartu-angka', ['kolom' => 'row-cols-1 row-cols-md-3', 'kartu' => [
    ['Sudah habis', $habis->count(), 'x-octagon', null, 'perlu diperbarui segera', 'danger'],
    ['Habis ≤ 2 bulan', $segera->count(), 'hourglass-split', null, 'siapkan perpanjangan', 'warning'],
    ['Jenis dipantau', \App\Models\JenisDokumen::where('aktif', true)->where('pantau_berlaku', true)->count(), 'folder2-open', null, 'atur di Jenis Dokumen', 'info'],
]])

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-hourglass-split me-1"></i> SK Jabatan / Kontrak yang Habis atau Habis ≤ 2 Bulan</span>
        <a href="{{ route('dokumen.jenis') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-gear me-1"></i>Jenis Dokumen</a>
    </div>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Pegawai</th><th>Dokumen</th><th>Nomor</th><th>Berlaku sampai</th><th>Sisa</th><th></th></tr></thead>
        @forelse ($dokumen as $d)
            @php($p = $d->pemilik())
            @php($st = $d->statusBerlaku())
            @php($sisa = (int) today()->diffInDays($d->berlaku_sampai, false))
            <tr>
                <td>@if ($p)<a href="{{ route('staff.show', $p) }}#dokumen" class="fw-medium">{{ $p->nama }}</a><br><small class="text-muted">{{ $d->nip }} · {{ $p->divisi }}</small>@else {{ $d->nip }} @endif</td>
                <td>{{ $d->jenis->nama }}</td>
                <td class="text-muted">{{ $d->nomor ?: '-' }}</td>
                <td class="text-nowrap">{{ $d->berlaku_sampai->translatedFormat('d M Y') }}</td>
                <td><span class="badge text-bg-{{ $st === 'habis' ? 'danger' : 'warning' }}">{{ $sisa < 0 ? 'lewat ' . abs($sisa) . ' hari' : ($sisa === 0 ? 'hari ini' : $sisa . ' hari lagi') }}</span></td>
                <td class="text-end"><a href="{{ route('dokumen.unduh', $d) }}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4"><i class="bi bi-check-circle text-success me-1"></i>Tidak ada SK / kontrak yang habis dalam 2 bulan ke depan.</td></tr>
        @endforelse
    </table>
    </div>
    <div class="card-footer small text-muted">Hanya dokumen terbaru tiap pegawai & jenis yang dihitung: unggah SK/kontrak baru dengan tanggal berlaku lebih panjang dan baris ini hilang sendiri.</div>
</div>
@endsection
