{{-- Kepala profil dosen (dipakai di profil & rapor): inisial, identitas, status, ringkasan capaian.
     Parameter: $kd (Dosen), $kMasa? (tahun masa kerja, angka) --}}
@php
    $kCap = \App\Models\CapaianDosen::where('dosen_id', $kd->id)->selectRaw('jenis, count(*) n')->groupBy('jenis')->pluck('n', 'jenis');
    $kMasa = $kMasa ?? (($m = $kd->tmt_dosen ?? $kd->mulai_kerja) ? $m->diffInYears(now()) : null);
    $inisial = collect(explode(' ', preg_replace('/[,.].*$/', '', $kd->nama)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('');
@endphp
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-grid flex-shrink-0" style="width:64px;height:64px;place-content:center;font-size:1.4rem">{{ mb_strtoupper($inisial) }}</div>
        <div class="flex-grow-1" style="min-width:240px">
            <div class="fs-5 fw-semibold lh-sm">{{ $kd->nama }}</div>
            <div class="text-muted small">NIDN {{ $kd->nidn ?: '-' }} · {{ $kd->program_studi ?? '-' }}</div>
            <div class="d-flex flex-wrap gap-1 mt-2">
                <span class="badge text-bg-light border">{{ $kd->jabatan_fungsional ?: 'Non JFA' }}</span>
                @if ($kd->status_dosen)<span class="badge text-bg-light border">{{ $kd->status_dosen }}</span>@endif
                <span class="badge text-bg-{{ $kd->serdos ? 'success' : 'light border' }}">{{ $kd->serdos ? 'Serdos' : 'Belum serdos' }}</span>
                @if ($kd->pendidikan_terakhir)<span class="badge text-bg-light border">{{ $kd->pendidikan_terakhir }}</span>@endif
                @unless ($kd->aktif)<span class="badge text-bg-secondary">Nonaktif</span>@endunless
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 text-center small">
            @foreach (['Masa kerja' => $kMasa !== null ? number_format($kMasa, 1, ',', '') . ' th' : '-', 'Sertifikat' => $kCap['sertifikat'] ?? 0, 'Prestasi' => $kCap['prestasi'] ?? 0, 'Publikasi' => $kCap['publikasi'] ?? 0, 'Rekognisi' => $kCap['rekognisi'] ?? 0] as $l => $v)
                <div class="border rounded px-3 py-2" style="min-width:84px"><div class="fw-semibold fs-6">{{ $v }}</div><div class="text-muted" style="font-size:.75rem">{{ $l }}</div></div>
            @endforeach
        </div>
    </div>
</div>
