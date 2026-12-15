@extends('layout')
@php($SP = \App\Models\SuratPeringatan::class)
@section('title', $SP::JENIS[$sp->jenis] . ' · ' . $sp->staff?->nama)
@section('breadcrumb')
    @if ($hrd || $rektor)<li class="breadcrumb-item"><a href="{{ route('peringatan.index') }}" class="text-decoration-none">Surat Peringatan</a></li>@endif
@endsection
@section('actions')
    @if ($sp->status === 'terbit')<a href="{{ route('peringatan.cetak', $sp) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak surat</a>@endif
@endsection

@section('content')
@php($tahap = ['usulan' => 2, 'menunggu_rektor' => 3, 'terbit' => $sp->dibaca_pada ? 6 : 5, 'ditolak' => 0, 'dibatalkan' => 0][$sp->status])
@if ($tahap)
<div class="card mb-3"><div class="card-body py-3">
    <div class="d-flex align-items-start langkah-gaji">
        @foreach ([['send', 'Diusulkan', $sp->nama_pengusul], ['search', 'Diperiksa HRD', 'jenjang & masa berlaku'], ['person-check', 'Persetujuan Rektor', 'khusus SP2/SP3'], ['file-earmark-check', 'Terbit', $sp->nomor ?? 'nomor & QR'], ['eye', 'Dibaca pegawai', $sp->dibaca_pada?->translatedFormat('d M Y') ?? 'konfirmasi']] as $i => [$ikon, $judul, $ket])
            @php($n = $i + 1)
            @php($lewati = $n === 3 && !in_array($sp->jenis, $SP::BUTUH_REKTOR, true))
            @php($st = $n < $tahap ? 'selesai' : ($n === $tahap ? 'aktif' : 'nanti'))
            <div class="text-center flex-fill position-relative px-1 {{ $lewati ? 'opacity-50' : '' }}">
                @if ($i)<div class="garis {{ $n <= $tahap ? 'isi' : '' }}"></div>@endif
                <div class="bulat {{ $st }} mx-auto">@if ($st === 'selesai')<i class="bi bi-check-lg"></i>@else<i class="bi bi-{{ $ikon }}"></i>@endif</div>
                <div class="small fw-semibold mt-2">{{ $judul }}</div>
                <div class="text-muted d-none d-md-block" style="font-size:.75rem">{{ $lewati ? 'tidak perlu' : $ket }}</div>
            </div>
        @endforeach
    </div>
</div></div>
@include('gaji._langkah-gaya')
@else
<div class="alert alert-secondary"><i class="bi bi-x-circle me-1"></i>{{ $SP::STATUS[$sp->status][0] }}{{ $sp->diputuskan_oleh ? ' oleh ' . $sp->diputuskan_oleh : '' }}{{ $sp->catatan ? ': ' . $sp->catatan : '' }}</div>
@endif

@if ($milik && $sp->status === 'terbit' && !$sp->dibaca_pada)
    <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-exclamation-octagon me-1"></i> Anda menerima <strong>{{ $SP::JENIS[$sp->jenis] }}</strong>. Mohon dibaca, lalu konfirmasi.</span>
        <form method="post" action="{{ route('peringatan.baca', $sp) }}">@csrf<button class="btn btn-sm btn-danger"><i class="bi bi-check2 me-1"></i>Saya sudah membaca</button></form>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span><span class="badge text-bg-dark me-1">{{ $SP::SINGKAT[$sp->jenis] }}</span> {{ $SP::JENIS[$sp->jenis] }}</span>
                <span class="badge text-bg-{{ $sp->warna() }}">{{ $sp->label() }}</span></div>
            <table class="table mb-0">
                <tr><th class="ps-3" style="width:32%">Pegawai</th><td><strong>{{ $sp->staff?->nama }}</strong><br><small class="text-muted">{{ $sp->staff?->nip }} · {{ $sp->staff?->level }} · {{ $sp->staff?->divisi }}</small></td></tr>
                <tr><th class="ps-3">Pelanggaran</th><td>{{ $sp->pelanggaran }}</td></tr>
                @if ($hrd || $rektor || !$milik || $sp->status === 'terbit')
                <tr><th class="ps-3">Kronologi</th><td style="white-space:pre-line">{{ $sp->kronologi }}</td></tr>
                @if ($sp->bukti)<tr><th class="ps-3">Bukti</th><td><a href="{{ $sp->bukti }}" target="_blank" rel="noopener">Buka tautan <i class="bi bi-box-arrow-up-right"></i></a></td></tr>@endif
                @endif
                <tr><th class="ps-3">Diusulkan</th><td>{{ $sp->nama_pengusul }} · {{ $sp->created_at->translatedFormat('d M Y H:i') }}</td></tr>
                @if ($sp->nomor)
                <tr><th class="ps-3">Nomor</th><td>{{ $sp->nomor }}</td></tr>
                <tr><th class="ps-3">Terbit / berlaku</th><td>{{ $sp->tanggal->translatedFormat('d M Y') }} s.d. {{ $sp->berlaku_sampai?->translatedFormat('d M Y') }}</td></tr>
                <tr><th class="ps-3">Ditandatangani</th><td>{{ $sp->penandatangan }} <small class="text-muted">({{ $sp->jabatan_penandatangan }})</small></td></tr>
                <tr><th class="ps-3">Dibaca pegawai</th><td>{!! $sp->dibaca_pada ? e($sp->dibaca_pada->translatedFormat('d M Y H:i')) : '<span class="text-danger">Belum</span>' !!}</td></tr>
                @endif
                @if ($sp->catatan && $sp->status !== 'ditolak')<tr><th class="ps-3">Catatan</th><td style="white-space:pre-line">{{ $sp->catatan }}</td></tr>@endif
            </table>
        </div>
    </div>
    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($hrd && $sp->status === 'usulan')
            <form method="post" action="{{ route('peringatan.periksa', $sp) }}" class="card border-warning">@csrf
                <div class="card-header"><i class="bi bi-search me-1"></i> Pemeriksaan HRD</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div><label class="form-label small mb-1">Jenjang surat</label>
                        <select name="jenis" class="form-select">@foreach ($SP::JENIS as $k => $l)<option value="{{ $k }}" @selected($k === $saran)>{{ $l }}{{ $k === $saran ? ' (disarankan)' : '' }}</option>@endforeach</select>
                        <div class="form-text">Disarankan dari surat yang masih berlaku. SP2/SP3 diteruskan ke Rektor.</div></div>
                    <div><label class="form-label small mb-1">Masa berlaku (bulan)</label><input type="number" name="masa" value="{{ $masa }}" min="1" max="24" class="form-control"></div>
                    <div><label class="form-label small mb-1">Catatan</label><textarea name="catatan" rows="2" class="form-control"></textarea></div>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="lanjut" class="btn btn-primary flex-fill" onclick="return confirm('Proses surat ini? Teguran/SP1 langsung terbit.')"><i class="bi bi-check2 me-1"></i>Proses</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Tolak usulan ini?')">Tolak</button>
                    </div>
                </div>
            </form>
        @endif
        @if ($rektor && $sp->status === 'menunggu_rektor')
            <form method="post" action="{{ route('peringatan.putuskan', $sp) }}" class="card border-info">@csrf
                <div class="card-header"><i class="bi bi-person-check me-1"></i> Persetujuan Rektor</div>
                <div class="card-body d-flex flex-column gap-2">
                    <div class="small">HRD menetapkan <strong>{{ $SP::JENIS[$sp->jenis] }}</strong>, berlaku s.d. {{ $sp->berlaku_sampai?->translatedFormat('d M Y') }}.</div>
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Catatan (opsional)"></textarea>
                    <div class="d-flex gap-2">
                        <button name="keputusan" value="setuju" class="btn btn-success flex-fill"><i class="bi bi-check2 me-1"></i>Setujui & terbitkan</button>
                        <button name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Tolak surat ini?')">Tolak</button>
                    </div>
                </div>
            </form>
        @endif
        @if (in_array($sp->status, ['usulan', 'menunggu_rektor']) && ($hrd || auth()->user()->staff_id && \App\Models\Staff::akunSatuOrang(auth()->user()->staff_id)->contains($sp->diusulkan_oleh)))
            <form method="post" action="{{ route('peringatan.batal', $sp) }}" onsubmit="return confirm('Batalkan usulan ini?')">@csrf
                <button class="btn btn-sm btn-outline-secondary w-100">Batalkan usulan</button></form>
        @endif
        @if ($hrd || $rektor)
        <div class="card">
            <div class="card-header">Riwayat surat pegawai ini <span class="badge text-bg-light border">{{ $riwayat->count() }}</span></div>
            <ul class="list-group list-group-flush small">
                @forelse ($riwayat as $r)
                    <a href="{{ route('peringatan.show', $r) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                        <span><span class="badge text-bg-dark">{{ $SP::SINGKAT[$r->jenis] }}</span> {{ \Illuminate\Support\Str::limit($r->pelanggaran, 50) }}<br><span class="text-muted">{{ $r->tanggal?->translatedFormat('d M Y') }}</span></span>
                        <span class="badge text-bg-{{ $r->warna() }} align-self-start">{{ $r->label() }}</span></a>
                @empty
                    <li class="list-group-item text-muted">Belum pernah menerima teguran/SP.</li>
                @endforelse
            </ul>
        </div>
        @endif
    </div>
</div>
@endsection
