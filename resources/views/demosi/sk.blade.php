@extends('penerimaan._cetak')
@php($s = $pj->staff)
@section('judul', 'SK Demosi ' . $s?->nama)
@section('isi')
<div class="tengah" style="margin-bottom:10px"><img src="{{ asset('img/kop-header.png') }}" style="max-width:100%" alt=""></div>
<h2>SURAT KEPUTUSAN REKTOR<br>INSTITUT TEKNOLOGI DAN BISNIS PALCOMTECH</h2>
<div class="tengah">Nomor : {{ $pj->nomor_sk }}</div>
<h3>TENTANG<br>DEMOSI PEGAWAI A.N. {{ mb_strtoupper($s?->nama) }}</h3>

<table class="diktum">
    <tr><td style="width:110px">Menimbang</td><td>:</td><td>bahwa berdasarkan laporan atasan langsung, hasil penilaian kinerja, dan Berita Acara Pemeriksaan tim investigasi tanggal {{ !empty($pj->tes['tgl_bap']) ? \Carbon\Carbon::parse($pj->tes['tgl_bap'])->translatedFormat('j F Y') : '-' }}, dipandang perlu melakukan penurunan jabatan terhadap Saudara/i {{ $s?->nama }}.</td></tr>
    <tr><td>Mengingat</td><td>:</td><td>Standar Operasional Prosedur Demosi Pegawai Institut Teknologi dan Bisnis PalComTech.</td></tr>
</table>
<h3>MEMUTUSKAN</h3>
<table class="diktum">
    <tr><td style="width:110px">Menetapkan</td><td>:</td><td></td></tr>
    <tr><td>PERTAMA</td><td>:</td><td>Menurunkan jabatan Saudara/i <strong>{{ $s?->nama }}</strong> (NIP {{ $pj->nip }}), semula {{ $pj->jabatan_lama ?: '-' }}{{ $pj->divisi_lama ? ' pada ' . $pj->divisi_lama : '' }},
        menjadi <strong>{{ $pj->jabatan_baru }}</strong>{{ ($pj->divisi_baru ?: $pj->divisi_lama) ? ' pada ' . ($pj->divisi_baru ?: $pj->divisi_lama) : '' }}.</td></tr>
    <tr><td>KEDUA</td><td>:</td><td>Yang bersangkutan melaksanakan tugas dan tanggung jawab jabatan tersebut sesuai ketentuan yang berlaku.</td></tr>
    <tr><td>KETIGA</td><td>:</td><td>Keputusan ini berlaku terhitung mulai tanggal {{ $pj->tmt->translatedFormat('j F Y') }}, dengan ketentuan apabila di kemudian hari terdapat kekeliruan akan diperbaiki sebagaimana mestinya.</td></tr>
</table>

<table class="ttd">
    <tr><td></td>
        <td>Ditetapkan di {{ $kota }}<br>pada tanggal {{ $pj->tgl_sk->translatedFormat('j F Y') }}<br>Rektor,<br>
            <img src="data:image/png;base64,{{ $qr }}" style="width:80px;height:80px;margin:6px 0" alt="QR validasi"><br>
            <strong><u>{{ $pj->penandatangan }}</u></strong></td></tr>
</table>
<p style="font-size:10pt;margin-top:18px">Tembusan: 1. Atasan langsung; 2. Koordinator {{ $pj->divisi_lama }}; 3. HRD; 4. Yang bersangkutan.</p>
<p style="font-size:9pt;color:#555">Ditandatangani secara elektronik melalui Sistem HRD ITB PalComTech. Pindai QR untuk memeriksa keaslian SK.</p>
@endsection
