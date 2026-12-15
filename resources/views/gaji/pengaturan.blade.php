@extends('layout')
@section('title', 'Pengaturan Gaji')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('gaji.index') }}" class="text-decoration-none">Proses Gaji</a></li>
@endsection

@section('content')
<form method="post" action="{{ route('gaji.pengaturan.simpan') }}" class="card" style="max-width:820px">@csrf @method('PUT')
    <div class="card-header"><i class="bi bi-sliders me-1"></i> Aturan perhitungan gaji</div>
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
@endsection
