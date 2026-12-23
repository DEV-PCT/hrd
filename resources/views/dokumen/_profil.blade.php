{{-- Kartu Dokumen Pribadi di profil pegawai. $staff. Dokumen per orang (NIP), sama di semua akunnya.
     Hanya HRD & pemiliknya yang melihat halaman profil ini (StaffController::show). --}}
@php($jenisDok = \App\Models\JenisDokumen::aktif()->get())
@php($dokumen = $staff->nip ? \App\Models\DokumenPegawai::with('jenis')->where('nip', $staff->nip)->latest('id')->get()->groupBy('jenis_dokumen_id') : collect())
@php($wajib = $jenisDok->where('wajib', true))
@php($lengkap = $wajib->filter(fn ($j) => isset($dokumen[$j->id]))->count())
<div class="card mb-3" id="dokumen">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-folder2-open me-1"></i> Dokumen Pribadi
            @if ($wajib->isNotEmpty())<span class="badge rounded-pill ms-1 {{ $lengkap === $wajib->count() ? 'text-bg-success' : 'text-bg-warning' }}">{{ $lengkap }}/{{ $wajib->count() }} wajib</span>@endif</span>
        @if ($staff->nip)<button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalDokumen"><i class="bi bi-upload me-1"></i>Unggah</button>@endif
    </div>
    @unless ($staff->nip)
        <div class="card-body text-muted small">Pegawai ini belum punya NIP, dokumen belum bisa disimpan.</div>
    @else
    <div class="list-group list-group-flush">
        @foreach ($jenisDok as $j)
            @php($isi = $dokumen[$j->id] ?? collect())
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <span class="fw-medium">
                        <i class="bi {{ $isi->isNotEmpty() ? 'bi-check-circle-fill text-success' : ($j->wajib ? 'bi-exclamation-circle text-warning' : 'bi-circle text-muted') }} me-1"></i>{{ $j->nama }}
                        @if ($j->wajib)<small class="text-danger">*</small>@endif
                    </span>
                    @if ($isi->isEmpty())<small class="text-muted">belum ada</small>@endif
                </div>
                @foreach ($isi as $d)
                    @php($st = $d->statusBerlaku())
                    <div class="d-flex flex-wrap align-items-center gap-2 small mt-1 ms-4 {{ $loop->first ? '' : 'opacity-50' }}">
                        <a href="{{ route('dokumen.unduh', $d) }}" target="_blank" class="text-truncate" style="max-width:220px" title="{{ $d->nama_berkas }}"><i class="bi bi-file-earmark me-1"></i>{{ $d->nama_berkas }}</a>
                        @if ($d->nomor)<span class="text-muted">No. {{ $d->nomor }}</span>@endif
                        @if ($d->berlaku_sampai)
                            <span class="badge text-bg-{{ ['habis' => 'danger', 'segera' => 'warning', 'berlaku' => 'light'][$st] }} {{ $st === 'berlaku' ? 'border' : '' }}">
                                {{ $st === 'habis' ? 'Habis' : 's.d.' }} {{ $d->berlaku_sampai->translatedFormat('d M Y') }}</span>
                        @elseif ($d->tanpaBatas())
                            <span class="badge text-bg-light border">Tanpa batas waktu</span>
                        @endif
                        @if (!$loop->first)<span class="text-muted">(lama)</span>@endif
                        @can('admin')
                            <form method="post" action="{{ route('dokumen.hapus', $d) }}" class="ms-auto" onsubmit="return confirm('Hapus dokumen {{ addslashes($d->jenis->nama) }} ini?')">
                                @csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0" title="Hapus"><i class="bi bi-trash"></i></button></form>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    @endunless
</div>

@if ($staff->nip)
<div class="modal fade" id="modalDokumen" tabindex="-1">
    <div class="modal-dialog"><form method="post" action="{{ route('staff.dokumen.simpan', $staff) }}" enctype="multipart/form-data" class="modal-content">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Unggah Dokumen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Jenis dokumen *</label>
                <select name="jenis_dokumen_id" class="form-select" required onchange="aturIsianDokumen(this)">
                    <option value="">Pilih…</option>
                    @foreach ($jenisDok as $j)<option value="{{ $j->id }}" data-nomor="{{ (int) $j->pakai_nomor }}" data-pantau="{{ (int) $j->pantau_berlaku }}">{{ $j->nama }}</option>@endforeach
                </select></div>
            <div class="mb-3"><label class="form-label">Berkas * <small class="text-muted">PDF/JPG/PNG/DOC, maks. 10 MB</small></label>
                <input type="file" name="berkas" class="form-control" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"></div>
            <div class="mb-3 d-none" data-isian="nomor"><label class="form-label">Nomor dokumen</label>
                <input name="nomor" class="form-control" maxlength="100" placeholder="NIK / NPWP / No. SK / No. BPJS"></div>
            <div class="row g-2 mb-3 d-none" data-isian="pantau">
                <div class="col-6"><label class="form-label">Berlaku mulai</label><input type="date" name="berlaku_mulai" class="form-control"></div>
                <div class="col-6"><label class="form-label">Berlaku sampai <span data-tanda-sampai>*</span></label><input type="date" name="berlaku_sampai" class="form-control"></div>
                <div class="col-12"><div class="form-check">
                    <input type="checkbox" class="form-check-input" name="tanpa_batas" value="1" id="dokTanpaBatas" onchange="aturBatasDokumen(this.closest('.modal'))">
                    <label class="form-check-label" for="dokTanpaBatas">Tanpa batas waktu (PKWTT / pegawai tetap)</label></div></div>
                <div class="col-12 form-text" data-info-sampai>Diingatkan di dashboard 2 bulan sebelum tanggal ini.</div>
            </div>
            <div><label class="form-label">Catatan</label><input name="catatan" class="form-control" maxlength="255"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Unggah</button></div>
    </form></div>
</div>
<script>
    function aturIsianDokumen(sel) {
        const o = sel.selectedOptions[0], m = sel.closest('.modal');
        m.querySelector('[data-isian=nomor]').classList.toggle('d-none', o?.dataset.nomor !== '1');
        const pantau = o?.dataset.pantau === '1';
        m.querySelector('[data-isian=pantau]').classList.toggle('d-none', !pantau);
        if (!pantau) m.querySelector('[name=tanpa_batas]').checked = false;
        aturBatasDokumen(m);
    }
    // PKWTT tidak punya tanggal akhir: isian "Berlaku sampai" dikosongkan & dikunci
    function aturBatasDokumen(m) {
        const pantau = m.querySelector('[name=jenis_dokumen_id]').selectedOptions[0]?.dataset.pantau === '1';
        const bebas = m.querySelector('[name=tanpa_batas]').checked, sampai = m.querySelector('[name=berlaku_sampai]');
        if (bebas) sampai.value = '';
        sampai.disabled = bebas;
        sampai.required = pantau && !bebas;
        m.querySelector('[data-tanda-sampai]').classList.toggle('d-none', bebas);
        m.querySelector('[data-info-sampai]').classList.toggle('d-none', bebas);
    }
</script>
@endif
