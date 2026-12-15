{{-- Rapor dosen di halaman profil: roadmap karier, sertifikasi & training, prestasi, publikasi, rekognisi, teguran (spreadsheet "Dashboard Dosen" per dosen) --}}
@if ($cDosen ?? null)
@php
    $C = \App\Models\CapaianDosen::class;
    $semua = $C::where('dosen_id', $cDosen->id)->get()->groupBy('jenis');
    $akun = auth()->user();
    // Teguran & catatan pengembangan hanya untuk HRD dan dosen yang bersangkutan
    $lihatTeguran = Gate::allows('admin') || $akun->dosen_id === $cDosen->id || ($cDosen->staff_id && \App\Models\Staff::akunSatuOrang($akun->staff_id)->contains($cDosen->staff_id));
    $roadmap = ($semua['roadmap'] ?? collect())->sortBy(fn ($x) => sprintf('%04d%02d', (int) $x->tahun, $x->bulan ?? 0));
    $tab = collect(['sertifikat', 'prestasi', 'publikasi', 'rekognisi', ...($lihatTeguran ? ['teguran', 'catatan'] : [])]);
    $bolehRapor = Gate::allows('admin') || \App\Support\Akses::bolehProdi($cDosen->program_studi) || $lihatTeguran;
@endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-trophy me-1"></i> Karier & Capaian Dosen</span>
        @if ($bolehRapor)<a href="{{ route('dashboard.dosen.rapor', $cDosen) }}" class="small">Rapor lengkap <i class="bi bi-arrow-right"></i></a>@endif
    </div>
    <div class="card-body pb-2">
        <div class="fw-semibold small text-primary mb-1">Roadmap karier</div>
        @forelse ($roadmap as $x)
            @php($lewat = (int) $x->tahun < now()->year || ((int) $x->tahun === now()->year && $x->bulan && $x->bulan < now()->month))
            <div class="d-flex gap-2 small py-1 border-bottom">
                <span class="text-muted text-nowrap" style="width:92px">{{ $x->bulan ? $C::BULAN[$x->bulan] : '' }} {{ $x->tahun }}</span>
                <span class="flex-grow-1">{{ $x->judul }}@if ($x->keterangan)<div class="text-muted">{{ \Illuminate\Support\Str::limit($x->keterangan, 140) }}</div>@endif</span>
                <span class="text-nowrap">@if ($x->status)<span class="badge text-bg-{{ $x->status === 'Tercapai' ? 'success' : 'danger' }}">{{ $x->status }}</span>@elseif ($lewat)<span class="badge text-bg-warning">Belum dikonfirmasi</span>@else<span class="badge text-bg-light border">Rencana</span>@endif</span>
            </div>
        @empty
            <div class="text-muted small">Belum ada roadmap.</div>
        @endforelse
    </div>
    <ul class="nav nav-tabs px-3 small" role="tablist">
        @foreach ($tab as $j)
            <li class="nav-item"><button class="nav-link py-1 {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#cap-{{ $j }}-{{ $cDosen->id }}" type="button">
                {{ $j === 'prestasi' ? 'Prestasi' : ($j === 'sertifikat' ? 'Sertifikat & Training' : $C::JENIS[$j]) }} <span class="badge text-bg-{{ $j === 'teguran' && ($semua[$j] ?? collect())->isNotEmpty() ? 'danger' : 'light' }}">{{ ($semua[$j] ?? collect())->count() }}</span></button></li>
        @endforeach
    </ul>
    <div class="tab-content">
        @foreach ($tab as $j)
            @php($daftar = ($semua[$j] ?? collect())->sortByDesc(fn ($x) => (string) $x->tahun))
            <div class="tab-pane {{ $loop->first ? 'show active' : '' }}" id="cap-{{ $j }}-{{ $cDosen->id }}">
                <div class="table-responsive" style="max-height:320px">
                <table class="table table-sm small mb-0 align-middle">
                    @forelse ($daftar as $x)
                        <tr>
                            <td class="text-muted text-nowrap" style="width:92px">{{ $x->tahun }}</td>
                            <td>{{ $x->judul }} @if ($x->kompetensi)<span class="badge text-bg-success">Kompetensi</span>@endif
                                @if ($x->sumber || ($x->keterangan && !in_array($j, ['teguran', 'catatan'])))<div class="text-muted">{{ collect([$x->sumber, !in_array($j, ['teguran', 'catatan']) ? $x->keterangan : null])->filter()->join(' · ') }}</div>@endif</td>
                            <td class="text-nowrap">@if ($x->status)<span class="badge text-bg-light border">{{ $x->status }}</span>@endif</td>
                            <td class="text-end">@if ($x->link)<a href="{{ $x->link }}" target="_blank" rel="noopener" title="Buka tautan"><i class="bi bi-box-arrow-up-right"></i></a>@endif</td>
                        </tr>
                    @empty
                        <tr><td class="text-muted ps-3">Belum ada data.</td></tr>
                    @endforelse
                </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
