@extends('layout')
@section('title', 'Gaji ' . $p->nama())
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('gaji.index') }}" class="text-decoration-none">Proses Gaji</a></li>
@endsection

@section('content')
@php($R = fn ($n) => \App\Models\GajiSlip::rp($n))
@php($kunci = $p->terkunci())
@include('gaji._langkah', ['langkah' => $kunci ? 5 : 3])
@unless ($kunci)
    <div class="alert alert-info small d-flex align-items-center gap-2"><i class="bi bi-lightbulb fs-5"></i>
        <div>Periksa slip tiap pegawai, koreksi bila perlu (tombol <i class="bi bi-pencil"></i>). Setelah benar, klik <strong>Kunci & terbitkan slip</strong> agar slip bisa dilihat pegawai.
            <a href="{{ route('gaji.pratinjau', ['bulan' => sprintf('%04d-%02d', $p->tahun, $p->bulan), 'hari_kerja' => $p->hari_kerja]) }}">Kembali ke honor mengajar</a></div></div>
@else
    <div class="alert alert-success small"><i class="bi bi-check-circle me-1"></i>Periode dikunci {{ $p->dikunci_pada?->translatedFormat('d M Y H:i') }}{{ $p->dikunci_oleh ? ' oleh ' . $p->dikunci_oleh : '' }}. Slip sudah bisa dilihat pegawai di menu Slip Gaji.</div>
@endunless
@if ($belumMaster)<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>{{ $belumMaster }} pegawai aktif belum punya master gaji sehingga tidak ikut dihitung. <a href="{{ route('gaji.master', ['isi' => 'belum']) }}">Isi master gaji</a></div>@endif

@include('_kartu-angka', ['kolom' => 'row-cols-2 row-cols-md-4', 'kartu' => [
    ['Pegawai', $slip->count(), 'people', null, $p->hari_kerja . ' hari kerja', 'primary'],
    ['Total pendapatan', $R((int) $slip->sum('total_pendapatan')), 'cash-stack', null, 'bruto', 'info'],
    ['Total potongan', $R((int) $slip->sum('total_potongan')), 'dash-circle', null, 'termasuk PPh 21', 'danger'],
    ['Total gaji bersih', $R((int) $slip->sum('bersih')), 'wallet2', null, $kunci ? 'dikunci ' . $p->dikunci_pada->translatedFormat('d M Y') : 'draf', 'success'],
]])

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <form class="d-flex gap-2"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama / NIP / divisi"><button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button></form>
        <div class="ms-auto d-flex gap-2">
            @unless ($kunci)
                <form method="post" action="{{ route('gaji.periode.hitung', $p) }}" class="d-flex gap-1">@csrf
                    <input type="number" name="hari_kerja" value="{{ $p->hari_kerja }}" min="1" max="31" class="form-control form-control-sm" style="width:70px" title="Hari kerja">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i>Hitung ulang</button></form>
            @endunless
            <form method="post" action="{{ route('gaji.periode.kunci', $p) }}" onsubmit="return confirm('{{ $kunci ? 'Buka kunci? Slip disembunyikan dari pegawai.' : 'Kunci periode? Slip akan bisa dilihat pegawai.' }}')">@csrf
                <button class="btn btn-sm {{ $kunci ? 'btn-outline-warning' : 'btn-success' }}"><i class="bi bi-{{ $kunci ? 'unlock' : 'lock' }} me-1"></i>{{ $kunci ? 'Buka kunci' : 'Kunci & terbitkan slip' }}</button></form>
            @unless ($kunci)
                <form method="post" action="{{ route('gaji.periode.hapus', $p) }}" onsubmit="return confirm('Hapus periode {{ $p->nama() }} beserta semua slipnya?')">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            @endunless
        </div>
    </div>
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0 small">
        <thead class="table-light"><tr><th>Nama</th><th>Divisi</th><th class="text-end">Pendapatan</th><th class="text-end">Potongan</th><th class="text-end">Gaji bersih</th><th></th></tr></thead>
        <tbody>
        @forelse ($slip as $s)
            @php($isi = $s->isian ?? [])
            <tr>
                <td><strong>{{ $s->nama }}</strong><br><span class="text-muted">{{ $s->nip }}</span>@if ($isi)<span class="badge text-bg-light border ms-1" title="Ada koreksi manual">koreksi</span>@endif</td>
                <td>{{ $s->divisi }}<br><span class="text-muted">{{ $s->level }}</span></td>
                <td class="text-end">{{ $R($s->total_pendapatan) }}</td>
                <td class="text-end">{{ $R($s->total_potongan) }}</td>
                <td class="text-end fw-semibold">{{ $R($s->bersih) }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('gaji.slip.pdf', $s) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Slip PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#slip{{ $s->id }}" title="Rincian & koreksi"><i class="bi bi-pencil"></i></button>
                </td>
            </tr>
            <tr class="collapse" id="slip{{ $s->id }}"><td colspan="6" class="bg-light">
                <div class="row g-3 p-2">
                    <div class="col-md-6">
                        <table class="table table-sm small mb-0">
                            @foreach ($s->pendapatan as [$n, $j])<tr><td>{{ $n }}</td><td class="text-end">{{ $R($j) }}</td></tr>@endforeach
                            <tr class="table-light"><th>Jumlah pendapatan</th><th class="text-end">{{ $R($s->total_pendapatan) }}</th></tr>
                            @foreach ($s->potongan as [$n, $j])<tr><td>{{ $n }}</td><td class="text-end">{{ $R($j) }}</td></tr>@endforeach
                            <tr class="table-light"><th>Jumlah potongan</th><th class="text-end">{{ $R($s->total_potongan) }}</th></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        @if ($kunci)
                            <p class="text-muted small">Periode dikunci. Buka kunci untuk mengoreksi.</p>
                        @else
                            <form method="post" action="{{ route('gaji.slip.ubah', $s) }}" class="row g-2">@csrf @method('PUT')
                                <div class="col-12 small text-muted">Koreksi bulan ini saja; kosongkan untuk memakai hitungan otomatis.</div>
                                @foreach (['tunjangan_tidak_tetap' => 'Tunjangan tidak tetap', 'honor_mengajar' => 'Honor mengajar', 'kewajiban_mengajar' => 'Potongan kewajiban mengajar', 'keterlambatan' => 'Potongan keterlambatan'] as $k => $l)
                                    <div class="col-6"><label class="form-label small mb-0">{{ $l }} (Rp)</label><input type="number" min="0" data-uang name="{{ $k }}" value="{{ $isi[$k] ?? '' }}" class="form-control form-control-sm" placeholder="otomatis"></div>
                                @endforeach
                                <div class="col-4"><label class="form-label small mb-0">Tidak check in/out (kali)</label><input type="number" min="0" max="31" name="checkin_kali" value="{{ $isi['checkin_kali'] ?? '' }}" class="form-control form-control-sm"></div>
                                <div class="col-4"><label class="form-label small mb-0">Potongan lain (Rp)</label><input type="number" min="0" data-uang name="potongan_lain" value="{{ $isi['potongan_lain'] ?? '' }}" class="form-control form-control-sm"></div>
                                <div class="col-4"><label class="form-label small mb-0">Keterangan lain</label><input name="ket_lain" value="{{ $isi['ket_lain'] ?? '' }}" maxlength="60" class="form-control form-control-sm" placeholder="mis. kasbon"></div>
                                <div class="col-12"><button class="btn btn-sm btn-primary">Simpan & hitung</button></div>
                            </form>
                        @endif
                    </div>
                </div>
            </td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada slip.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
