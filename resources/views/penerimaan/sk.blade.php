@extends('penerimaan._cetak')
@php($pl = $p->pelamar)
@php($tgl = $p->tgl_sk ?? now())
@php($P = \App\Models\PenerimaanPegawai::class)
@section('judul', 'SK Dosen Tetap ' . $pl->nama)
@section('isi')
<div style="font-size:9pt">Kode Dokumen : FM/04/INSTITUT/HRD/05-005</div>
<h2 style="margin-top:10px">KEPUTUSAN</h2>
<div class="tengah"><strong>Pengurus Yayasan Pendidikan PalComTech</strong><br>Nomor: {{ $p->nomor_sk ?: '......../YP.PCT/' . $tgl->format('m/Y') }}<br>Tentang<br><strong>Pengangkatan Dosen Saudara {{ $pl->nama }}</strong></div>
<table class="diktum" style="margin-top:14px">
    <tr><td style="width:110px">Menimbang</td><td>:</td><td>a.</td><td>Bahwa untuk kelancaran pelaksanaan proses belajar mengajar di Yayasan Pendidikan PalComTech Palembang dipandang perlu penetapan dan pengangkatan Dosen Tetap {{ $p->unit ?: '..................' }} INSTITUT PalComTech.</td></tr>
    <tr><td></td><td></td><td>b.</td><td>Bahwa untuk memenuhi butir (a) di atas perlu diterbitkan Surat Keputusan sebagai landasan hukumnya.</td></tr>
    <tr><td>Mengingat</td><td>:</td><td>1.</td><td>Undang-Undang RI No. 14 Tahun 2005 tentang Guru dan Dosen;</td></tr>
    <tr><td></td><td></td><td>2.</td><td>Undang-Undang RI Nomor 12 Tahun 2012 tentang Pendidikan Tinggi;</td></tr>
    <tr><td></td><td></td><td>3.</td><td>Peraturan Pemerintah Nomor 4 Tahun 2014 tentang Pendidikan Tinggi;</td></tr>
    <tr><td></td><td></td><td>4.</td><td>Anggaran Dasar Yayasan Pendidikan PalComTech.</td></tr>
</table>
<h3>MEMUTUSKAN</h3>
<table class="diktum">
    <tr><td style="width:110px">Menetapkan</td><td>:</td><td>Pengangkatan sebagai dosen tetap atas nama Saudara {{ $pl->nama }}.</td></tr>
    <tr><td>Pertama</td><td>:</td><td>Mengangkat Saudara {{ $pl->nama }} sebagai dosen tetap pada Program Studi {{ $p->unit ?: '..................' }} pada INSTITUT PalComTech Palembang dengan beban kerja setara 12 sks pengajaran, penelitian serta pengabdian masyarakat dan diberikan gaji pokok {{ $P::rupiah($p->gaji_pokok) }} per bulan dan tunjangan transpor {{ $P::rupiah($p->tunjangan_transpor) }} per bulan serta tunjangan tidak tetap sesuai tugas dan jabatan yang dilaksanakan yang diputuskan oleh Pengurus Yayasan dengan mempertimbangkan kemampuan Yayasan.</td></tr>
    <tr><td>Kedua</td><td>:</td><td>Memberikan tugas akademik kepada yang bersangkutan sesuai Tri Dharma perguruan tinggi yang meliputi tugas pengajaran, penelitian dan pengabdian kepada masyarakat.</td></tr>
    <tr><td>Ketiga</td><td>:</td><td>Menentukan masa kerja yang bersangkutan terhitung sejak tanggal {{ $p->tgl_mulai->translatedFormat('j F Y') }}.</td></tr>
    <tr><td>Keempat</td><td>:</td><td>Mewajibkan yang bersangkutan untuk mencapai standar prestasi kerja yang telah ditetapkan.</td></tr>
    <tr><td>Kelima</td><td>:</td><td>Mewajibkan yang bersangkutan untuk tunduk dan mentaati peraturan yang berlaku.</td></tr>
    <tr><td>Keenam</td><td>:</td><td>Melarang yang bersangkutan bekerja sebagai pegawai tetap pada institusi lain.</td></tr>
    <tr><td>Ketujuh</td><td>:</td><td>Kepada yang bersangkutan dapat diberikan tugas lain yang ditetapkan dengan Surat Tugas atau Surat Keputusan Tambahan.</td></tr>
    <tr><td>Kedelapan</td><td>:</td><td>Sejak diterbitkan Surat Keputusan ini, maka semua Surat Keputusan yang sebelumnya diterbitkan untuk yang bersangkutan dinyatakan tidak berlaku lagi. Jika di kemudian hari terdapat kesalahan dan/atau kekeliruan atau diperlukan perbaikan, maka keputusan ini dapat ditinjau kembali.</td></tr>
</table>
<table class="ttd"><tr><td></td><td style="text-align:left">Ditetapkan di : Palembang<br>Pada tanggal : {{ $tgl->translatedFormat('j F Y') }}<br><br>Yayasan Pendidikan PalComTech<br>Ketua,<br><br><br><br><strong><u>{{ $p->pihak_pertama ?: '..................' }}</u></strong></td></tr></table>
@endsection
