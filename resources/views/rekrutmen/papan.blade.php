@extends('layout')
@section('title', 'Seleksi · ' . $l->judul)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
@endsection

@section('content')
@php($aktifP = $pelamar->whereNotIn('status', \App\Models\Pelamar::SELESAI)->where('status', '!=', 'Diusulkan')->where('status', '!=', 'Cadangan'))
@php($kolom = $l->tahap->map(fn ($t) => [$t->nama, $aktifP->where('lowongan_tahap_id', $t->id), $t])->push(['Selesai tes', $aktifP->whereNull('lowongan_tahap_id'), null]))
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <div><span class="badge {{ $l->kategori === 'dosen' ? 'text-bg-primary' : 'text-bg-success' }}">{{ \App\Models\JalurSeleksi::KATEGORI[$l->kategori] }}</span>
        <span class="text-muted small">{{ $l->kode }} · {{ $l->unit }} · butuh {{ $l->jumlah }} · {{ $pelamar->count() }} pelamar · status {{ \App\Models\Lowongan::STATUS[$l->status] }}</span></div>
    <div class="d-flex gap-2">
        <form class="d-flex gap-1"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / no. lamaran"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button></form>
        <a href="{{ route('rekrutmen.lowongan.edit', $l) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-gear me-1"></i>Lowongan & Tahap</a>
    </div>
</div>

<form method="post" action="{{ route('rekrutmen.lowongan.jadwal', $l) }}" id="formJadwal">
@csrf
<div class="d-flex gap-3 overflow-auto pb-2 papan-seleksi">
    @foreach ($kolom as [$judul, $isi, $t])
        <div class="flex-shrink-0" style="width:260px">
            <div class="d-flex justify-content-between align-items-center px-1 mb-2">
                <span class="fw-semibold small">{{ $loop->iteration }}. {{ $judul }}</span><span class="badge rounded-pill text-bg-light border">{{ $isi->count() }}</span>
            </div>
            @if ($t)<div class="small text-muted px-1 mb-2" style="margin-top:-6px">{{ \App\Models\TahapSeleksi::JENIS[$t->jenis_nilai] }}{{ $t->batas_lulus !== null ? ' · lulus ≥ ' . ($t->batas_lulus + 0) : '' }}{{ $t->bobot ? ' · ' . $t->bobot . '%' : '' }}</div>@endif
            <div class="d-flex flex-column gap-2 rounded p-2" style="background:#eef1f5;min-height:120px">
                @forelse ($isi as $p)
                    @php($n = $t ? $p->nilai->firstWhere('lowongan_tahap_id', $t->id) : null)
                    @php($lulus = $n?->lulus())
                    <div class="card shadow-sm border-0">
                        <div class="card-body p-2 small">
                            <div class="d-flex gap-2">
                                <input type="checkbox" name="pelamar[]" value="{{ $p->id }}" class="form-check-input mt-1 pilih-pelamar">
                                <div class="flex-grow-1 min-w-0">
                                    <a href="{{ route('rekrutmen.pelamar', $p) }}" class="fw-semibold text-decoration-none d-block text-truncate">{{ $p->nama }}</a>
                                    <div class="text-muted text-truncate">{{ $p->pendidikan }} {{ $p->jurusan }}@if ($p->ipk) · {{ number_format($p->ipk, 2) }}@endif</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1 align-items-center">
                                        @if ($p->status === 'Baru')<span class="badge text-bg-info">Baru</span>@endif
                                        @include('rekrutmen._disc', ['disc' => $p->profilDisc()])
                                        @if ($p->nilai_akhir !== null)<span class="badge text-bg-light border" title="Nilai akhir sementara">Σ {{ $p->nilai_akhir + 0 }}</span>@endif
                                        @if ($n?->jadwal && !$n->sudahDinilai())<span class="badge text-bg-light border text-primary" title="Jadwal"><i class="bi bi-calendar-event"></i> {{ $n->jadwal->translatedFormat('d M H:i') }}</span>@endif
                                        @if ($lulus === true)<span class="badge text-bg-success">{{ $n->nilai !== null ? $n->nilai + 0 : ($n->disc ?: 'Lulus') }}</span>@elseif ($lulus === false)<span class="badge text-bg-danger">{{ $n->nilai !== null ? $n->nilai + 0 : 'Tidak lulus' }}</span>@endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-muted small text-center py-3">–</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>

{{-- Jadwalkan banyak pelamar sekaligus --}}
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-calendar-plus me-1"></i> Jadwalkan tahap untuk pelamar yang dicentang <small class="text-muted fw-normal">· undangan dikirim ke email masing-masing</small></div>
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small mb-1">Tahap</label><select name="lowongan_tahap_id" class="form-select form-select-sm" required>@foreach ($l->tahap as $t)<option value="{{ $t->id }}">{{ $t->nama }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small mb-1">Tanggal & jam</label><input type="datetime-local" name="jadwal" class="form-control form-control-sm" required></div>
        <div class="col-md-3"><label class="form-label small mb-1">Tempat / link</label><input name="tempat" class="form-control form-control-sm" required placeholder="Ruang 301 Kampus A / link Zoom"></div>
        <div class="col-md-3"><label class="form-label small mb-1">Pesan tambahan</label><input name="pesan" class="form-control form-control-sm" placeholder="mis. membawa laptop"></div>
        <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" onclick="return document.querySelectorAll('.pilih-pelamar:checked').length > 0 || (alert('Centang pelamar dulu.'), false)">Kirim</button></div>
    </div>
</div>
</form>

{{-- Hasil: diusulkan, cadangan, diterima, tidak lolos --}}
<div class="row g-3 mt-1">
    @foreach (['Diusulkan' => 'Diusulkan ke Rektor', 'Diterima' => 'Diterima', 'Cadangan' => 'Cadangan', 'gagal' => 'Tidak lolos / ditolak / mundur'] as $st => $judul)
        @php($isi = $st === 'gagal' ? $pelamar->whereIn('status', ['Tidak Lolos', 'Ditolak', 'Mundur']) : $pelamar->where('status', $st))
        <div class="col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-header small d-flex justify-content-between"><span>{{ $judul }}</span><span class="badge rounded-pill text-bg-{{ $st === 'gagal' ? 'danger' : \App\Models\Pelamar::WARNA[$st] }}">{{ $isi->count() }}</span></div>
                <div class="list-group list-group-flush small">
                    @forelse ($isi as $p)
                        <a href="{{ route('rekrutmen.pelamar', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <span class="text-truncate">{{ $p->nama }}@if ($st === 'gagal') <small class="text-muted">· {{ $p->status }}</small>@endif</span>
                            @if ($p->nilai_akhir !== null)<span class="text-muted">{{ $p->nilai_akhir + 0 }}</span>@endif
                        </a>
                    @empty
                        <div class="list-group-item text-muted">–</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
