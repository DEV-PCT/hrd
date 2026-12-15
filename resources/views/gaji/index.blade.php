@extends('layout')
@section('title', 'Proses Gaji')

@section('content')
@include('gaji._langkah', ['langkah' => 1])
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-calculator me-1"></i> Hitung gaji bulan</div>
            <form method="get" action="{{ route('gaji.pratinjau') }}" class="card-body d-flex flex-column gap-2">
                <div><label class="form-label small mb-1">Periode</label><input type="month" name="bulan" value="{{ now()->format('Y-m') }}" class="form-control" required></div>
                <div><label class="form-label small mb-1">Jumlah hari kerja</label><input type="number" name="hari_kerja" value="20" min="1" max="31" class="form-control" required></div>
                <button class="btn btn-primary">Lanjut: honor mengajar <i class="bi bi-arrow-right ms-1"></i></button>
                <div class="form-text">Dihitung untuk {{ $master }} pegawai aktif yang sudah punya master gaji. Sebelum diproses, honor & kewajiban mengajar dosen ditampilkan dulu dan bisa diubah manual.</div>
            </form>
        </div>
        <div class="list-group mt-3 small">
            <a href="{{ route('gaji.master') }}" class="list-group-item list-group-item-action"><i class="bi bi-person-vcard me-2"></i>Master gaji pegawai</a>
            <a href="{{ route('gaji.pengaturan') }}" class="list-group-item list-group-item-action"><i class="bi bi-sliders me-2"></i>Pengaturan gaji (BPJS, honor, potongan)</a>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar3 me-1"></i> Periode gaji</div>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>Periode</th><th class="text-center">Pegawai</th><th class="text-end">Total gaji bersih</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($periode as $p)
                    <tr>
                        <td><strong>{{ $p->nama() }}</strong><br><small class="text-muted">{{ $p->hari_kerja }} hari kerja</small></td>
                        <td class="text-center">{{ $p->slip_count }}</td>
                        <td class="text-end">{{ \App\Models\GajiSlip::rp((int) $p->slip_sum_bersih) }}</td>
                        <td>@if ($p->terkunci())<span class="badge text-bg-success"><i class="bi bi-lock-fill me-1"></i>Dikunci</span>@else<span class="badge text-bg-warning">Draf</span>@endif</td>
                        <td class="text-end"><a href="{{ route('gaji.periode', $p) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada periode gaji.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
