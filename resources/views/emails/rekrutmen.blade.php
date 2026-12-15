<!doctype html>
<html lang="id"><body style="margin:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#222">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="560" cellpadding="0" cellspacing="0" style="background:#fff;border-radius:8px;overflow:hidden;max-width:94%">
    <tr><td style="background:#0d6efd;color:#fff;padding:18px 24px;font-size:18px;font-weight:bold">Rekrutmen ITB PalComTech</td></tr>
    <tr><td style="padding:24px;font-size:14px;line-height:1.6">
        <p style="margin-top:0">Yth. <strong>{{ $pelamar->nama }}</strong>,</p>
        <p><strong>{{ $judul }}</strong> — lowongan <strong>{{ $pelamar->lowongan->judul }}</strong>.</p>
        @foreach ($baris as $b)<p>{!! nl2br(e($b)) !!}</p>@endforeach
        <p style="background:#f1f3f5;padding:10px 12px;border-radius:6px">Nomor lamaran: <strong>{{ $pelamar->kode }}</strong></p>
        @if ($tombol)<p><a href="{{ $tombol }}" style="display:inline-block;background:#0d6efd;color:#fff;text-decoration:none;padding:10px 18px;border-radius:6px">Cek status lamaran</a></p>@endif
        <p style="margin-bottom:0">Salam,<br>HRD ITB PalComTech</p>
    </td></tr>
    <tr><td style="padding:12px 24px;font-size:11px;color:#888;border-top:1px solid #eee">Email ini dikirim otomatis, mohon tidak dibalas.</td></tr>
</table></td></tr></table>
</body></html>
