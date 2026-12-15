{{-- Daftar tahap + ubah/hapus + tambah. $tahap, $milik, $indukId --}}
@php($totalBobot = $tahap->sum('bobot'))
<table class="table table-sm align-middle mb-0">
    <thead class="table-light"><tr><th>#</th><th>Tahap</th><th>Cara menilai</th><th class="text-center">Batas</th><th class="text-center">Bobot</th><th>Penilai</th><th class="text-center">Wajib</th><th></th></tr></thead>
    @foreach ($tahap as $t)
        <tr>
            <td class="text-muted">{{ $t->urutan }}</td>
            <td class="fw-medium">{{ $t->nama }}</td>
            <td class="small">{{ \App\Models\TahapSeleksi::JENIS[$t->jenis_nilai] }}</td>
            <td class="text-center">{{ $t->batas_lulus !== null ? $t->batas_lulus + 0 : '–' }}</td>
            <td class="text-center">{{ $t->bobot ? $t->bobot . '%' : '–' }}</td>
            <td class="small">{{ $t->penilai }}</td>
            <td class="text-center">@if ($t->wajib)<i class="bi bi-check-circle-fill text-success"></i>@else<span class="text-muted">–</span>@endif</td>
            <td class="text-end text-nowrap">
                <button type="button" class="btn btn-sm btn-link p-0" data-bs-toggle="collapse" data-bs-target="#tahap{{ $milik }}{{ $t->id }}" title="Ubah"><i class="bi bi-pencil"></i></button>
                <form method="post" action="{{ route('rekrutmen.tahap.hapus', [$milik, $t->id]) }}" class="d-inline" onsubmit="return confirm('Hapus tahap {{ addslashes($t->nama) }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0 ms-2" title="Hapus"><i class="bi bi-trash"></i></button></form>
            </td>
        </tr>
        <tr class="collapse" id="tahap{{ $milik }}{{ $t->id }}"><td colspan="8" class="bg-light">@include('rekrutmen._tahap-form', ['t' => $t])</td></tr>
    @endforeach
    <tr><td colspan="4" class="text-end small text-muted">Total bobot nilai akhir</td><td class="text-center fw-semibold {{ $totalBobot == 100 ? 'text-success' : 'text-danger' }}">{{ $totalBobot }}%</td><td colspan="3" class="small {{ $totalBobot == 100 ? 'text-muted' : 'text-danger' }}">{{ $totalBobot == 100 ? '' : 'sebaiknya 100%' }}</td></tr>
</table>
<div class="p-2 border-top bg-light">@include('rekrutmen._tahap-form', ['t' => new \App\Models\TahapSeleksi(['jenis_nilai' => 'angka'])])</div>
