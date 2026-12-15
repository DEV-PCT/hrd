@extends('layout')
@section('title', 'Pegawai Baru: ' . $pl->nama)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rekrutmen.index') }}" class="text-decoration-none">Rekrutmen</a></li>
    <li class="breadcrumb-item"><a href="{{ route('penerimaan.index') }}" class="text-decoration-none">Pegawai Baru</a></li>
@endsection

@section('content')
@php($P = \App\Models\PenerimaanPegawai::class)
@php($v = fn ($k) => old($k, $p->$k instanceof \Carbon\Carbon ? $p->$k->format('Y-m-d') : $p->$k))
<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="{{ route('penerimaan.simpan', $pl) }}" class="card">@csrf
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-file-earmark-text me-1"></i> Surat Perjanjian Kerja{{ $p->dosen() ? ' & SK' : '' }}</span>
                <a href="{{ route('rekrutmen.pelamar', $pl) }}" class="small">Data pelamar {{ $pl->kode }}</a>
            </div>
            <div class="card-body row g-3">
                <div class="col-12 small text-muted">{{ $pl->nama }} · {{ $pl->lowongan->judul }} · {{ $pl->alamat ?: 'alamat belum diisi pelamar' }}</div>
                <div class="col-md-6"><label class="form-label small mb-1">Jabatan *</label><input name="jabatan" value="{{ $v('jabatan') }}" class="form-control" required maxlength="150"></div>
                <div class="col-md-6"><label class="form-label small mb-1">{{ $p->dosen() ? 'Program studi' : 'Divisi / unit' }}</label><input name="unit" value="{{ $v('unit') }}" class="form-control" maxlength="150"></div>
                <div class="col-md-4"><label class="form-label small mb-1">Hubungan kerja *</label>
                    <select name="hubungan" class="form-select" id="hubungan">@foreach ($P::HUBUNGAN as $k => $t)<option value="{{ $k }}" @selected($v('hubungan') === $k)>{{ $t }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small mb-1">Mulai bekerja *</label><input type="date" name="tgl_mulai" value="{{ $v('tgl_mulai') }}" class="form-control" required></div>
                <div class="col-md-4" id="kolomSelesai"><label class="form-label small mb-1">Berakhir</label><input type="date" name="tgl_selesai" value="{{ $v('tgl_selesai') }}" class="form-control">
                    <div class="form-text">Masa percobaan 3 bulan (Peraturan Kekaryawanan).</div></div>
                <div class="col-12 fw-semibold small text-primary mt-3">Surat Perjanjian Kerja</div>
                <div class="col-md-4"><label class="form-label small mb-1">Nomor SPK</label><input name="nomor_spk" value="{{ $v('nomor_spk') }}" class="form-control" maxlength="60" placeholder="…/YP.PCT/{{ now()->format('m/Y') }}"></div>
                <div class="col-md-3"><label class="form-label small mb-1">Tanggal SPK</label><input type="date" name="tgl_spk" value="{{ $v('tgl_spk') }}" class="form-control"></div>
                <div class="col-md-5"><label class="form-label small mb-1">Pihak pertama (Ketua Yayasan)</label><input name="pihak_pertama" value="{{ $v('pihak_pertama') }}" class="form-control" maxlength="150"></div>
                <div class="col-md-5"><label class="form-label small mb-1">Saksi (HRD)</label><input name="saksi" value="{{ $v('saksi') }}" class="form-control" maxlength="150"></div>
                @if ($p->dosen())
                    <div class="col-12 fw-semibold small text-primary mt-3">SK Pengangkatan Dosen Tetap</div>
                    <div class="col-md-4"><label class="form-label small mb-1">Nomor SK</label><input name="nomor_sk" value="{{ $v('nomor_sk') }}" class="form-control" maxlength="60"></div>
                    <div class="col-md-3"><label class="form-label small mb-1">Tanggal SK</label><input type="date" name="tgl_sk" value="{{ $v('tgl_sk') }}" class="form-control"></div>
                    <div class="col-md-5"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Gaji pokok / bulan (Rp)</label><input type="number" data-uang name="gaji_pokok" value="{{ $v('gaji_pokok') }}" class="form-control" min="0"></div>
                    <div class="col-md-4"><label class="form-label small mb-1">Tunjangan transpor / bulan (Rp)</label><input type="number" data-uang name="tunjangan_transpor" value="{{ $v('tunjangan_transpor') }}" class="form-control" min="0"></div>
                @endif
                <div class="col-12"><label class="form-label small mb-1">Catatan</label><input name="catatan" value="{{ $v('catatan') }}" class="form-control" maxlength="255"></div>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                @if ($p->exists)
                    <a href="{{ route('penerimaan.spk', $p) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak SPK</a>
                    @if ($p->dosen())<a href="{{ route('penerimaan.sk', $p) }}" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Cetak SK</a>@endif
                @endif
            </div>
        </form>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        @if ($p->exists)
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-list-check me-1"></i> Orientasi pegawai baru</span>
                    <span class="badge text-bg-{{ $p->status === 'Selesai' ? 'success' : 'primary' }}">{{ $p->persen() }}%</span></div>
                <ul class="list-group list-group-flush small">
                    @foreach ($p->daftarLangkah() as $k => $l)
                        @php($s = $p->selesai($k))
                        <li class="list-group-item d-flex gap-2 align-items-start">
                            <form method="post" action="{{ route('penerimaan.langkah', [$p, $k]) }}">@csrf
                                <button class="btn btn-sm {{ $s ? 'btn-success' : 'btn-outline-secondary' }} py-0 px-1" title="{{ $s ? 'Batalkan' : 'Tandai selesai' }}"><i class="bi bi-{{ $s ? 'check-lg' : 'square' }}"></i></button></form>
                            <div><div class="{{ $s ? 'text-decoration-line-through text-muted' : '' }}">{{ $l[0] }}</div>
                                <small class="text-muted">{{ $l[1] }}@if ($s) · {{ $s['oleh'] }}, {{ \Carbon\Carbon::parse($s['pada'])->translatedFormat('d M Y') }}@endif</small>
                                @if ($k === 'riwayat')<div class="text-muted" style="font-size:.75rem">Saat dicentang, "Basic training pegawai baru" otomatis dicatat di riwayat training pegawai.</div>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-person-badge me-1"></i> Akun pegawai</div>
                <div class="card-body small">
                    @if ($p->staff)
                        Tertaut ke <a href="{{ route('staff.show', $p->staff) }}"><strong>{{ $p->staff->nama }}</strong></a> {{ $p->staff->nip ? "(NIP {$p->staff->nip})" : '' }}
                        <form method="post" action="{{ route('penerimaan.tautkan', $p) }}" class="d-inline">@csrf<input type="hidden" name="staff_id" value="">
                            <button class="btn btn-link btn-sm text-danger p-0 ms-2" onclick="return confirm('Lepas tautan akun?')">lepas</button></form>
                    @else
                        <p class="mb-2">Data pegawai dibuat di eUniversity, lalu disinkronkan ke HRD. Setelah muncul, pilih akunnya di sini.</p>
                        <form method="post" action="{{ route('penerimaan.tautkan', $p) }}" class="d-flex gap-2">@csrf
                            <select name="staff_id" class="form-select form-select-sm" required><option value="">Pilih pegawai (terbaru di atas)</option>
                                @foreach ($staffPilihan as $s)<option value="{{ $s->id }}" @selected(mb_strtolower($s->nama) === mb_strtolower($pl->nama))>{{ $s->nama }}{{ $s->nip ? " · {$s->nip}" : '' }}{{ $s->divisi ? " · {$s->divisi}" : '' }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-primary">Tautkan</button>
                        </form>
                    @endif
                </div>
            </div>
        @else
            <div class="alert alert-warning small">Simpan data SPK dulu untuk membuka checklist orientasi.</div>
        @endif
    </div>
</div>
<script>
    (function () {
        const h = document.getElementById('hubungan'), k = document.getElementById('kolomSelesai');
        const atur = () => k.style.visibility = h.value === 'tetap' ? 'hidden' : 'visible';
        h.addEventListener('change', atur); atur();
    })();
</script>
@endsection
