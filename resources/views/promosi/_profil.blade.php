{{-- Riwayat promosi (SK terbit) di profil pegawai: HRD dan pegawai yang bersangkutan --}}
@if (\App\Support\Fitur::promosi())
@php($akunPr = \App\Models\Staff::akunSatuOrang($staff->id))
@if (Gate::allows('admin') || (auth()->user()->staff_id && $akunPr->contains(auth()->user()->staff_id)))
@php($daftarPr = \App\Models\PerubahanJabatan::whereIn('staff_id', $akunPr)->where(fn ($q) => $q->where('status', 'sk_terbit')->orWhere(fn ($w) => $w->whereNotIn('status', ['dibatalkan'])->whereRaw(Gate::allows('admin') ? '1=1' : '1=0')))->latest('id')->get())
@if ($daftarPr->isNotEmpty() || Gate::allows('admin'))
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-graph-up-arrow me-1"></i> Riwayat Promosi</span>
        @can('admin')<a href="{{ route('promosi.create', ['staff' => $staff->id]) }}" class="btn btn-sm btn-outline-success">Usulkan</a>@endcan</div>
    <ul class="list-group list-group-flush small">
        @forelse ($daftarPr as $pr)
            <a href="{{ route('promosi.show', $pr) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                <span>{{ $pr->jabatan_lama ?: '-' }} <i class="bi bi-arrow-right text-success"></i> <strong>{{ $pr->jabatan_baru }}</strong>
                    <br><span class="text-muted">{{ $pr->tmt ? 'TMT ' . $pr->tmt->translatedFormat('d M Y') : 'diusulkan ' . $pr->created_at->translatedFormat('d M Y') }}</span></span>
                <span class="badge text-bg-{{ \App\Models\PerubahanJabatan::STATUS[$pr->status][1] }} align-self-start">{{ \App\Models\PerubahanJabatan::STATUS[$pr->status][0] }}</span></a>
        @empty
            <li class="list-group-item text-muted">Belum ada riwayat promosi.</li>
        @endforelse
    </ul>
</div>
@endif
@endif
@endif
