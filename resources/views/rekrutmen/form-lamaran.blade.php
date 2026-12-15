@php($dosen = $p->lowongan->kategori === 'dosen')
@php($nilai = $p->nilai->keyBy('lowongan_tahap_id'))
@php($ada = $p->berkas->pluck('nama')->all())
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Form Proses Lamaran Kerja - {{ $p->nama }}</title>
<style>
    body { font-family: Arial, sans-serif; font-size: 12px; color: #000; margin: 0; }
    .hal { max-width: 800px; margin: 20px auto; padding: 0 20px; }
    .kop { display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 12px; }
    h2 { text-align: center; font-size: 15px; margin: 8px 0 14px; text-decoration: underline; }
    table { border-collapse: collapse; width: 100%; }
    .data td { padding: 2px 4px; vertical-align: top; }
    .data td:first-child { width: 190px; }
    .grid th, .grid td { border: 1px solid #000; padding: 5px; vertical-align: top; }
    .grid th { background: #eee; }
    .cek { font-family: DejaVu Sans, Arial, sans-serif; }
    .ttd { margin-top: 30px; display: flex; justify-content: space-between; text-align: center; }
    .ttd div { width: 40%; }
    .aksi { text-align: right; margin-bottom: 10px; }
    @media print { .aksi { display: none; } .hal { margin: 0 auto; } }
</style>
</head>
<body>
<div class="hal">
    <div class="aksi"><button onclick="window.print()">Cetak</button></div>
    <div class="kop"><strong>INSTITUT PalComTech Palembang</strong><span>HRD · {{ $p->kode }}</span></div>
    <h2>Form Proses Lamaran Kerja {{ $dosen ? 'Dosen' : 'Karyawan' }}</h2>

    <table class="data">
        <tr><td>Nama</td><td>: {{ $p->nama }}</td></tr>
        <tr><td>Jenis kelamin</td><td>: {{ $p->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
        <tr><td>Nomor Identitas (KTP)</td><td>: {{ $p->nik ?: '-' }}</td></tr>
        <tr><td>Tempat, Tanggal Lahir</td><td>: {{ $p->tempat_lahir ?: '-' }}{{ $p->tanggal_lahir ? ', ' . $p->tanggal_lahir->translatedFormat('d F Y') : '' }}</td></tr>
        <tr><td>Jenjang Pendidikan</td><td>: {{ $p->pendidikan }} {{ $p->jurusan }} — {{ $p->institusi }}</td></tr>
        <tr><td>Nomor Handphone</td><td>: {{ $p->hp }}</td></tr>
        <tr><td>Posisi Lamaran Kerja</td><td>: {{ $p->lowongan->judul }}</td></tr>
        <tr><td>Tanggal Masuk Lamaran Kerja</td><td>: {{ $p->created_at->translatedFormat('d F Y') }}</td></tr>
    </table>

    <p style="margin:12px 0 4px"><strong>Kelengkapan berkas :</strong></p>
    <table class="data">
        @foreach ($p->lowongan->berkas_wajib ?: \App\Models\Lowongan::BERKAS_BAWAAN as $b)
            <tr><td colspan="2"><span class="cek">{{ in_array($b, $ada) ? '☑' : '☐' }}</span> {{ $b }}</td></tr>
        @endforeach
    </table>

    <table class="grid" style="margin-top:14px">
        <thead><tr><th style="width:24%">Kegiatan</th><th style="width:13%">Tanggal</th><th style="width:20%">Penanggung Jawab</th><th>Rekomendasi</th><th style="width:10%">Paraf</th></tr></thead>
        <tbody>
        @foreach ($p->lowongan->tahap as $t)
            @php($n = $nilai[$t->id] ?? null)
            @php($l = $n?->lulus())
            <tr>
                <td>{{ $t->nama }}</td>
                <td>{{ ($n?->dinilai_pada ?? $n?->jadwal)?->translatedFormat('d M Y') }}</td>
                <td>{{ $n?->dinilai_oleh ?: $t->penilai }}</td>
                <td>
                    @if ($n?->sudahDinilai())
                        @if ($t->jenis_nilai === 'disc') Profil {{ $n->disc }}
                        @else <strong>{{ $l ? 'Lulus' : 'Tidak Lulus' }}</strong>@if ($n->nilai !== null) (nilai {{ $n->nilai + 0 }})@endif
                        @endif
                        @if ($n->catatan)<br><small>{{ $n->catatan }}</small>@endif
                    @else Lulus / Tidak Lulus / Lainnya ..........
                    @endif
                </td>
                <td></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p style="margin:4px 0"><small>*Lampirkan hasil tes</small></p>

    @php($akhir = $p->status === 'Diterima' ? true : ($p->status === 'Ditolak' || $p->status === 'Tidak Lolos' ? false : null))
    <p style="margin-top:12px"><strong>Hasil Akhir :</strong>
        <span class="cek">{{ $akhir === true ? '☑' : '☐' }}</span> Diterima &nbsp;&nbsp;
        <span class="cek">{{ $akhir === false ? '☑' : '☐' }}</span> Ditolak
        @if ($p->nilai_akhir !== null) &nbsp;·&nbsp; Nilai akhir {{ $p->nilai_akhir + 0 }}@endif
        &nbsp;·&nbsp; Status: {{ $p->status }}</p>
    <p><strong>Catatan :</strong> {{ $p->catatan ?: '' }}</p>
    <div style="border-bottom:1px dotted #000;height:18px"></div>
    <div style="border-bottom:1px dotted #000;height:18px"></div>

    <div class="ttd">
        <div>HRD<br><br><br><br>(..............................)</div>
        <div>Palembang, {{ now()->translatedFormat('d F Y') }}<br>Rektor<br><br><br><br>({{ $p->diputuskan_oleh ?: '..............................' }})</div>
    </div>
</div>
</body>
</html>
