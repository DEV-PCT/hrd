@extends('layout')
@php($PJ = \App\Models\PerubahanJabatan::class)
@section('title', 'Promosi · ' . $pj->staff?->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('promosi.index') }}" class="text-decoration-none">Promosi</a></li>
@endsection
@section('actions')
    @if ($pj->status === 'sk_terbit')<a href="{{ route('promosi.sk', $pj) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak SK</a>@endif
    @if (in_array($pj->status, ['usulan', 'dikembalikan']) && ($hrd || $pengusul))<a href="{{ route('promosi.edit', $pj) }}" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Ubah usulan</a>@endif
@endsection

@section('content')
@php($tahap = ['usulan' => 2, 'dikembalikan' => 1, 'tes' => 3, 'menunggu_rektor' => 4, 'disetujui' => 5, 'sk_terbit' => 6][$pj->status] ?? 0)
@if ($tahap)
<div class="card mb-3"><div class="card-body py-3">
    <div class="d-flex align-items-start langkah-gaji">
        @foreach ([['send', 'Usulan', $pj->nama_pengusul], ['search', 'Pemeriksaan HRD', 'formulir & lampiran'], ['clipboard-check', 'Tes', 'tertulis · wawancara · presentasi · psikologi'], ['person-check', 'Rektor', 'periksa & tanda tangan'], ['award', 'SK promosi', $pj->nomor_sk ?? 'diterbitkan HRD']] as $i => [$ikon, $judul, $ket])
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
    <div class="alert alert-warning"><i class="bi bi-arrow-return-left me-1"></i><strong>Dikembalikan HRD:</strong> {{ $pj->catatan }}. Perbaiki lalu kirim ulang lewat tombol <em>Ubah usulan</em>.</div>
@elseif (in_array($pj->status, ['tidak_lulus', 'ditolak', 'dibatalkan']))
    <div class="alert alert-{{ $pj->status === 'dibatalkan' ? 'secondary' : 'danger' }}"><i class="bi bi-x-circle me-1"></i><strong>{{ $PJ::STATUS[$pj->status][0] }}</strong>{{ $pj->catatan ? ': ' . $pj->catatan : '' }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-graph-up-arrow me-1"></i> Usulan promosi</span>
                <span class="badge text-bg-{{ $PJ::STATUS[$pj->status][1] }}">{{ $PJ::STATUS[$pj->status][0] }}</span></div>
            <table class="table mb-0">
                <tr><th class="ps-3" style="width:32%">Pegawai</th><td><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }}</small></td></tr>
                <tr><th class="ps-3">Jabatan</th><td>{{ $pj->jabatan_lama ?: '-' }} <span class="text-muted">· {{ $pj->divisi_lama }}</span>
                    <br><i class="bi bi-arrow-down text-success"></i><br><strong>{{ $pj->jabatan_baru }}</strong> <span class="text-muted">· {{ $pj->divisi_baru ?: $pj->divisi_lama }}</span></td></tr>
                <tr><th class="ps-3">Penilaian kinerja</th><td>{{ $pj->nilai_kinerja ?: '-' }}</td></tr>
                <tr><th class="ps-3">Alasan & rekomendasi</th><td style="white-space:pre-line">{{ $pj->alasan }}</td></tr>
                @if ($pj->lampiran)<tr><th class="ps-3">Lampiran</th><td><a href="{{ $pj->lampiran }}" target="_blank" rel="noopener">Buka tautan <i class="bi bi-box-arrow-up-right"></i></a></td></tr>@endif
                <tr><th class="ps-3">Diusulkan</th><td>{{ $pj->nama_pengusul }} · {{ $pj->created_at->translatedFormat('d M Y') }}</td></tr>
                @if ($pj->nomor_sk)
                    <tr><th class="ps-3">SK</th><td>{{ $pj->nomor_sk }}<br><small class="text-muted">tanggal {{ $pj->tgl_sk->translatedFormat('d M Y') }} · TMT {{ $pj->tmt->translatedFormat('d M Y') }}</small></td></tr>
                @endif
            </table>
        </div>
        @if ($pj->tes || $pj->rangkuman)
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-clipboard-check me-1"></i> Hasil tes</span>
                @if ($pj->rataTes() !== null)<span>Rata-rata <strong>{{ $pj->rataTes() }}</strong> <small class="text-muted">(batas lulus {{ $batas }})</small></span>@endif</div>
            <table class="table table-sm mb-0">
                @foreach ($PJ::TES as $k => $l)<tr><td class="ps-3">{{ $l }}</td><td class="pe-3 text-end">{{ $pj->tes[$k] ?? '-' }}</td></tr>@endforeach
                @if ($pj->rangkuman)<tr><td colspan="2" class="ps-3 small" style="white-space:pre-line"><strong>Rangkuman:</strong> {{ $pj->rangkuman }}</td></tr>@endif
            </table>
        </div>
        @endif
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($spAktif->isNotEmpty() && ($hrd || $rektor))
            <div class="alert alert-danger small mb-0"><i class="bi bi-exclamation-octagon me-1"></i>Pegawai ini memiliki
                <strong>{{ $spAktif->map(fn ($s) => \App\Models\SuratPeringatan::SINGKAT[$s->jenis])->join(', ') }}</strong> yang masih berlaku.</div>
        @endif

        @if ($hrd && $pj->status === 'usulan')
            <form method="post" action="{{ route('promosi.periksa', $pj) }}" class="card border-warning">@csrf
                <div class="card-header"><i class="bi bi-search me-1"></i> Pemeriksaan formulir & lampiran</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (wajib bila dikembalikan)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="tes" class="btn btn-primary flex-fill"><i class="bi bi-check2 me-1"></i>Lengkap, lanjut tes</button>
                        <button name="keputusan" value="kembalikan" class="btn btn-outline-warning">Kembalikan</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'tes')
            <form method="post" action="{{ route('promosi.nilai', $pj) }}" class="card border-primary">@csrf
                <div class="card-header"><i class="bi bi-clipboard-check me-1"></i> Nilai tes & rangkuman</div>
                <div class="card-body row g-2">
                    @foreach ($PJ::TES as $k => $l)
                        <div class="col-6"><label class="form-label small mb-0">{{ $l }} (0–100)</label>
                            <input type="number" step="0.1" min="0" max="100" name="tes[{{ $k }}]" value="{{ $pj->tes[$k] ?? '' }}" class="form-control form-control-sm"></div>
                    @endforeach
                    <div class="col-12"><label class="form-label small mb-0">Rangkuman hasil tes *</label><textarea name="rangkuman" rows="3" class="form-control" required>{{ $pj->rangkuman }}</textarea></div>
                    <div class="col-12 form-text">Batas lulus rata-rata {{ $batas }}. Keputusan akhir tetap di tangan HRD.</div>
                    <div class="col-12 d-flex gap-2">
                        <button name="hasil" value="lulus" class="btn btn-success flex-fill"><i class="bi bi-check2 me-1"></i>Lulus, teruskan ke Rektor</button>
                        <button name="hasil" value="tidak_lulus" class="btn btn-outline-danger" onclick="return confirm('Catat tidak lulus?')">Tidak lulus</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($rektor && $pj->status === 'menunggu_rektor')
            <form method="post" action="{{ route('promosi.putuskan', $pj) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-person-check me-1"></i> Persetujuan Rektor</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-success flex-fill"><i class="bi bi-check2 me-1"></i>Setujui promosi</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Tolak promosi ini?')">Tolak</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'disetujui')
            <form method="post" action="{{ route('promosi.terbitkan', $pj) }}" class="card border-success">@csrf
                <div class="card-header"><i class="bi bi-award me-1"></i> Terbitkan SK promosi</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div class="small text-muted">Disetujui {{ $pj->diputuskan_oleh }} · {{ $pj->diputuskan_pada?->translatedFormat('d M Y') }}</div>
                    <div><label class="form-label small mb-0">TMT (berlaku mulai) *</label><input type="date" name="tmt" value="{{ now()->addMonthNoOverflow()->startOfMonth()->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Nomor SK</label><input name="nomor_sk" class="form-control" placeholder="kosongkan untuk nomor otomatis"></div>
                    <button class="btn btn-success"><i class="bi bi-file-earmark-check me-1"></i>Terbitkan SK</button>
                    <div class="form-text">Jabatan di data pegawai tetap mengikuti eUniversity; perbarui di sana setelah SK terbit.</div>
                </div>
            </form>
        @endif

        @if (in_array($pj->status, ['usulan', 'dikembalikan', 'tes']) && ($hrd || $pengusul))
            <form method="post" action="{{ route('promosi.batal', $pj) }}" onsubmit="return confirm('Batalkan usulan promosi ini?')">@csrf
                <button class="btn btn-sm btn-outline-secondary w-100">Batalkan usulan</button></form>
        @endif
    </div>
</div>
@endsection
