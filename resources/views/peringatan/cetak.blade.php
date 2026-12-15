@extends('penerimaan._cetak')
@php($SP = \App\Models\SuratPeringatan::class)
@php($s = $sp->staff)
@section('judul', $SP::SINGKAT[$sp->jenis] . ' ' . $s?->nama)
@section('isi')
<div class="tengah" style="margin-bottom:10px"><img src="{{ asset('img/kop-header.png') }}" style="max-width:100%" alt=""></div>
<h2 style="text-decoration:underline">{{ mb_strtoupper($SP::JENIS[$sp->jenis]) }}</h2>
<div class="tengah">Nomor : {{ $sp->nomor }}</div>

<p style="margin-top:18px">Yang bertanda tangan di bawah ini, {{ $sp->jabatan_penandatangan }} Institut Teknologi dan Bisnis PalComTech, memberikan {{ mb_strtolower($SP::JENIS[$sp->jenis]) }} kepada:</p>
<table class="diktum" style="margin-left:24px">
    <tr><td style="width:150px">Nama</td><td>: <strong>{{ $s?->nama }}</strong></td></tr>
    <tr><td>NIP</td><td>: {{ $s?->nip }}</td></tr>
    <tr><td>Jabatan</td><td>: {{ $s?->level }}</td></tr>
    <tr><td>Unit / Divisi</td><td>: {{ $s?->divisi }}</td></tr>
</table>
<p>Surat ini diberikan karena yang bersangkutan telah melakukan pelanggaran berupa <strong>{{ $sp->pelanggaran }}</strong>.</p>
@if ($sp->kronologi)<p style="white-space:pre-line">{{ $sp->kronologi }}</p>@endif
<p>Surat ini berlaku sejak tanggal {{ $sp->tanggal->translatedFormat('j F Y') }} sampai dengan {{ $sp->berlaku_sampai?->translatedFormat('j F Y') }}.
    Apabila dalam masa berlaku tersebut yang bersangkutan kembali melakukan pelanggaran, akan diberikan sanksi pada jenjang berikutnya
    @if ($sp->jenis === 'sp3') hingga pemutusan hubungan kerja sesuai peraturan yang berlaku @endif.</p>
<p>Demikian surat ini dibuat agar menjadi perhatian dan yang bersangkutan dapat memperbaiki kinerja serta kedisiplinannya.</p>

<table class="ttd">
    <tr><td>Diterima oleh,<br>Yang bersangkutan<br><br><br><br><br><strong><u>{{ $s?->nama }}</u></strong>
            @if ($sp->dibaca_pada)<br><small>dibaca elektronik {{ $sp->dibaca_pada->translatedFormat('d/m/Y H:i') }}</small>@endif</td>
        <td>{{ $kota }}, {{ $sp->tanggal->translatedFormat('j F Y') }}<br>{{ $sp->jabatan_penandatangan }}<br>
            <img src="data:image/png;base64,{{ $qr }}" style="width:80px;height:80px;margin:6px 0" alt="QR validasi"><br>
            <strong><u>{{ $sp->penandatangan }}</u></strong></td></tr>
</table>
<p style="font-size:9pt;margin-top:24px;color:#555">Ditandatangani secara elektronik melalui Sistem HRD ITB PalComTech. Pindai QR untuk memeriksa keaslian surat.</p>
@endsection
