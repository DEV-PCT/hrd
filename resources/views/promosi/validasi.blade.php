<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
    <title>Validasi SK · ITB PalComTech</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:560px">
    <div class="text-center mb-3"><img src="{{ asset('logo-pct1.png') }}" height="48" alt="ITB PalComTech"><div class="text-muted small mt-2">Validasi Dokumen Elektronik · Sistem HRD</div></div>
    @if ($pj)
        <div class="card border-success">
            <div class="card-body text-center bg-success-subtle"><i class="bi bi-patch-check-fill text-success" style="font-size:3rem"></i>
                <h4 class="text-success mb-1">Dokumen SAH</h4><div class="small text-muted">SK ini benar diterbitkan melalui Sistem HRD ITB PalComTech.</div></div>
            <table class="table mb-0">
                <tr><th style="width:42%">Nomor</th><td>{{ $pj->nomor_sk }}</td></tr>
                <tr><th>Jenis</th><td>SK {{ \App\Models\PerubahanJabatan::JENIS[$pj->jenis] }}: {{ $pj->jabatan_baru }}{{ $pj->jenis === 'mutasi' ? ' · ' . $pj->divisi_baru : '' }}</td></tr>
                <tr><th>Diberikan kepada</th><td>{{ $pj->staff?->nama }}</td></tr>
                <tr><th>Tanggal</th><td>{{ $pj->tgl_sk->translatedFormat('d F Y') }}</td></tr>
                <tr><th>Ditandatangani</th><td>{{ $pj->penandatangan }}<br><small class="text-muted">Rektor</small></td></tr>
            </table>
        </div>
    @else
        <div class="card border-danger"><div class="card-body text-center"><i class="bi bi-x-octagon-fill text-danger" style="font-size:3rem"></i>
            <h4 class="text-danger">Tidak ditemukan</h4><div class="small text-muted">Kode validasi tidak terdaftar atau SK tidak berlaku.</div></div></div>
    @endif
</div>
</body>
</html>
