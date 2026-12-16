@extends('layout')
@section('title', 'Demosi · ' . $pj->staff?->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demosi.index') }}" class="text-decoration-none">Demosi</a></li>
@endsection
@section('actions')
    @if ($pj->status === 'sk_terbit')<a href="{{ route('demosi.sk', $pj) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak SK</a>@endif
    @if (in_array($pj->status, ['usulan', 'dikembalikan']) && ($hrd || $pengusul))<a href="{{ route('demosi.edit', $pj) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Ubah usulan</a>@endif
@endsection

@section('content')
@php($tes = $pj->tes ?? [])
@php($tahap = ['usulan' => 2, 'investigasi' => 3, 'menunggu_rektor' => 4, 'disetujui' => 5, 'sk_terbit' => 6][$pj->status] ?? 0)
@if ($tahap)
<div class="card mb-3"><div class="card-body py-3">
    <div class="d-flex align-items-start langkah-gaji">
        @foreach ([['send', 'Usulan', $pj->nama_pengusul], ['people', 'Rektor', 'bentuk tim investigasi'], ['search', 'Investigasi', 'tim menyusun BAP'], ['person-check', 'Rektor', 'memutuskan'], ['file-earmark-check', 'SK demosi', $pj->nomor_sk ?? 'disusun HRD']] as $i => [$ikon, $judul, $ket])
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
@elseif (in_array($pj->status, ['dikembalikan', 'dibatalkan']))
    <div class="alert alert-{{ $pj->status === 'dibatalkan' ? 'secondary' : 'warning' }}"><i class="bi bi-arrow-return-left me-1"></i><strong>{{ $pj->statusLabel()[0] }}</strong>{{ $pj->catatan ? ': ' . $pj->catatan : '' }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-graph-down-arrow me-1"></i> Usulan demosi</span>
                <span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></div>
            <table class="table mb-0">
                <tr><th class="ps-3" style="width:32%">Pegawai</th><td><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }} · {{ $pj->divisi_lama }}</small></td></tr>
                <tr><th class="ps-3">Jabatan</th><td>{{ $pj->jabatan_lama ?: '-' }} <i class="bi bi-arrow-right text-danger"></i> <strong>{{ $pj->jabatan_baru }}</strong>{{ $pj->divisi_baru ? ' · ' . $pj->divisi_baru : '' }}</td></tr>
                <tr><th class="ps-3">Penilaian kinerja</th><td>{{ $pj->nilai_kinerja ?: '-' }}</td></tr>
                <tr><th class="ps-3">Laporan & alasan</th><td style="white-space:pre-line">{{ $pj->alasan }}</td></tr>
                @if ($pj->lampiran)<tr><th class="ps-3">Lampiran</th><td><a href="{{ $pj->lampiran }}" target="_blank" rel="noopener">Buka tautan <i class="bi bi-box-arrow-up-right"></i></a></td></tr>@endif
                <tr><th class="ps-3">Diusulkan</th><td>{{ $pj->nama_pengusul }} · {{ $pj->created_at->translatedFormat('d M Y') }}</td></tr>
                @if ($pj->nomor_sk)<tr><th class="ps-3">SK</th><td>{{ $pj->nomor_sk }}<br><small class="text-muted">tanggal {{ $pj->tgl_sk->translatedFormat('d M Y') }} · TMT {{ $pj->tmt->translatedFormat('d M Y') }}</small></td></tr>@endif
            </table>
        </div>
        @if (!empty($tes['tim']))
        <div class="card">
            <div class="card-header"><i class="bi bi-people me-1"></i> Tim investigasi <small class="text-muted">· dibentuk {{ \Carbon\Carbon::parse($tes['tim_dibentuk'])->translatedFormat('d M Y') }}</small></div>
            <div class="card-body small" style="white-space:pre-line">{{ $tes['tim'] }}</div>
            @if ($pj->rangkuman)
                <div class="card-body border-top small">
                    <div class="d-flex justify-content-between mb-1"><strong>Berita Acara Pemeriksaan · {{ \Carbon\Carbon::parse($tes['tgl_bap'])->translatedFormat('d M Y') }}</strong>
                        <span class="badge text-bg-{{ ($tes['rekomendasi'] ?? '') === 'demosi' ? 'danger' : 'success' }}">Rekomendasi: {{ ($tes['rekomendasi'] ?? '') === 'demosi' ? 'demosi' : 'tidak didemosi' }}</span></div>
                    <div style="white-space:pre-line">{{ $pj->rangkuman }}</div>
                    @if (!empty($tes['link_bap']))<a href="{{ $tes['link_bap'] }}" target="_blank" rel="noopener">Dokumen BAP <i class="bi bi-box-arrow-up-right"></i></a>@endif
                </div>
            @endif
        </div>
        @endif
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($spAktif->isNotEmpty() && ($hrd || $rektor))
            <div class="alert alert-danger small mb-0"><i class="bi bi-exclamation-octagon me-1"></i>Surat yang masih berlaku:
                <strong>{{ $spAktif->map(fn ($s) => \App\Models\SuratPeringatan::SINGKAT[$s->jenis])->join(', ') }}</strong></div>
        @endif

        @if ($rektor && $pj->status === 'usulan')
            <form method="post" action="{{ route('demosi.tim', $pj) }}" class="card border-warning">@csrf
                <div class="card-header"><i class="bi bi-people me-1"></i> Bentuk tim investigasi (Rektor)</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-0">Anggota tim</label><textarea name="tim" rows="3" class="form-control">{{ $anggotaTim }}</textarea>
                        <div class="form-text">Sesuai SOP: atasan langsung, Koordinator Divisi, dan HRD. Satu baris per anggota.</div></div>
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (wajib bila dikembalikan)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="tim" class="btn btn-primary flex-fill"><i class="bi bi-people me-1"></i>Bentuk tim</button>
                        <button name="keputusan" value="kembalikan" class="btn btn-outline-warning">Kembalikan</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'investigasi')
            <form method="post" action="{{ route('demosi.bap', $pj) }}" class="card border-primary">@csrf
                <div class="card-header"><i class="bi bi-file-earmark-text me-1"></i> Berita Acara Pemeriksaan (tim)</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-0">Tanggal pemeriksaan *</label><input type="date" name="tgl_bap" value="{{ now()->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Hasil investigasi *</label><textarea name="rangkuman" rows="5" class="form-control" required placeholder="Fakta yang ditemukan, keterangan pegawai & saksi, kesimpulan tim"></textarea></div>
                    <div><label class="form-label small mb-0">Tautan dokumen BAP</label><input type="url" name="link_bap" class="form-control" placeholder="https://drive.google.com/... (BAP bertanda tangan)"></div>
                    <div><label class="form-label small mb-0">Rekomendasi tim *</label>
                        <select name="rekomendasi" class="form-select"><option value="demosi">Demosi</option><option value="tidak">Tidak didemosi</option></select></div>
                    <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Simpan & teruskan ke Rektor</button>
                </div>
            </form>
        @endif

        @if ($rektor && $pj->status === 'menunggu_rektor')
            <form method="post" action="{{ route('demosi.putuskan', $pj) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-person-check me-1"></i> Keputusan Rektor</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-danger flex-fill" onclick="return confirm('Setujui demosi ini?')"><i class="bi bi-check2 me-1"></i>Setujui demosi</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-secondary">Tidak setuju</button>
                    </div>
                    <div class="form-text">Tidak setuju → formulir dikembalikan ke Koordinator Divisi.</div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'disetujui')
            <form method="post" action="{{ route('demosi.terbitkan', $pj) }}" class="card border-success">@csrf
                <div class="card-header"><i class="bi bi-file-earmark-check me-1"></i> Pengesahan & SK demosi</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div class="small text-muted">Disetujui {{ $pj->diputuskan_oleh }} · {{ $pj->diputuskan_pada?->translatedFormat('d M Y') }}</div>
                    <div><label class="form-label small mb-0">TMT *</label><input type="date" name="tmt" value="{{ now()->addMonthNoOverflow()->startOfMonth()->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Nomor SK</label><input name="nomor_sk" class="form-control" placeholder="kosongkan untuk nomor otomatis"></div>
                    <button class="btn btn-success"><i class="bi bi-file-earmark-check me-1"></i>Terbitkan SK</button>
                    <div class="form-text">Atasan langsung diberi tahu lewat Telegram untuk menyerahkan SK ke pegawai.</div>
                </div>
            </form>
        @endif

        @if (in_array($pj->status, ['usulan', 'dikembalikan']) && ($hrd || $pengusul))
            <form method="post" action="{{ route('demosi.batal', $pj) }}" onsubmit="return confirm('Batalkan usulan demosi ini?')">@csrf
                <button class="btn btn-sm btn-outline-secondary w-100">Batalkan usulan</button></form>
        @endif
    </div>
</div>
@endsection
