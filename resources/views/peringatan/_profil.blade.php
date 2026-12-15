{{-- Riwayat teguran/SP di profil pegawai: hanya HRD dan pegawai yang bersangkutan --}}
@if (\App\Support\Fitur::peringatan())
@php
    $akunP = \App\Models\Staff::akunSatuOrang($staff->id);
    $diriP = auth()->user()->staff_id && $akunP->contains(auth()->user()->staff_id);
    $SPp = \App\Models\SuratPeringatan::class;
@endphp
@if (Gate::allows('admin') || $diriP)
@php($daftarSp = $SPp::whereIn('staff_id', $akunP)->where('status', 'terbit')->orderByDesc('tanggal')->get())
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-exclamation-octagon me-1"></i> Teguran & Surat Peringatan
            @if ($n = $daftarSp->filter->berlaku()->count())<span class="badge text-bg-danger">{{ $n }} berlaku</span>@endif</span>
        @can('admin')<a href="{{ route('peringatan.create', ['staff' => $staff->id]) }}" class="btn btn-sm btn-outline-danger">Usulkan</a>@endcan
    </div>
    <ul class="list-group list-group-flush small">
        @forelse ($daftarSp as $sp)
            <a href="{{ route('peringatan.show', $sp) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                <span><span class="badge text-bg-dark">{{ $SPp::SINGKAT[$sp->jenis] }}</span> {{ $sp->pelanggaran }}
                    <br><span class="text-muted">{{ $sp->tanggal->translatedFormat('d M Y') }} s.d. {{ $sp->berlaku_sampai?->translatedFormat('d M Y') }}</span></span>
                <span class="badge text-bg-{{ $sp->warna() }} align-self-start">{{ $sp->label() }}</span></a>
        @empty
            <li class="list-group-item text-muted">Tidak ada teguran atau surat peringatan.</li>
        @endforelse
    </ul>
</div>
@endif
@endif
