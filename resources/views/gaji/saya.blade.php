@extends('layout')
@section('title', 'Slip Gaji Saya')

@section('content')
<div class="card" style="max-width:720px">
    <div class="card-header"><i class="bi bi-wallet2 me-1"></i> Slip gaji</div>
    <div class="list-group list-group-flush">
        @forelse ($slip as $s)
            <a href="{{ route('gaji.slip.pdf', $s) }}" target="_blank" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-earmark-pdf text-danger me-2"></i>{{ $s->periode->nama() }}</span>
                <strong>{{ \App\Models\GajiSlip::rp($s->bersih) }}</strong>
            </a>
        @empty
            <div class="list-group-item text-muted">Belum ada slip gaji yang diterbitkan.</div>
        @endforelse
    </div>
</div>
@endsection
