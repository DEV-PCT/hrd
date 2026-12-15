{{-- Kompetensi dosen ($kDosen) tahun terbaru: level sekarang vs target (1–5) & rencana aksi. Dipakai di profil pegawai & profil dosen. --}}
@php($kSemua = $kDosen ? \App\Models\Kompetensi::where('dosen_id', $kDosen->id)->orderByDesc('tahun')->get() : collect())
@php($kTahun = $kSemua->max('tahun'))
@php($kIni = $kSemua->where('tahun', $kTahun))
@php($kLalu = $kSemua->where('tahun', $kTahun - 1)->keyBy(fn ($k) => $k->kelompok . '|' . $k->skill))
@if ($kDosen)
<div class="card" id="kompetensi">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-bar-chart-steps me-1"></i> Kompetensi Dosen @if ($kTahun)<small class="text-muted fw-normal">· {{ $kTahun }}</small>@endif</span>
        @if (Gate::allows('admin') || (auth()->user()->staff_id && $kDosen->staff?->atasan_id && \App\Models\Staff::akunSatuOrang(auth()->user()->staff_id)->contains($kDosen->staff->atasan_id)))
            <a href="{{ route('dashboard.dosen.kompetensi', ['dosen' => $kDosen->id, 'tahun' => $kTahun ?? now()->year, 'prodi' => $kDosen->program_studi]) }}" class="btn btn-sm btn-outline-primary">{{ $kIni->isEmpty() ? 'Isi' : 'Ubah' }}</a>
        @endif
    </div>
    @if ($kIni->isEmpty())
        <div class="card-body text-muted small">Belum ada data kompetensi.</div>
    @else
        @foreach (\App\Models\Kompetensi::KELOMPOK as $kel => $judulKel)
            @php($isi = $kIni->where('kelompok', $kel))
            @continue($isi->isEmpty())
            @php($rataS = round($isi->whereNotNull('sekarang')->avg('sekarang'), 2))
            @php($rataT = round($isi->whereNotNull('target')->avg('target'), 2))
            <div class="px-3 pt-2 small d-flex justify-content-between"><span class="fw-semibold">{{ $judulKel }}</span><span class="text-muted">rata-rata {{ $rataS }} → target {{ $rataT }}</span></div>
            <table class="table table-sm small mb-1 align-middle">
                @foreach ($isi as $k)
                    @php($l = $kLalu[$kel . '|' . $k->skill] ?? null)
                    <tr>
                        <td style="width:40%">{{ $k->skill }}@if ($k->rencana)<div class="text-muted" style="font-size:.75rem"><i class="bi bi-arrow-return-right"></i> {{ $k->rencana }}</div>@endif</td>
                        <td>
                            <div class="progress position-relative" style="height:14px" title="Sekarang {{ $k->sekarang ?? '-' }} / target {{ $k->target ?? '-' }} (skala 5)">
                                <div class="progress-bar {{ $k->target && $k->sekarang >= $k->target ? 'bg-success' : 'bg-primary' }}" style="width:{{ ($k->sekarang ?? 0) * 20 }}%"></div>
                                @if ($k->target)<span class="position-absolute top-0 bottom-0 border-end border-2 border-danger" style="left:{{ $k->target * 20 }}%"></span>@endif
                            </div>
                        </td>
                        <td class="text-nowrap text-end" style="width:90px">{{ $k->sekarang ?? '-' }} / {{ $k->target ?? '-' }}
                            @if ($l?->sekarang && $k->sekarang)@if ($k->sekarang > $l->sekarang)<i class="bi bi-arrow-up text-success" title="naik dari {{ $l->sekarang }}"></i>@elseif ($k->sekarang < $l->sekarang)<i class="bi bi-arrow-down text-danger" title="turun dari {{ $l->sekarang }}"></i>@endif @endif</td>
                    </tr>
                @endforeach
            </table>
        @endforeach
        <div class="card-footer small text-muted">Skala 1–5 · batang = sekarang, garis merah = target · panah = dibanding {{ $kTahun - 1 }}</div>
    @endif
</div>
@endif
