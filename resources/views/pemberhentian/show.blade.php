@extends('layout')
@php($PJ = \App\Models\PerubahanJabatan::class)
@section('title', 'Pemberhentian · ' . $pj->staff?->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('pemberhentian.index') }}" class="text-decoration-none">Pemberhentian</a></li>
@endsection
@section('actions')
    @if (in_array($pj->status, ['serah_terima', 'selesai']))<a href="{{ route('pemberhentian.sk', $pj) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1"></i>Surat persetujuan / SK</a>@endif
    @if ($pj->status === 'selesai')<a href="{{ route('pemberhentian.skk', $pj) }}" target="_blank" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i>Surat Keterangan Kerja</a>@endif
@endsection

@section('content')
@php($tes = $pj->tes ?? [])
@php($tahap = ['atasan' => 1, 'menunggu_rektor' => 2, 'hrd' => 3, 'serah_terima' => 4, 'selesai' => 6][$pj->status] ?? 0)
@if ($tahap)
<div class="card mb-3"><div class="card-body py-3">
    <div class="d-flex align-items-start langkah-gaji">
        @foreach ([['person', 'Atasan langsung', 'mengetahui'], ['person-check', 'Rektor', 'setuju & disposisi'], ['pencil-square', 'Warek II & HRD', 'surat persetujuan / SK'], ['box-seam', 'LPJ & serah terima', 'oleh pegawai'], ['check-circle', 'Selesai', $pj->tmt?->translatedFormat('d M Y')]] as $i => [$ikon, $judul, $ket])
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
@else
    <div class="alert alert-{{ $pj->status === 'ditolak' ? 'danger' : 'secondary' }}"><i class="bi bi-x-circle me-1"></i><strong>{{ $pj->statusLabel()[0] }}</strong>{{ $pj->catatan ? ': ' . $pj->catatan : '' }}</div>
@endif

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><i class="bi bi-box-arrow-right me-1"></i> Pengunduran diri</span>
                <span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->statusLabel()[0] }}</span></div>
            <table class="table mb-0">
                <tr><th class="ps-3" style="width:32%">Pegawai</th><td><strong>{{ $pj->staff?->nama }}</strong><br><small class="text-muted">{{ $pj->nip }} · {{ $pj->jabatan_lama }} · {{ $pj->divisi_lama }}</small></td></tr>
                <tr><th class="ps-3">Atasan langsung</th><td>{{ $pj->staff?->atasan?->nama ?? '-' }}</td></tr>
                <tr><th class="ps-3">Terakhir bekerja</th><td><strong>{{ $pj->tmt?->translatedFormat('d F Y') }}</strong></td></tr>
                <tr><th class="ps-3">Alasan</th><td style="white-space:pre-line">{{ $pj->alasan }}</td></tr>
                @if ($pj->lampiran)<tr><th class="ps-3">Surat pengunduran diri</th><td><a href="{{ $pj->lampiran }}" target="_blank" rel="noopener">Buka tautan <i class="bi bi-box-arrow-up-right"></i></a></td></tr>@endif
                <tr><th class="ps-3">Diajukan</th><td>{{ $pj->nama_pengusul }} · {{ $pj->created_at->translatedFormat('d M Y') }}</td></tr>
                @if ($pj->diputuskan_oleh)<tr><th class="ps-3">Keputusan Rektor</th><td>{{ $pj->diputuskan_oleh }} · {{ $pj->diputuskan_pada?->translatedFormat('d M Y') }}</td></tr>@endif
                @if ($pj->catatan && $tahap)<tr><th class="ps-3">Catatan</th><td style="white-space:pre-line">{{ $pj->catatan }}</td></tr>@endif
                @if ($pj->nomor_sk)<tr><th class="ps-3">Surat / SK</th><td>{{ $pj->nomor_sk }}<br><small class="text-muted">{{ $pj->tgl_sk->translatedFormat('d M Y') }} · ditandatangani {{ $pj->penandatangan }}</small></td></tr>@endif
            </table>
        </div>
        @if (!empty($tes['lpj']))
        <div class="card">
            <div class="card-header"><i class="bi bi-box-seam me-1"></i> LPJ & serah terima <small class="text-muted">· {{ \Carbon\Carbon::parse($tes['lpj_dikirim'])->translatedFormat('d M Y H:i') }}</small></div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item"><a href="{{ $tes['lpj'] }}" target="_blank" rel="noopener">Laporan pertanggungjawaban jabatan <i class="bi bi-box-arrow-up-right"></i></a></li>
                @foreach ($PJ::SERAH_TERIMA as $k => $l)
                    <li class="list-group-item">{!! in_array($k, $tes['serah'] ?? []) ? '<i class="bi bi-check-circle-fill text-success"></i>' : '<i class="bi bi-circle text-muted"></i>' !!} {{ $l }}</li>
                @endforeach
                <li class="list-group-item">Pengganti: <strong>{{ $tes['pengganti'] ?? '-' }}</strong>
                    @if (!empty($tes['ba'])) · <a href="{{ $tes['ba'] }}" target="_blank" rel="noopener">Berita acara serah terima jabatan</a>@endif</li>
                @if ($pj->rangkuman)<li class="list-group-item" style="white-space:pre-line">{{ $pj->rangkuman }}</li>@endif
            </ul>
        </div>
        @endif
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if (($atasan || $hrd) && $pj->status === 'atasan')
            <form method="post" action="{{ route('pemberhentian.teruskan', $pj) }}" class="card border-warning">@csrf
                <div class="card-header"><i class="bi bi-person me-1"></i> Atasan langsung</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan untuk Rektor (opsional)"></textarea>
                    <button class="btn btn-primary"><i class="bi bi-send me-1"></i>Mengetahui, teruskan ke Rektor</button>
                </div>
            </form>
        @endif

        @if ($rektor && $pj->status === 'menunggu_rektor')
            <form method="post" action="{{ route('pemberhentian.putuskan', $pj) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-person-check me-1"></i> Persetujuan Rektor</div>
                <div class="card-body d-flex flex-column gap-2">
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Disposisi / catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-success flex-fill"><i class="bi bi-check2 me-1"></i>Setujui & disposisi ke Warek II</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Tidak menyetujui?')">Tidak setuju</button>
                    </div>
                </div>
            </form>
        @endif

        @if ($hrd && $pj->status === 'hrd')
            <form method="post" action="{{ route('pemberhentian.terbitkan', $pj) }}" class="card border-primary">@csrf
                <div class="card-header"><i class="bi bi-file-earmark-text me-1"></i> Surat persetujuan / SK pemberhentian</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-0">Tanggal berhenti *</label><input type="date" name="tmt" value="{{ $pj->tmt?->toDateString() }}" class="form-control" required></div>
                    <div><label class="form-label small mb-0">Ditandatangani Rektor Yayasan *</label><input name="penandatangan" value="{{ $yayasan }}" class="form-control" required placeholder="nama Rektor Yayasan"></div>
                    <div><label class="form-label small mb-0">Nomor surat</label><input name="nomor_sk" class="form-control" placeholder="kosongkan untuk nomor otomatis"></div>
                    <button class="btn btn-primary"><i class="bi bi-file-earmark-check me-1"></i>Terbitkan & minta LPJ</button>
                </div>
            </form>
        @endif

        @if (($diri || $hrd) && $pj->status === 'serah_terima')
            <form method="post" action="{{ route('pemberhentian.serah', $pj) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-box-seam me-1"></i> LPJ & serah terima pekerjaan</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-0">Tautan laporan pertanggungjawaban jabatan *</label><input type="url" name="lpj" value="{{ $tes['lpj'] ?? '' }}" class="form-control" required></div>
                    <div class="small fw-semibold mt-1">Sudah diserahterimakan</div>
                    @foreach ($PJ::SERAH_TERIMA as $k => $l)
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="serah[{{ $k }}]" value="1" id="st{{ $k }}" @checked(in_array($k, $tes['serah'] ?? []))>
                            <label class="form-check-label small" for="st{{ $k }}">{{ $l }}</label></div>
                    @endforeach
                    <div><label class="form-label small mb-0">Pegawai pengganti</label><input name="pengganti" value="{{ $tes['pengganti'] ?? '' }}" class="form-control"></div>
                    <div><label class="form-label small mb-0">Tautan berita acara serah terima jabatan (diketahui Rektor)</label><input type="url" name="ba" value="{{ $tes['ba'] ?? '' }}" class="form-control"></div>
                    <div><label class="form-label small mb-0">Catatan</label><textarea name="rangkuman" rows="2" class="form-control">{{ $pj->rangkuman }}</textarea></div>
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan & kirim ke HRD</button>
                </div>
            </form>
            @if ($hrd && !empty($tes['lpj']))
                <form method="post" action="{{ route('pemberhentian.selesai', $pj) }}" onsubmit="return confirm('Tutup proses pemberhentian ini?')">@csrf
                    <button class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i>Serah terima lengkap · selesaikan</button></form>
            @endif
        @endif

        @if ($pj->status === 'selesai')
            <div class="alert alert-success small mb-0"><i class="bi bi-info-circle me-1"></i>Pihak pertama tetap bertanggung jawab atas peralihan jabatan sampai
                {{ $pj->tmt?->copy()->addMonths(3)->translatedFormat('d F Y') }} (3 bulan setelah serah terima).@if ($hrd) Nonaktifkan akun pegawai di eUniversity setelah tanggal berhenti.@endif</div>
        @endif

        @if (in_array($pj->status, ['atasan', 'menunggu_rektor']) && ($diri || $hrd))
            <form method="post" action="{{ route('pemberhentian.batal', $pj) }}" onsubmit="return confirm('Batalkan pengunduran diri?')">@csrf
                <button class="btn btn-sm btn-outline-secondary w-100">Batalkan pengunduran diri</button></form>
        @endif
    </div>
</div>
@endsection
