@extends('karier.layout')
@section('title', 'Status Lamaran')
@section('content')
<div class="mx-auto" style="max-width:640px">
@if (!$p)
    <div class="card"><div class="card-body p-4">
        <h5 class="mb-3"><i class="bi bi-search me-1"></i>Cek Status Lamaran</h5>
        <form method="post" action="{{ route('karier.status') }}" class="row g-2">
            @csrf
            <div class="col-12"><label class="form-label small mb-1">Nomor lamaran</label><input name="kode" value="{{ old('kode', request('kode')) }}" class="form-control" required placeholder="R261215-XXXXXX"></div>
            <div class="col-12"><label class="form-label small mb-1">Email yang dipakai melamar</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
            <div class="col-12"><button class="btn btn-primary">Cek</button></div>
        </form>
    </div></div>
@else
    @php($lulusSemua = in_array($p->status, ['Diusulkan', 'Diterima']))
    <div class="card"><div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start">
            <div><div class="text-muted small">Nomor lamaran {{ $p->kode }}</div><h5 class="mb-0">{{ $p->nama }}</h5><div class="text-muted">{{ $p->lowongan->judul }}</div></div>
            @php($label = ['Baru' => 'Sedang diseleksi', 'Proses' => 'Sedang diseleksi', 'Cadangan' => 'Sedang diseleksi', 'Diusulkan' => 'Menunggu keputusan', 'Diterima' => 'Diterima', 'Tidak Lolos' => 'Tidak lolos', 'Ditolak' => 'Tidak lolos', 'Mundur' => 'Mengundurkan diri'][$p->status])
            <span class="badge fs-6 text-bg-{{ ['Diterima' => 'success', 'Tidak Lolos' => 'danger', 'Ditolak' => 'danger', 'Mundur' => 'secondary'][$p->status] ?? 'primary' }}">{{ $label }}</span>
        </div>
        <hr>
        <ol class="langkah ps-0 mb-0">
            @php($aktif = true)
            @foreach ($p->lowongan->tahap as $t)
                @php($n = $p->nilai->firstWhere('lowongan_tahap_id', $t->id))
                @php($kelas = $p->lowongan_tahap_id === $t->id && !$p->selesai() ? 'aktif' : ($n?->sudahDinilai() && $n->lulus() === false && in_array($p->status, ['Tidak Lolos', 'Ditolak']) ? 'gagal' : ($n?->sudahDinilai() || $lulusSemua || ($p->lowongan_tahap_id && $t->urutan < $p->tahap?->urutan) ? 'selesai' : '')))
                <li class="{{ $kelas }}">{{ $t->nama }}
                    @if ($n?->jadwal && !$n->sudahDinilai())<div class="small text-primary"><i class="bi bi-calendar-event me-1"></i>{{ $n->jadwal->translatedFormat('l, d F Y H:i') }}@if ($n->tempat) · {{ $n->tempat }}@endif</div>@endif
                </li>
            @endforeach
            <li class="{{ $p->status === 'Diterima' ? 'selesai' : ($p->status === 'Diusulkan' ? 'aktif' : ($p->status === 'Ditolak' ? 'gagal' : '')) }}">Keputusan Rektor</li>
        </ol>
        @if ($p->status === 'Diterima')<div class="alert alert-success mt-3 mb-0">Selamat, Anda <strong>diterima</strong>. HRD akan menghubungi Anda untuk langkah berikutnya.</div>@endif
        @if (in_array($p->status, ['Tidak Lolos', 'Ditolak']))<div class="alert alert-light border mt-3 mb-0">Terima kasih atas partisipasi Anda. Mohon maaf, Anda belum lolos seleksi untuk lowongan ini.</div>@endif
    </div></div>
    <div class="text-center mt-3"><a href="{{ route('karier.status') }}" class="small">Cek lamaran lain</a></div>
@endif
</div>
@endsection
