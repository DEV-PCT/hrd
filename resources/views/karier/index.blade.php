@extends('karier.layout')
@section('title', 'Lowongan')
@section('hero')
<div class="hero py-5"><div class="container">
    <h1 class="fw-bold mb-2">Bergabung bersama ITB PalComTech</h1>
    <p class="lead mb-0 opacity-75">Lowongan dosen dan tenaga kependidikan yang sedang dibuka.</p>
</div></div>
@endsection
@section('content')
<div class="row g-3">
    @forelse ($lowongan as $l)
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('karier.show', $l->kode) }}" class="card h-100 lowongan text-decoration-none text-body">
                <div class="card-body">
                    <span class="badge {{ $l->kategori === 'dosen' ? 'text-bg-primary' : 'text-bg-success' }} mb-2">{{ \App\Models\JalurSeleksi::KATEGORI[$l->kategori] }}</span>
                    <h5 class="mb-1">{{ $l->judul }}</h5>
                    <div class="text-muted small mb-2">{{ $l->unit }} · {{ $l->jumlah }} orang</div>
                    <p class="small mb-0 text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($l->deskripsi), 120) }}</p>
                </div>
                <div class="card-footer bg-transparent small text-muted"><i class="bi bi-calendar-event me-1"></i>{{ $l->tutup ? 'Ditutup ' . $l->tutup->translatedFormat('d M Y') : 'Dibuka sampai terpenuhi' }}</div>
            </a>
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5"><i class="bi bi-briefcase fs-1 d-block mb-2"></i>Belum ada lowongan yang dibuka saat ini.</div></div></div>
    @endforelse
</div>
@endsection
