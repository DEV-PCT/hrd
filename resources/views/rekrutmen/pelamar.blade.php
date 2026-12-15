@extends('layout')
@section('title', $p->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
    @can('admin')<li class="breadcrumb-item"><a href="{{ route('rekrutmen.lowongan.show', $p->lowongan) }}" class="text-decoration-none">{{ $p->lowongan->judul }}</a></li>@endcan
@endsection

@section('content')
@php($hrd = Gate::allows('admin'))
<div class="row g-3">
    <div class="col-lg-4 d-flex flex-column gap-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div><h5 class="mb-0">{{ $p->nama }}</h5><small class="text-muted">{{ $p->kode }} · melamar {{ $p->created_at->translatedFormat('d M Y') }}</small></div>
                    <span class="badge text-bg-{{ \App\Models\Pelamar::WARNA[$p->status] }}">{{ $p->status }}</span>
                </div>
                <div class="d-flex gap-2 align-items-center mt-2">
                    @if ($p->nilai_akhir !== null)<span class="fs-4 fw-bold">{{ $p->nilai_akhir + 0 }}</span><small class="text-muted">nilai akhir{{ $p->status === 'Diterima' || $p->status === 'Diusulkan' ? '' : ' sementara' }}</small>@endif
                    <span class="ms-auto">@include('rekrutmen._disc', ['disc' => $p->profilDisc()])</span>
                </div>
                <a href="{{ route('rekrutmen.pelamar.form', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary mt-2"><i class="bi bi-printer me-1"></i>Form Proses Lamaran Kerja</a>
                @if ($hrd && $p->status === 'Diterima' && \App\Support\Fitur::penerimaan())
                    <a href="{{ route('penerimaan.show', $p) }}" class="btn btn-sm btn-success mt-2"><i class="bi bi-person-plus me-1"></i>Proses pegawai baru (SPK & orientasi)</a>
                @endif
                @if ($p->catatan)<div class="small text-muted mt-2"><i class="bi bi-chat-left-text me-1"></i>{{ $p->catatan }}</div>@endif
                @if ($p->diputuskan_oleh)<div class="small text-muted mt-1">Diputuskan {{ $p->diputuskan_oleh }}, {{ $p->diputuskan_pada->translatedFormat('d M Y H:i') }}</div>@endif
            </div>
            <table class="table table-sm small mb-0">
                <tr><th style="width:38%">Lowongan</th><td>{{ $p->lowongan->judul }}</td></tr>
                <tr><th>Email</th><td>{{ $p->email }}</td></tr>
                <tr><th>HP / WA</th><td>{{ $p->hp }}</td></tr>
                <tr><th>NIK</th><td>{{ $p->nik ?: '-' }}</td></tr>
                <tr><th>JK / Lahir</th><td>{{ $p->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · {{ $p->tempat_lahir }}{{ $p->tanggal_lahir ? ', ' . $p->tanggal_lahir->translatedFormat('d M Y') . ' (' . $p->tanggal_lahir->age . ' th)' : '' }}</td></tr>
                <tr><th>Alamat</th><td>{{ $p->alamat ?: '-' }}</td></tr>
                <tr><th>Pendidikan</th><td>{{ $p->pendidikan }} {{ $p->jurusan }}<br><small class="text-muted">{{ $p->institusi }}@if ($p->ipk) · IPK {{ number_format($p->ipk, 2) }}@endif</small></td></tr>
            </table>
            @if ($p->pengalaman)<div class="card-body border-top small"><div class="fw-semibold mb-1">Pengalaman</div><div style="white-space:pre-line">{{ $p->pengalaman }}</div></div>@endif
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-paperclip me-1"></i> Berkas</div>
            <div class="list-group list-group-flush small">
                @foreach ($p->berkas as $b)
                    <a href="{{ route('rekrutmen.berkas', $b) }}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between"><span><i class="bi bi-file-earmark me-1"></i>{{ $b->nama }}</span><small class="text-muted text-truncate ms-2" style="max-width:50%">{{ $b->nama_berkas }}</small></a>
                @endforeach
            </div>
        </div>

        @if ($hrd)
        <div class="card">
            <div class="card-header"><i class="bi bi-flag me-1"></i> Tindakan</div>
            <div class="card-body">
                <form method="post" action="{{ route('rekrutmen.pelamar.status', $p) }}" class="d-flex flex-column gap-2">@csrf
                    <input name="catatan" class="form-control form-control-sm" placeholder="Catatan (opsional)">
                    @if (in_array($p->status, ['Baru', 'Proses']))
                        @if ($p->tahap)<button name="aksi" value="lanjut" class="btn btn-sm btn-primary"><i class="bi bi-arrow-right-circle me-1"></i>Lolos {{ $p->tahap->nama }} → tahap berikutnya</button>@endif
                        @if (!$p->tahap)<button name="aksi" value="usulkan" class="btn btn-sm btn-warning"><i class="bi bi-send me-1"></i>Usulkan diterima ke Rektor</button>@endif
                        <div class="d-flex gap-2">
                            <button name="aksi" value="cadangan" class="btn btn-sm btn-outline-secondary flex-fill">Cadangan</button>
                            <button name="aksi" value="tidak_lolos" class="btn btn-sm btn-outline-danger flex-fill" onclick="return confirm('Tandai tidak lolos dan kirim email pemberitahuan?')">Tidak lolos</button>
                        </div>
                        @if ($p->tahap)<button name="aksi" value="usulkan" class="btn btn-sm btn-link p-0 text-start small">Usulkan langsung ke Rektor (semua tahap wajib harus lulus)</button>@endif
                    @endif
                    @if (in_array($p->status, ['Cadangan', 'Tidak Lolos', 'Mundur', 'Diusulkan']))
                        <button name="aksi" value="aktifkan" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-counterclockwise me-1"></i>Kembalikan ke proses seleksi</button>
                    @endif
                    @if (!$p->selesai())<button name="aksi" value="mundur" class="btn btn-sm btn-link text-muted p-0 small text-start" onclick="return confirm('Tandai mengundurkan diri?')">Tandai mengundurkan diri</button>@endif
                </form>
            </div>
        </div>
        @endif

        @if ($rektor && $p->status === 'Diusulkan')
            @include('rekrutmen._putuskan')
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-check me-1"></i> Tahap Seleksi</div>
            <div class="list-group list-group-flush">
                @foreach ($p->lowongan->tahap as $t)
                    @php($n = $p->nilai->firstWhere('lowongan_tahap_id', $t->id))
                    @php($lulus = $n?->lulus())
                    @php($kini = $p->lowongan_tahap_id === $t->id)
                    <div class="list-group-item {{ $kini ? 'bg-primary-subtle' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <span class="fw-semibold">{{ $loop->iteration }}. {{ $t->nama }}</span>
                                @if ($kini)<span class="badge text-bg-primary">tahap sekarang</span>@endif
                                <div class="small text-muted">{{ \App\Models\TahapSeleksi::JENIS[$t->jenis_nilai] }}{{ $t->batas_lulus !== null ? ' · lulus ≥ ' . ($t->batas_lulus + 0) : '' }}{{ $t->bobot ? ' · bobot ' . $t->bobot . '%' : '' }}{{ $t->penilai ? ' · penilai ' . $t->penilai : '' }}{{ $t->wajib ? '' : ' · opsional' }}</div>
                                @if ($n?->jadwal)<div class="small text-primary"><i class="bi bi-calendar-event me-1"></i>{{ $n->jadwal->translatedFormat('l, d M Y H:i') }}@if ($n->tempat) · {{ $n->tempat }}@endif</div>@endif
                            </div>
                            <div class="text-end">
                                @if ($lulus === true)<span class="badge text-bg-success">Lulus</span>@elseif ($lulus === false)<span class="badge text-bg-danger">Tidak lulus</span>@else<span class="badge text-bg-light border">Belum dinilai</span>@endif
                                @if ($n?->sudahDinilai())
                                    <div class="fs-5 fw-bold">@if ($t->jenis_nilai === 'disc')@include('rekrutmen._disc', ['disc' => $n->disc])@elseif ($n->nilai !== null){{ $n->nilai + 0 }}@endif</div>
                                    <small class="text-muted">{{ $n->dinilai_oleh }}, {{ $n->dinilai_pada->translatedFormat('d M') }}</small>
                                @endif
                            </div>
                        </div>
                        @if ($n?->sudahDinilai() && ($n->rincian || $n->catatan))
                            <div class="small mt-1">
                                @if ($t->jenis_nilai === 'wawancara')@foreach ($n->rincian ?? [] as $k => $v)<span class="badge text-bg-light border me-1">{{ \App\Models\PelamarNilai::ASPEK[$k] ?? $k }}: {{ $v }}/5</span>@endforeach @endif
                                @if ($t->jenis_nilai === 'disc')@foreach ($n->rincian ?? [] as $k => $v)<span class="badge text-bg-light border me-1">{{ $k }} {{ $v }}</span>@endforeach @endif
                                @if ($n->catatan)<div class="text-muted"><i class="bi bi-chat-left-text me-1"></i>{{ $n->catatan }}</div>@endif
                            </div>
                        @endif

                        @if ($hrd && !$p->selesai())
                            <button type="button" class="btn btn-sm btn-link p-0 small" data-bs-toggle="collapse" data-bs-target="#nilai{{ $t->id }}">{{ $n?->sudahDinilai() ? 'Ubah nilai' : 'Isi nilai' }}</button>
                            <div class="collapse {{ $kini && !$n?->sudahDinilai() ? 'show' : '' }}" id="nilai{{ $t->id }}">
                                <form method="post" action="{{ route('rekrutmen.pelamar.nilai', [$p, $t]) }}" class="row g-2 align-items-end mt-1 p-2 bg-light rounded">@csrf
                                    @if ($t->jenis_nilai === 'angka')
                                        <div class="col-md-3"><label class="form-label small mb-0">Nilai (0–100)</label><input type="number" step="0.01" min="0" max="100" name="nilai" value="{{ $n?->nilai }}" class="form-control form-control-sm" required></div>
                                    @elseif ($t->jenis_nilai === 'lulus')
                                        <div class="col-md-4"><label class="form-label small mb-0">Hasil</label><select name="hasil" class="form-select form-select-sm" required><option value="lulus" @selected($n?->hasil === 'lulus')>Lulus / memenuhi</option><option value="tidak" @selected($n?->hasil === 'tidak')>Tidak memenuhi</option></select></div>
                                    @elseif ($t->jenis_nilai === 'disc')
                                        <div class="col-md-3"><label class="form-label small mb-0">Profil dominan</label><input name="disc" value="{{ $n?->disc }}" class="form-control form-control-sm text-uppercase" required maxlength="4" placeholder="mis. DI"></div>
                                        @foreach (['D', 'I', 'S', 'C'] as $h)
                                            <div class="col-md-1"><label class="form-label small mb-0">{{ $h }}</label><input type="number" min="0" max="100" name="skor[{{ $h }}]" value="{{ $n?->rincian[$h] ?? '' }}" class="form-control form-control-sm"></div>
                                        @endforeach
                                    @else
                                        @foreach (\App\Models\PelamarNilai::ASPEK as $k => $v)
                                            <div class="col"><label class="form-label small mb-0 text-nowrap">{{ $v }}</label>
                                                <select name="aspek[{{ $k }}]" class="form-select form-select-sm" required><option value="">-</option>@for ($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected(($n?->rincian[$k] ?? null) == $i)>{{ $i }}</option>@endfor</select></div>
                                        @endforeach
                                        <div class="col-12 form-text mt-0">Skala 1 (kurang) – 5 (sangat baik); nilai = rata-rata ÷ 5 × 100.</div>
                                    @endif
                                    <div class="col"><label class="form-label small mb-0">Catatan</label><input name="catatan" value="{{ $n?->catatan }}" class="form-control form-control-sm" maxlength="255"></div>
                                    <div class="col-auto"><button class="btn btn-sm btn-primary">Simpan</button></div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="list-group-item {{ $p->status === 'Diusulkan' ? 'bg-warning-subtle' : '' }}">
                    <span class="fw-semibold">{{ $p->lowongan->tahap->count() + 1 }}. Keputusan Rektor</span>
                    <span class="float-end badge text-bg-{{ ['Diterima' => 'success', 'Ditolak' => 'danger', 'Diusulkan' => 'warning'][$p->status] ?? 'light border' }}">{{ ['Diterima' => 'Diterima', 'Ditolak' => 'Ditolak', 'Diusulkan' => 'Menunggu Rektor'][$p->status] ?? '–' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
