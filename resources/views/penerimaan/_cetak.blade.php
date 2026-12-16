<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>@yield('judul')</title>
<style>
    body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; line-height: 1.45; }
    .hal { max-width: 760px; margin: 24px auto; padding: 0 24px; }
    h2 { text-align: center; font-size: 14pt; margin: 0; }
    .tengah { text-align: center; }
    h3 { text-align: center; font-size: 12pt; margin: 14px 0 4px; }
    ol { margin: 0 0 6px; padding-left: 22px; } li { text-align: justify; }
    p { text-align: justify; margin: 6px 0; }
    table.ttd { width: 100%; margin-top: 28px; text-align: center; } table.ttd td { width: 50%; vertical-align: top; }
    table.diktum td { vertical-align: top; padding: 2px 4px; text-align: justify; }
    .aksi { text-align: right; margin-bottom: 10px; font-family: Arial, sans-serif; }
    @media print { .aksi { display: none; } .hal { margin: 0 auto; } }
    @isset($pdf) @page { size: A4; margin: 15mm 20mm; } .hal { max-width: none; margin: 0; padding: 0; } @endisset
</style>
</head>
<body><div class="hal">
    @empty($pdf)<div class="aksi"><button onclick="window.print()">Cetak</button></div>@endempty
    @yield('isi')
</div></body>
</html>
