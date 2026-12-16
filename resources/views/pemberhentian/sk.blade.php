@extends('penerimaan._cetak')
@php($s = $pj->staff)
@section('judul', 'Persetujuan Pengunduran Diri ' . $s?->nama)
@section('isi')
<div class="tengah" style="margin-bottom:10px"><img src="{{ asset('img/kop-header.png') }}" style="max-width:100%" alt=""></div>
<h2>SURAT PERSETUJUAN PENGUNDURAN DIRI<br>DAN PEMBERHENTIAN KERJA</h2>
<div class="tengah">Nomor : {{ $pj->nomor_sk }}</div>

<p style="margin-top:18px">Menindaklanjuti surat permohonan pengunduran diri tanggal {{ $pj->created_at->translatedFormat('j F Y') }} yang telah disetujui Rektor Institut Teknologi dan Bisnis PalComTech, dengan ini Yayasan PalComTech menyetujui pengunduran diri:</p>
<table class="diktum" style="margin-left:24px">
    <tr><td style="width:150px">Nama</td><td>: <strong>{{ $s?->nama }}</strong></td></tr>
    <tr><td>NIP</td><td>: {{ $pj->nip }}</td></tr>
    <tr><td>Jabatan</td><td>: {{ $pj->jabatan_lama }}</td></tr>
    <tr><td>Unit / Divisi</td><td>: {{ $pj->divisi_lama }}</td></tr>
</table>
<p>dan memberhentikan yang bersangkutan dengan hormat terhitung mulai tanggal <strong>{{ $pj->tmt->copy()->addDay()->translatedFormat('j F Y') }}</strong>, dengan hari terakhir bekerja {{ $pj->tmt->translatedFormat('j F Y') }}.</p>
<p>Yang bersangkutan wajib menyelesaikan laporan pertanggungjawaban jabatan serta serah terima pekerjaan (arsip, inventaris, akun dan password, serta pekerjaan berjalan) kepada pegawai pengganti, dan tetap bertanggung jawab atas peralihan jabatan selama 3 (tiga) bulan setelah serah terima.</p>
<p>Kami mengucapkan terima kasih atas pengabdian dan kontribusi yang telah diberikan selama ini.</p>

<table class="ttd">
    <tr><td></td>
        <td>{{ $kota }}, {{ $pj->tgl_sk->translatedFormat('j F Y') }}<br>Rektor Yayasan PalComTech,<br>
            <img src="data:image/png;base64,{{ $qr }}" style="width:80px;height:80px;margin:6px 0" alt="QR validasi"><br>
            <strong><u>{{ $pj->penandatangan }}</u></strong></td></tr>
</table>
<p style="font-size:10pt;margin-top:18px">Tembusan: 1. Rektor; 2. Wakil Rektor II; 3. Atasan langsung; 4. Keuangan; 5. Arsip HRD.</p>
<p style="font-size:9pt;color:#555">Pindai QR untuk memeriksa keaslian surat melalui Sistem HRD ITB PalComTech.</p>
@endsection
