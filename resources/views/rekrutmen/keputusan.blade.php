@extends('layout')
@section('title', 'Keputusan Rekrutmen')

@section('content')
@unless ($rektor)<div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Halaman ini untuk Rektor memutuskan pelamar yang diusulkan HRD. Anda melihat sebagai HRD (tidak bisa memutuskan).</div>@endunless
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-person-check me-1"></i> Usulan Diterima <span class="badge rounded-pill text-bg-warning">{{ $usulan->count() }}</span></div>
    <div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Pelamar</th><th>Lowongan</th><th>Nilai per tahap</th><th class="text-center">Nilai akhir</th><th>DISC</th><th style="min-width:220px"></th></tr></thead>
        @forelse ($usulan as $p)
            <tr>
                <td><a href="{{ route('rekrutmen.pelamar', $p) }}" class="fw-medium">{{ $p->nama }}</a><br><small class="text-muted">{{ $p->pendidikan }} {{ $p->jurusan }} · {{ $p->institusi }}</small>@if ($p->catatan)<br><small class="text-muted"><i class="bi bi-chat-left-text"></i> {{ $p->catatan }}</small>@endif</td>
                <td class="small">{{ $p->lowongan->judul }}<br><span class="text-muted">butuh {{ $p->lowongan->jumlah }}</span></td>
                <td class="small">@foreach ($p->nilai->sortBy('tahap.urutan') as $n)@if ($n->nilai !== null)<span class="badge text-bg-light border me-1 mb-1" title="{{ $n->tahap->nama }}">{{ \Illuminate\Support\Str::limit($n->tahap->nama, 18) }}: {{ $n->nilai + 0 }}</span>@endif @endforeach</td>
                <td class="text-center fs-5 fw-bold">{{ $p->nilai_akhir !== null ? $p->nilai_akhir + 0 : '-' }}</td>
                <td>@include('rekrutmen._disc', ['disc' => $p->profilDisc()])</td>
                <td>
                    @if ($rektor)
                        <form method="post" action="{{ route('rekrutmen.pelamar.putuskan', $p) }}" class="d-flex gap-1">@csrf
                            <button name="keputusan" value="terima" class="btn btn-sm btn-success" onclick="return confirm('Terima {{ addslashes($p->nama) }}?')"><i class="bi bi-check-lg"></i> Terima</button>
                            <button name="keputusan" value="tolak" class="btn btn-sm btn-outline-danger" onclick="return confirm('Tolak {{ addslashes($p->nama) }}?')"><i class="bi bi-x-lg"></i> Tolak</button>
                        </form>
                    @else<span class="badge text-bg-warning">Menunggu Rektor</span>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada usulan yang menunggu keputusan.</td></tr>
        @endforelse
    </table>
    </div>
</div>

@if ($riwayat->isNotEmpty())
<div class="card">
    <div class="card-header"><i class="bi bi-clock-history me-1"></i> Keputusan Terakhir</div>
    <div class="list-group list-group-flush small">
        @foreach ($riwayat as $p)
            <a href="{{ route('rekrutmen.pelamar', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                <span>{{ $p->nama }} <span class="text-muted">· {{ $p->lowongan->judul }}</span></span>
                <span><span class="badge text-bg-{{ \App\Models\Pelamar::WARNA[$p->status] }}">{{ $p->status }}</span> <span class="text-muted">{{ $p->diputuskan_pada->translatedFormat('d M Y') }}</span></span>
            </a>
        @endforeach
    </div>
</div>
@endif
@endsection
