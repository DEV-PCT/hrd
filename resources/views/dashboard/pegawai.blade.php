@extends('layout')
@section('title', request()->routeIs('dashboard.saya') ? 'Dashboard Saya' : 'Dashboard')

@section('actions')
    <a href="{{ route('pengajuan.create', ['jenis' => $jenisCuti]) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajukan Cuti</a>
    @if ($dosenSaya = auth()->user()->dosen_id)
        <a href="{{ route('pengajuan.create', ['jenis' => \App\Models\JenisPengajuan::where('kode', 'capaian')->value('id')]) }}" class="btn btn-outline-primary"><i class="bi bi-award me-1"></i>Laporkan Capaian</a>
        <a href="{{ route('dashboard.dosen.rapor', $dosenSaya) }}" class="btn btn-outline-secondary"><i class="bi bi-file-person me-1"></i>Rapor Saya</a>
    @endif
@endsection

@section('content')
<div class="card mb-3 sapaan">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div class="ikon flex-shrink-0"><i class="bi bi-person"></i></div>
        <div class="flex-grow-1">
            <div class="fs-5 fw-semibold">Halo, {{ $akun->name }}</div>
            <div class="small opacity-75">
                @if ($staff)
                    {{ $staff->level }} · {{ $staff->divisi }} · Atasan: {{ $staff->atasan->nama ?? 'belum diatur' }}
                @else
                    {{ ['dosen' => 'Dosen', 'staff' => 'Staf'][$akun->peran] ?? '' }} · akun belum tertaut ke data pegawai
                @endif
            </div>
        </div>
        @if ($staff)<a href="{{ route('staff.show', $staff) }}" class="btn btn-light btn-sm"><i class="bi bi-person-vcard me-1"></i>Profil Saya</a>@endif
    </div>
</div>

{{-- Pengingat Telegram (notifikasi pengajuan); API tidak terjangkau -> tidak tampil --}}
@if (rescue(fn () => app(\App\Services\PctApi::class)->terhubung([$akun->username])[$akun->username] ?? true, true, false) === false)
    <div class="alert alert-warning small d-flex gap-2 align-items-center">
        <i class="bi bi-telegram fs-5"></i>
        <div>Telegram Anda belum terhubung, jadi notifikasi pengajuan (persetujuan, hasil cuti) tidak terkirim. Tekan <strong>Start</strong> di bot eUniversity, lalu hubungi admin.</div>
    </div>
@endif

{{-- Surat teguran / peringatan saya --}}
@foreach ($spSaya as $sp)
    @php($SPx = \App\Models\SuratPeringatan::class)
    <div class="alert alert-{{ $sp->dibaca_pada ? 'warning' : 'danger' }} d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-exclamation-octagon me-1"></i>
            @if (!$sp->dibaca_pada)<strong>Anda menerima {{ $SPx::JENIS[$sp->jenis] }}</strong> ({{ $sp->tanggal->translatedFormat('d M Y') }}): {{ $sp->pelanggaran }}. Mohon dibaca dan dikonfirmasi.
            @else<strong>{{ $SPx::JENIS[$sp->jenis] }}</strong> masih berlaku s.d. {{ $sp->berlaku_sampai?->translatedFormat('d M Y') }}: {{ $sp->pelanggaran }}.@endif
        </span>
        <a href="{{ route('peringatan.show', $sp) }}" class="btn btn-sm btn-{{ $sp->dibaca_pada ? 'outline-dark' : 'danger' }}">{{ $sp->dibaca_pada ? 'Lihat surat' : 'Baca surat' }}</a>
    </div>
@endforeach

@if ($pengajuanBawahan)
<div class="alert alert-warning d-flex justify-content-between align-items-center">
    <span><i class="bi bi-bell me-1"></i> <strong>{{ $pengajuanBawahan }}</strong> pengajuan (cuti, dinas luar, reimburse, dll.) menunggu persetujuan Anda.</span>
    <a href="{{ route('pengajuan.index', ['tab' => 'tugas']) }}" class="btn btn-sm btn-warning">Proses</a>
</div>
@endif

{{-- Keterlambatan & kehadiran saya (rekap bulanan) --}}
@if ($kehadiran->isNotEmpty())
    @php($akhir = $kehadiran->last())
    @php($menit = (int) $akhir->terlambat_menit)
    @php($totalMenit = (int) $kehadiran->sum('terlambat_menit'))
    @php($totalAbsen = (float) $kehadiran->sum('tidak_hadir_hari'))
    @if ($menit >= 30)
        <div class="alert alert-{{ $menit >= 60 ? 'danger' : 'warning' }} d-flex gap-2 align-items-center">
            <i class="bi bi-alarm fs-5"></i>
            <span>Anda <strong>terlambat {{ $menit }} menit</strong> pada {{ \App\Models\Kehadiran::BULAN[$akhir->bulan] }} {{ $akhir->tahun }}. Mohon perhatikan jam masuk kerja.</span>
        </div>
    @endif
    @include('_kartu-angka', ['kolom' => 'row-cols-1 row-cols-md-3', 'kartu' => [
        ['Terlambat ' . \App\Models\Kehadiran::BULAN[$akhir->bulan], $menit . ' mnt', 'alarm', null, 'bulan terakhir yang tercatat', $menit >= 60 ? 'danger' : ($menit >= 30 ? 'warning' : 'success')],
        ['Total terlambat ' . now()->year, $totalMenit . ' mnt', 'clock-history', null, 'rata-rata ' . round($totalMenit / max(1, $kehadiran->count())) . ' mnt / bulan', 'info'],
        ['Tidak hadir ' . now()->year, ($totalAbsen + 0) . ' hari', 'calendar-x', null, 'di luar cuti', 'purple'],
    ]])
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-alarm me-1"></i> Keterlambatan Saya {{ now()->year }} <small class="text-muted fw-normal">· menit per bulan</small></div>
        <div class="table-responsive"><table class="table table-sm small mb-0 tabel-bulan">
            <thead class="table-light"><tr>@foreach (\App\Models\Kehadiran::BULAN as $b)<th>{{ $b }}</th>@endforeach</tr></thead>
            <tr>@foreach (\App\Models\Kehadiran::BULAN as $i => $b)
                @php($v = $kehadiran[$i]->terlambat_menit ?? null)
                @php($a = (float) ($kehadiran[$i]->tidak_hadir_hari ?? 0))
                <td><span class="chip {{ $v === null ? 'kosong' : ($v >= 60 ? 'merah' : ($v >= 30 ? 'kuning' : ($v == 0 ? 'nol' : ''))) }}">{{ $v ?? '·' }}</span>@if ($a)<div><span class="absen">{{ $a + 0 }} hr</span></div>@endif</td>
            @endforeach</tr>
        </table></div>
        <div class="card-footer small text-muted"><span class="chip kuning">30+</span> ≥ 30 menit &nbsp; <span class="chip merah">60+</span> ≥ 60 menit &nbsp; <span class="absen">1 hr</span> tidak hadir</div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        @include('_jatah-cuti', ['jatah' => $jatah, 'ajukan' => true, 'riwayat' => $cutiSaya])
    </div>
    <div class="col-lg-6">
        @php($SPx = \App\Models\SuratPeringatan::class)
        @php($PJx = \App\Models\PerubahanJabatan::class)
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-person-badge me-1"></i>Info Kepegawaian</div>
            <div class="list-group list-group-flush">
                @forelse ($spSaya as $sp)
                    <a href="{{ route('peringatan.show', $sp) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div><div><i class="bi bi-exclamation-octagon text-danger me-1"></i>{{ $SPx::JENIS[$sp->jenis] }}</div>
                            <small class="text-muted">{{ $sp->tanggal->translatedFormat('d M Y') }} · berlaku s.d. {{ $sp->berlaku_sampai?->translatedFormat('d M Y') ?? '-' }}</small></div>
                        <span class="badge text-bg-{{ $sp->dibaca_pada ? 'warning' : 'danger' }}">{{ $sp->dibaca_pada ? 'Berlaku' : 'Belum dibaca' }}</span>
                    </a>
                @empty
                    <div class="list-group-item small"><i class="bi bi-shield-check text-success me-1"></i>Tidak ada surat teguran / peringatan yang berlaku.</div>
                @endforelse
                @foreach ($jabatanSaya as $pj)
                    @php($rute = ($pj->jenis === 'berhenti' ? 'pemberhentian' : $pj->jenis) . ($pj->status === 'sk_terbit' && $pj->jenis !== 'berhenti' ? '.sk' : '.show'))
                    <a href="{{ route($rute, $pj) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2" @if (str_ends_with($rute, '.sk')) target="_blank" @endif>
                        <div><div><i class="bi bi-{{ ['promosi' => 'graph-up-arrow text-success', 'mutasi' => 'arrow-left-right text-primary', 'demosi' => 'graph-down-arrow text-danger', 'berhenti' => 'box-arrow-right text-secondary'][$pj->jenis] ?? 'briefcase' }} me-1"></i>
                            {{ $pj->jenis === 'berhenti' ? 'Pengunduran diri' : $PJx::JENIS[$pj->jenis] . ' → ' . $pj->jabatan_baru }}</div>
                            <small class="text-muted">{{ $pj->nomor_sk ?: 'diajukan ' . $pj->created_at->translatedFormat('d M Y') }}{{ $pj->tmt ? ' · TMT ' . $pj->tmt->translatedFormat('d M Y') : '' }}</small></div>
                        <span class="badge text-bg-{{ $pj->statusLabel()[1] }}">{{ $pj->status === 'sk_terbit' ? 'SK terbit' : $pj->statusLabel()[0] }}</span>
                    </a>
                @endforeach
                @if ($staff)
                    <div class="list-group-item small text-muted">
                        <i class="bi bi-diagram-3 me-1"></i>{{ $staff->level ?: '-' }} · {{ $staff->divisi ?: '-' }}
                        @if ($staff->atasan)<br><i class="bi bi-person me-1"></i>Atasan: {{ $staff->atasan->nama }}@endif
                        @if ($staff->mulai_kerja)<br><i class="bi bi-clock-history me-1"></i>Masa kerja {{ $staff->mulai_kerja->diff(today())->format('%y tahun %m bulan') }}@endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
