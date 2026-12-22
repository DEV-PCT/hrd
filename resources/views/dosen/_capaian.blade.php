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
    $ubahRapor = Gate::allows('admin') || $lihatTeguran; // HRD atau dosen/staf pemilik
    $bolehRapor = Gate::allows('admin') || \App\Support\Akses::bolehProdi($cDosen->program_studi) || $lihatTeguran;
@endphp
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-trophy me-1"></i> Karier & Capaian Dosen</span>
        <span class="d-flex gap-2 align-items-center">
            @if ($ubahRapor)<button type="button" class="btn btn-sm btn-outline-primary py-0" data-isian-baru="roadmap" id="tambahIsian{{ $cDosen->id }}"><i class="bi bi-plus-lg"></i> Tambah</button>@endif
            @if ($bolehRapor)<a href="{{ route('dashboard.dosen.rapor', $cDosen) }}" class="small">Rapor lengkap <i class="bi bi-arrow-right"></i></a>@endif
        </span>
    </div>
    <ul class="nav nav-tabs px-3 pt-2 small flex-nowrap overflow-x-auto overflow-y-hidden text-nowrap" role="tablist">
        <li class="nav-item"><button class="nav-link py-1 px-2 active" data-bs-toggle="tab" data-bs-target="#cap-roadmap-{{ $cDosen->id }}" type="button">Roadmap <span class="badge text-bg-light">{{ $roadmap->count() }}</span></button></li>
        @foreach ($tab as $j)
            <li class="nav-item"><button class="nav-link py-1 px-2" data-bs-toggle="tab" data-bs-target="#cap-{{ $j }}-{{ $cDosen->id }}" type="button">
                {{ ['sertifikat' => 'Sertifikat', 'prestasi' => 'Prestasi', 'publikasi' => 'Publikasi', 'rekognisi' => 'Rekognisi', 'teguran' => 'Teguran', 'catatan' => 'Catatan'][$j] ?? $C::JENIS[$j] }} <span class="badge text-bg-{{ $j === 'teguran' && ($semua[$j] ?? collect())->isNotEmpty() ? 'danger' : 'light' }}">{{ ($semua[$j] ?? collect())->count() }}</span></button></li>
        @endforeach
    </ul>
    <div class="tab-content">
        <div class="tab-pane show active" id="cap-roadmap-{{ $cDosen->id }}">
    <table class="table table-sm small mb-0 align-middle" style="table-layout:fixed">
        <colgroup><col style="width:130px"><col><col style="width:{{ $ubahRapor ? 200 : 150 }}px"></colgroup>
        @forelse ($roadmap as $x)
            @php($lewat = (int) $x->tahun < now()->year || ((int) $x->tahun === now()->year && $x->bulan && $x->bulan < now()->month))
            <tr>
                <td class="ps-3 text-muted">{{ $x->bulan ? $C::BULAN[$x->bulan] : '' }} {{ $x->tahun }}</td>
                <td>{{ $x->judul }}@if ($x->keterangan)<div class="text-muted">{{ \Illuminate\Support\Str::limit($x->keterangan, 140) }}</div>@endif</td>
                <td class="pe-3 text-end">@if ($x->status)<span class="badge text-bg-{{ $x->status === 'Tercapai' ? 'success' : 'danger' }}">{{ $x->status }}</span>@elseif ($lewat)<span class="badge text-bg-warning">Belum dikonfirmasi</span>@else<span class="badge text-bg-light border">Rencana</span>@endif @if ($ubahRapor && (Gate::allows('admin') || array_key_exists($x->jenis, $C::jenisPemilik())))<button type="button" class="btn btn-sm btn-link p-0 ms-1" title="Ubah" data-isian="{{ json_encode($x->only('id', 'jenis', 'judul', 'tahun', 'bulan', 'sumber', 'status', 'keterangan', 'link')) }}"><i class="bi bi-pencil"></i></button><form method="post" action="{{ route('dashboard.dosen.capaian.hapus', $x) }}" class="d-inline" onsubmit="return confirm('Hapus?')">@csrf @method('delete')<button class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-x-lg"></i></button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="3" class="ps-3 text-muted">Belum ada roadmap.</td></tr>
        @endforelse
    </table>
        </div>
        @foreach ($tab as $j)
            @php($daftar = ($semua[$j] ?? collect())->sortByDesc(fn ($x) => (string) $x->tahun))
            <div class="tab-pane" id="cap-{{ $j }}-{{ $cDosen->id }}">
                <div class="table-responsive" style="max-height:320px">
                <table class="table table-sm small mb-0 align-middle" style="table-layout:fixed">
                    <colgroup><col style="width:130px"><col><col style="width:130px"><col style="width:{{ $ubahRapor ? 90 : 40 }}px"></colgroup>
                    @forelse ($daftar as $x)
                        <tr>
                            <td class="ps-3 text-muted">{{ $x->tahun }}</td>
                            <td>{{ $x->judul }} @if ($x->kompetensi)<span class="badge text-bg-success">Kompetensi</span>@endif
                                @if ($x->sumber || ($x->keterangan && !in_array($j, ['teguran', 'catatan'])))<div class="text-muted">{{ collect([$x->sumber, !in_array($j, ['teguran', 'catatan']) ? $x->keterangan : null])->filter()->join(' · ') }}</div>@endif</td>
                            <td class="text-end">@if ($x->status)<span class="badge text-bg-light border text-wrap">{{ $x->status }}</span>@endif</td>
                            <td class="pe-3 text-end text-nowrap">@if ($x->link)<a href="{{ $x->link }}" target="_blank" rel="noopener" title="Buka tautan"><i class="bi bi-box-arrow-up-right"></i></a>@endif @if ($ubahRapor && (Gate::allows('admin') || array_key_exists($x->jenis, $C::jenisPemilik())))<button type="button" class="btn btn-sm btn-link p-0 ms-1" title="Ubah" data-isian="{{ json_encode($x->only('id', 'jenis', 'judul', 'tahun', 'bulan', 'sumber', 'status', 'keterangan', 'link')) }}"><i class="bi bi-pencil"></i></button><form method="post" action="{{ route('dashboard.dosen.capaian.hapus', $x) }}" class="d-inline" onsubmit="return confirm('Hapus?')">@csrf @method('delete')<button class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-x-lg"></i></button></form>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted ps-3">Belum ada data.</td></tr>
                    @endforelse
                </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@if ($ubahRapor)
    @include('dosen._dialog-isian', ['iDosen' => $cDosen])
    <script>
    (() => {
        const tb = document.getElementById('tambahIsian{{ $cDosen->id }}');
        document.querySelectorAll('[data-bs-target^="#cap-"][data-bs-target$="-{{ $cDosen->id }}"]').forEach(b => b.addEventListener('shown.bs.tab', () => {
            const j = b.dataset.bsTarget.replace('#cap-', '').replace('-{{ $cDosen->id }}', '');
            tb.dataset.isianBaru = j; tb.classList.toggle('d-none', !{!! json_encode(array_keys(Gate::allows('admin') ? $C::JENIS : $C::jenisPemilik())) !!}.includes(j));
        }));
        const h = location.hash.slice(1), b = h && document.querySelector('[data-bs-target="#cap-' + h + '-{{ $cDosen->id }}"]');
        if (b) bootstrap.Tab.getOrCreateInstance(b).show();
    })();
    </script>
@endif
@endif
