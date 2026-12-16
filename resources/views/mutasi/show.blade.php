@extends('layout')
@section('title', 'Mutasi · ' . $pj->staff?->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('mutasi.index') }}" class="text-decoration-none">Mutasi</a></li>
@endsection
@section('actions')
    @if ($pj->status === 'sk_terbit')<a href="{{ route('mutasi.sk', $pj) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak SK</a>@endif
    @if (in_array($pj->status, ['usulan', 'dikembalikan']) && ($hrd || $pengusul))<a href="{{ route('mutasi.edit', $pj) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Ubah formulir</a>@endif
@endsection

@section('content')
@php($tahap = ['dikembalikan' => 1, 'usulan' => 2, 'hrd' => 3, 'warek' => 4, 'menunggu_rektor' => 5, 'disetujui' => 6, 'sk_terbit' => 7][$pj->status] ?? 0)
@if ($tahap)
<div class="card mb-3"><div class="card-body py-3">
    <div class="d-flex align-items-start langkah-gaji">
        @foreach ([['send', 'Formulir', 'persetujuan 2 unit'], ['search', 'Warek II', 'periksa formulir'], ['pencil-square', 'HRD', 'susun usulan mutasi'], ['search', 'Warek II', 'periksa usulan'], ['person-check', 'Rektor', 'memutuskan'], ['file-earmark-check', 'SK mutasi', $pj->nomor_sk ?? 'diterbitkan HRD']] as $i => [$ikon, $judul, $ket])
            @php($n = $i + 1)
            @php($st = $n < $tahap ? 'selesai' : ($n === $tahap ? 'aktif' : 'nanti'))
            <div class="text-center flex-fill position-relative px-1">
                @if ($i)<div class="garis {{ $n <= $tahap ? 'isi' : '' }}"></div>@endif
                <div class="bulat {{ $st }} mx-auto">@if ($st === 'selesai')<i class="bi bi-check-lg"></i>@else<i class="bi bi-{{ $ikon }}"></i>@endif</div>
                <div class="small fw-semibold mt-2">{{ $judul }}</div>
                <div class="text-muted d-none d-md-block" style="font-size:.75rem">{{ $ket }}</div>
            </div>
        @endforeach
    </div>
</div></div>
@include('gaji._langkah-gaya')
@endif
@if ($pj->status === 'dikembalikan')
    <div class="alert alert-warning"><i class="bi bi-arrow-return-left me-1"></i><strong>Dikembalikan Warek II:</strong> {{ $pj->catatan }}. Perbaiki lalu kirim ulang lewat <em>Ubah formulir</em>.</div>
@elseif ($pj->status === 'hrd' && $pj->catatan)
    <div class="alert alert-warning small"><i class="bi bi-chat-left-text me-1"></i>Catatan Warek II: {{ $pj->catatan }}</div>
@elseif (in_array($pj->status, ['ditolak', 'dibatalkan']))
    <div class="alert alert-{{ $pj->status === 'dibatalkan' ? 'secondary' : 'danger' }}"><i class="bi bi-x-circle me-1"></i><strong>{{ $pj->statusLabel()[0] }}</strong>{{ $pj->catatan ? ': ' . $pj->catatan : '' }}
        @if ($pj->status === 'ditolak')<br><small>Sesuai SOP, pengajuan mutasi diulang dari awal oleh Koordinator Divisi.</small>@endif</div>
@endif

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-arrow-left-right me-1"></i> Mutasi pegawai</span>
                <span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></div>
            <table class="table mb-0">
                <tr><th class="ps-3" style="width:32%">Pegawai</th><td><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }}</small></td></tr>
                <tr><th class="ps-3">Dari</th><td>{{ $pj->divisi_lama ?: '-' }} <span class="text-muted">· {{ $pj->jabatan_lama }}</span></td></tr>
                <tr><th class="ps-3">Ke</th><td><strong>{{ $pj->divisi_baru }}</strong> <span class="text-muted">· {{ $pj->jabatan_baru }}</span></td></tr>
                <tr><th class="ps-3">Persetujuan unit tujuan</th><td>{{ $pj->tes['koordinator_tujuan'] ?? '-' }} <span class="badge text-bg-success">disetujui</span></td></tr>
                <tr><th class="ps-3">Penilaian kinerja</th><td>{{ $pj->nilai_kinerja ?: '-' }}</td></tr>
                <tr><th class="ps-3">Alasan & rekomendasi</th><td style="white-space:pre-line">{{ $pj->alasan }}</td></tr>
                <tr><th class="ps-3">Job description</th><td><a href="{{ $pj->lampiran }}" target="_blank" rel="noopener">Buka tautan <i class="bi bi-box-arrow-up-right"></i></a></td></tr>
                <tr><th class="ps-3">Diajukan</th><td>{{ $pj->nama_pengusul }} · {{ $pj->created_at->translatedFormat('d M Y') }}</td></tr>
                @if ($pj->rangkuman)<tr><th class="ps-3">Usulan HRD</th><td style="white-space:pre-line">{{ $pj->rangkuman }}@if (!empty($pj->tes['rencana_tmt']))<br><small class="text-muted">Rencana TMT {{ \Carbon\Carbon::parse($pj->tes['rencana_tmt'])->translatedFormat('d M Y') }}</small>@endif</td></tr>@endif
                @if ($pj->nomor_sk)<tr><th class="ps-3">SK</th><td>{{ $pj->nomor_sk }}<br><small class="text-muted">tanggal {{ $pj->tgl_sk->translatedFormat('d M Y') }} · TMT {{ $pj->tmt->translatedFormat('d M Y') }}</small></td></tr>@endif
            </table>
        </div>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($warek && in_array($pj->status, ['usulan', 'warek']))
            <form method="post" action="{{ route('mutasi.periksa', $pj) }}" class="card border-warning">@csrf
                <div class="card-header"><i class="bi bi-search me-1"></i> Pemeriksaan Wakil Rektor II · {{ $pj->status === 'usulan' ? 'formulir persetujuan' : 'formulir usulan HRD' }}</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (wajib bila dikembalikan)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="lanjut" class="btn btn-primary flex-fill"><i class="bi bi-check2 me-1"></i>{{ $pj->status === 'usulan' ? 'Setuju, lanjut ke HRD' : 'Memenuhi syarat, teruskan ke Rektor' }}</button>
                        <button name="keputusan" value="kembalikan" class="btn btn-outline-warning">Kembalikan</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'hrd')
            <form method="post" action="{{ route('mutasi.susun', $pj) }}" class="card border-primary">@csrf
                <div class="card-header"><i class="bi bi-pencil-square me-1"></i> Formulir usulan mutasi (HRD)</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-0">Rencana TMT *</label><input type="date" name="rencana_tmt" value="{{ $pj->tes['rencana_tmt'] ?? now()->addMonthNoOverflow()->startOfMonth()->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Pertimbangan HRD *</label><textarea name="rangkuman" rows="3" class="form-control" required>{{ $pj->rangkuman }}</textarea></div>
                    <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim ke Warek II</button>
                </div>
            </form>
        @endif

        @if ($rektor && $pj->status === 'menunggu_rektor')
            <form method="post" action="{{ route('mutasi.putuskan', $pj) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-person-check me-1"></i> Keputusan Rektor</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-success flex-fill"><i class="bi bi-check2 me-1"></i>Setujui mutasi</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Tidak menyetujui mutasi ini?')">Tidak setuju</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'disetujui')
            <form method="post" action="{{ route('mutasi.terbitkan', $pj) }}" class="card border-success">@csrf
                <div class="card-header"><i class="bi bi-file-earmark-check me-1"></i> Pengesahan & SK mutasi</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div class="small text-muted">Disetujui {{ $pj->diputuskan_oleh }} · {{ $pj->diputuskan_pada?->translatedFormat('d M Y') }}</div>
                    <div><label class="form-label small mb-0">TMT *</label><input type="date" name="tmt" value="{{ $pj->tes['rencana_tmt'] ?? now()->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Nomor SK</label><input name="nomor_sk" class="form-control" placeholder="kosongkan untuk nomor otomatis"></div>
                    <button class="btn btn-success"><i class="bi bi-file-earmark-check me-1"></i>Terbitkan SK</button>
                    <div class="form-text">SK dikirim ke pegawai & Koordinator lewat Telegram. Perbarui unit di eUniversity setelah SK terbit.</div>
                </div>
            </form>
        @endif

        @if (in_array($pj->status, ['usulan', 'dikembalikan', 'hrd']) && ($hrd || $pengusul))
            <form method="post" action="{{ route('mutasi.batal', $pj) }}" onsubmit="return confirm('Batalkan mutasi ini?')">@csrf
                <button class="btn btn-sm btn-outline-secondary w-100">Batalkan</button></form>
        @endif
    </div>
</div>
@endsection
