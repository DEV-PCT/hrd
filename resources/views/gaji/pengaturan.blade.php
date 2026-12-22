@extends('layout')
@section('title', 'Pengaturan Gaji')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('gaji.index') }}" class="text-decoration-none">Proses Gaji</a></li>
@endsection

@section('content')
<div class="d-flex flex-column gap-3" style="max-width:980px">
<form method="post" action="{{ route('gaji.pengaturan.simpan') }}" class="card">@csrf @method('PUT')
    <div class="card-header"><i class="bi bi-sliders me-1"></i> Aturan perhitungan gaji · <span class="text-muted">umum, berlaku untuk semua pegawai</span></div>
    <div class="card-body row g-3">
        @foreach (\App\Support\Gaji::ATURAN as $k => [$label, $bawaan, $ket])
            <div class="col-md-6"><label class="form-label small mb-1">{{ $label }}</label>
                <input type="number" step="any" min="0" @if (preg_match('/^(tarif|telat|batas_upah)/', $k)) data-uang @endif name="{{ $k }}" value="{{ old($k, $nilai[$k] + 0) }}" class="form-control" required>
                <div class="form-text">{{ $ket ? $ket . ' · ' : '' }}bawaan {{ $bawaan }}</div></div>
        @endforeach
        <div class="col-12"><div class="alert alert-light border small mb-0">
            <strong>PPh 21</strong> memakai Tarif Efektif Rata-rata (PP 58/2023) dari penghasilan bruto sebulan: kategori A (TK/0, TK/1, K/0), B (TK/2, TK/3, K/1, K/2), C (K/3).
            Bruto = gaji pokok + jaminan sosial dibayar perusahaan + tunjangan + honor mengajar.</div></div>
    </div>
    <div class="card-footer"><button class="btn btn-primary">Simpan</button></div>
</form>

{{-- Aturan khusus per pegawai: kosong = ikut pengaturan umum --}}
@php($A = \App\Support\Gaji::ATURAN)
<div class="card" id="khusus">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-gear me-1"></i> Pengaturan khusus per pegawai <span class="badge text-bg-light">{{ $khusus->count() }}</span></span>
        <form method="get" action="{{ route('gaji.pengaturan') }}#khusus" class="d-flex gap-2">
            <select name="nip" class="form-select form-select-sm" style="min-width:280px" onchange="this.form.submit()">
                <option value="">+ Pilih pegawai…</option>
                @foreach ($pegawai as $p)<option value="{{ $p->nip }}" @selected($pilih === $p->nip)>{{ $p->nama }} · {{ $p->nip }}{{ $khusus->has($p->nip) ? ' ★' : '' }}</option>@endforeach
            </select>
        </form>
    </div>
    @if ($pilih)
        @php($isi = $khusus[$pilih] ?? collect())
        <form method="post" action="{{ route('gaji.pengaturan.khusus', $pilih) }}" class="border-bottom bg-body-tertiary">@csrf @method('PUT')
            <div class="card-body row g-3">
                <div class="col-12"><strong>{{ $pegawai[$pilih]->nama }}</strong> <span class="text-muted small">{{ $pilih }} · {{ $pegawai[$pilih]->divisi }} · {{ $pegawai[$pilih]->level }}</span>
                    <div class="form-text">Isi hanya aturan yang berbeda untuk pegawai ini. Kosongkan = ikut pengaturan umum.</div></div>
                @foreach ($A as $k => [$label])
                    <div class="col-md-6"><label class="form-label small mb-1">{{ $label }}</label>
                        <input type="number" step="any" min="0" @if (preg_match('/^(tarif|telat|batas_upah)/', $k)) data-uang @endif name="{{ $k }}" value="{{ old($k, isset($isi[$k]) ? $isi[$k] + 0 : '') }}" class="form-control form-control-sm {{ isset($isi[$k]) ? 'border-primary' : '' }}" placeholder="umum: {{ $nilai[$k] + 0 }}"></div>
                @endforeach
            </div>
            <div class="card-footer d-flex gap-2"><button class="btn btn-sm btn-primary">Simpan pengaturan khusus</button>
                <a href="{{ route('gaji.pengaturan') }}#khusus" class="btn btn-sm btn-outline-secondary">Batal</a></div>
        </form>
    @endif
    <div class="table-responsive">
    <table class="table table-sm small mb-0 align-middle">
        <thead class="table-light"><tr><th class="ps-3">Pegawai</th><th>Aturan khusus</th><th></th></tr></thead>
        @forelse ($khusus as $nip => $isi)
            <tr>
                <td class="ps-3">{{ $pegawai[$nip]->nama ?? $nip }}<div class="text-muted">{{ $nip }}</div></td>
                <td>@foreach ($isi as $k => $v)<span class="badge text-bg-light border me-1 mb-1 text-wrap text-start">{{ $A[$k][0] }}: <strong>{{ preg_match('/^(tarif|telat|batas_upah)/', $k) ? 'Rp ' . number_format($v, 0, ',', '.') : $v + 0 }}</strong></span>@endforeach</td>
                <td class="text-end pe-3 text-nowrap">
                    <a href="{{ route('gaji.pengaturan', ['nip' => $nip]) }}#khusus" class="btn btn-sm btn-link p-0" title="Ubah"><i class="bi bi-pencil"></i></a>
                    <form method="post" action="{{ route('gaji.pengaturan.khusus.hapus', $nip) }}" class="d-inline" onsubmit="return confirm('Hapus pengaturan khusus pegawai ini?')">@csrf @method('delete')<button class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-x-lg"></i></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="ps-3 text-muted">Belum ada. Semua pegawai memakai pengaturan umum.</td></tr>
        @endforelse
    </table>
    </div>
</div>
</div>
@endsection
