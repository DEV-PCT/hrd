@extends('penerimaan._cetak')
{{-- Surat Keterangan Kerja: pegawai aktif (dari pengajuan "Surat Keterangan") atau mantan pegawai (akhir alur Pemberhentian) --}}
@section('judul', 'Surat Keterangan Kerja ' . $s?->nama)
@section('isi')
<div class="tengah" style="margin-bottom:10px"><img src="{{ asset('img/kop-header.png') }}" style="max-width:100%" alt=""></div>
<h2 style="text-decoration:underline">SURAT KETERANGAN KERJA</h2>
<div class="tengah">Nomor : {{ $nomor }}</div>

<p style="margin-top:18px">Yang bertanda tangan di bawah ini:</p>
<table class="diktum" style="margin-left:24px">
    <tr><td style="width:150px">Nama</td><td>: {{ $penandatangan }}</td></tr>
    <tr><td>Jabatan</td><td>: {{ $jabatanTtd }}</td></tr>
    <tr><td>Instansi</td><td>: Institut Teknologi dan Bisnis PalComTech</td></tr>
</table>
<p>dengan ini menerangkan bahwa:</p>
<table class="diktum" style="margin-left:24px">
    <tr><td style="width:150px">Nama</td><td>: <strong>{{ $s?->nama }}</strong></td></tr>
    <tr><td>NIP</td><td>: {{ $s?->nip ?: '-' }}</td></tr>
    <tr><td>Jabatan</td><td>: {{ $jabatan ?: '-' }}</td></tr>
    <tr><td>Unit / Divisi</td><td>: {{ $divisi ?: '-' }}</td></tr>
    @if ($s?->status_kepegawaian)<tr><td>Status</td><td>: {{ $s->status_kepegawaian }}</td></tr>@endif
</table>

@if ($sampai)
    <p>adalah benar pernah bekerja di Institut Teknologi dan Bisnis PalComTech
        {{ $s?->mulai_kerja ? 'sejak ' . $s->mulai_kerja->translatedFormat('j F Y') . ' ' : '' }}sampai dengan {{ $sampai->translatedFormat('j F Y') }}
        dengan jabatan terakhir {{ $jabatan }}. Yang bersangkutan berhenti bekerja atas permintaan sendiri dan telah menyelesaikan serah terima pekerjaan.</p>
    <p>Selama bekerja, yang bersangkutan telah menunjukkan dedikasi dan loyalitas terhadap institusi. Kami mengucapkan terima kasih atas kontribusi yang telah diberikan dan semoga sukses di tempat yang baru.</p>
@else
    <p>adalah benar pegawai Institut Teknologi dan Bisnis PalComTech
        {{ $s?->mulai_kerja ? 'sejak ' . $s->mulai_kerja->translatedFormat('j F Y') . ' ' : '' }}dan sampai dengan surat ini diterbitkan masih aktif bekerja{{ $mengajar ? ' dan mengajar' : '' }}.</p>
    @if ($keperluan)<p>Surat keterangan ini diberikan untuk keperluan: {{ $keperluan }}{{ $tujuan ? ', ditujukan kepada ' . $tujuan : '' }}.</p>@endif
@endif
<p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>

<table class="ttd">
    <tr><td></td>
        <td>{{ $kota }}, {{ $tanggal->translatedFormat('j F Y') }}<br>{{ $jabatanTtd }},<br>
            <img src="data:image/png;base64,{{ $qr }}" style="width:80px;height:80px;margin:6px 0" alt="QR validasi"><br>
            <strong><u>{{ $penandatangan }}</u></strong></td></tr>
</table>
<p style="font-size:9pt;margin-top:24px;color:#555">Ditandatangani secara elektronik melalui Sistem HRD ITB PalComTech. Pindai QR untuk memeriksa keaslian surat.</p>
@endsection
