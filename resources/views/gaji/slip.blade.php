@php($R = fn ($n) => \App\Models\GajiSlip::rp($n))
<!doctype html>
<html lang="id"><head><meta charset="utf-8">
<style>
    @page { margin: 36px 48px; }
    body { font-family: "DejaVu Serif", serif; font-size: 11px; color: #222; }
    h1 { font-family: "DejaVu Sans", sans-serif; font-size: 15px; font-weight: normal; color: #3d4b7a; text-align: center; margin: 0 0 8px; }
    h2 { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #3d4b7a; margin: 10px 0 0; padding: 3px 0; background: #f3f4f8; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 6px 6px; border-bottom: 1px solid #e3e5ea; text-align: left; vertical-align: top; }
    .data td { background: #f7f7f9; } .data td:first-child { font-weight: bold; width: 45%; }
    th { font-size: 12px; padding-top: 10px; }
    .no { width: 8%; } .jml { width: 26%; white-space: nowrap; }
    .total td { font-weight: normal; border-bottom: none; }
    .bersih { font-family: "DejaVu Sans", sans-serif; font-weight: bold; color: #3d4b7a; font-size: 13px; background: #f3f4f8; }
    .bersih td { border: none; padding: 8px 6px; }
    .kecil { color: #888; font-size: 9px; margin-top: 14px; }
</style></head>
<body>
<h1>Detail Perhitungan Gaji Staff</h1>
<table class="data">
    <tr><td>Periode</td><td>{{ $p->nama() }}</td></tr>
    <tr><td>Nama Staff</td><td>{{ $s->nama }}</td></tr>
    <tr><td>NIP</td><td>{{ $s->nip }}</td></tr>
    <tr><td>Divisi</td><td>{{ $s->divisi ?: '-' }}</td></tr>
    <tr><td>Level</td><td>{{ $s->level ?: '-' }}</td></tr>
    <tr><td>Jumlah Hari Kerja</td><td>{{ $p->hari_kerja }} Hari</td></tr>
    <tr><td>Keterangan</td><td>{{ $s->keterangan }}</td></tr>
</table>

@foreach (['Pendapatan' => [$s->pendapatan, $s->total_pendapatan, 'Jumlah Pendapatan'], 'Potongan' => [$s->potongan, $s->total_potongan, 'Jumlah Potongan']] as $judul => [$baris, $total, $label])
    <h2>{{ $judul }}</h2>
    <table>
        <tr><th class="no">No</th><th>Nama Komponen</th><th class="jml">Jumlah</th></tr>
        @foreach ($baris as $i => [$nama, $jml])
            <tr><td class="no">{{ $i + 1 }}</td><td>{{ $nama }}</td><td class="jml">{{ $R($jml) }}</td></tr>
        @endforeach
        <tr class="total"><td colspan="2">{{ $label }}</td><td class="jml">{{ $R($total) }}</td></tr>
    </table>
@endforeach

<table style="margin-top:8px" class="bersih"><tr><td>Total Gaji Bersih</td><td class="jml">{{ $R($s->bersih) }}</td></tr></table>
<div class="kecil">Dicetak dari Sistem Informasi HRD ITB PalComTech, {{ now()->translatedFormat('d F Y H:i') }}. Slip ini sah tanpa tanda tangan.</div>
</body></html>
