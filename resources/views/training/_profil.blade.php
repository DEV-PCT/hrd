{{-- Kartu Riwayat Training di profil pegawai ($staff). Per orang (NIP). Pegawai menambah sendiri → menunggu verifikasi HRD. --}}
@php($trainings = $staff->nip ? \App\Models\RiwayatTraining::where('nip', $staff->nip)->orderByDesc('tgl_mulai')->get() : collect())
@php($adminTr = Gate::allows('admin'))
@php($jamTr = (int) $trainings->where('status', 'Disetujui')->sum('jam'))
<div class="card" id="training">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-award me-1"></i> Riwayat Training
            @if ($trainings->isNotEmpty())<small class="text-muted fw-normal">· {{ $trainings->where('status', 'Disetujui')->count() }} disetujui{{ $jamTr ? ', ' . $jamTr . ' jam' : '' }}</small>@endif</span>
        @if ($staff->nip)<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTraining" onclick="isiTraining(null)"><i class="bi bi-plus-lg me-1"></i>Tambah</button>@endif
    </div>
    <div class="list-group list-group-flush">
        @forelse ($trainings as $t)
            @php($bisaUbah = $adminTr || $t->status !== 'Disetujui')
            <div class="list-group-item">
                <div class="d-flex justify-content-between gap-2">
                    <div>
                        <div class="fw-medium">{{ $t->nama }}</div>
                        <small class="text-muted">{{ $t->jenis }}@if ($t->penyelenggara) · {{ $t->penyelenggara }}@endif @if ($t->tingkat) · {{ $t->tingkat }}@endif</small>
                        <div class="small text-muted">
                            {{ $t->tgl_mulai->translatedFormat('d M Y') }}@if ($t->tgl_selesai && !$t->tgl_selesai->eq($t->tgl_mulai)) – {{ $t->tgl_selesai->translatedFormat('d M Y') }}@endif
                            @if ($t->jam) · {{ $t->jam }} jam @endif
                            @if ($t->berkas) · <a href="{{ route('training.berkas', $t) }}" target="_blank"><i class="bi bi-file-earmark-check"></i> Sertifikat</a>@endif
                            @if ($t->berlaku_sampai) · <span class="{{ $t->berlaku_sampai->isPast() ? 'text-danger' : '' }}">berlaku s.d. {{ $t->berlaku_sampai->translatedFormat('d M Y') }}</span>@endif
                        </div>
                        @if ($t->status === 'Ditolak' && $t->catatan_hrd)<div class="small text-danger mt-1"><i class="bi bi-chat-left-text me-1"></i>HRD: {{ $t->catatan_hrd }}</div>@endif
                    </div>
                    <div class="text-end text-nowrap">
                        <span class="badge text-bg-{{ \App\Models\RiwayatTraining::WARNA[$t->status] }}">{{ $t->status === 'Menunggu' ? 'Menunggu verifikasi' : $t->status }}</span>
                        <div class="mt-1">
                            @if ($adminTr && $t->status === 'Menunggu')
                                <form method="post" action="{{ route('training.verifikasi', $t) }}" class="d-inline">@csrf<input type="hidden" name="aksi" value="setujui">
                                    <button class="btn btn-sm btn-success py-0" title="Setujui"><i class="bi bi-check-lg"></i></button></form>
                            @endif
                            @if ($bisaUbah)
                                <button type="button" class="btn btn-sm btn-link p-0 ms-1" title="Ubah" data-bs-toggle="modal" data-bs-target="#modalTraining"
                                    data-training="{{ json_encode($t->only(['id', 'nama', 'jenis', 'penyelenggara', 'tingkat', 'jam', 'pembiayaan', 'nomor_sertifikat']) + ['tgl_mulai' => $t->tgl_mulai?->toDateString(), 'tgl_selesai' => $t->tgl_selesai?->toDateString(), 'berlaku_sampai' => $t->berlaku_sampai?->toDateString()]) }}"
                                    onclick="isiTraining(JSON.parse(this.dataset.training))"><i class="bi bi-pencil"></i></button>
                                <form method="post" action="{{ route('training.hapus', $t) }}" class="d-inline" onsubmit="return confirm('Hapus training ini?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0 ms-1" title="Hapus"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="list-group-item text-muted small">Belum ada riwayat training. Klik <strong>Tambah</strong> untuk mengisi pelatihan, seminar, workshop, atau sertifikasi yang pernah diikuti.</div>
        @endforelse
    </div>
    @unless ($adminTr)<div class="card-footer small text-muted">Data yang ditambahkan diverifikasi HRD dulu. Setelah disetujui, data terkunci; hubungi HRD bila perlu diubah.</div>@endunless
</div>

@if ($staff->nip)
<div class="modal fade" id="modalTraining" tabindex="-1">
    <div class="modal-dialog modal-lg"><form method="post" action="{{ route('staff.training.simpan', $staff) }}" enctype="multipart/form-data" class="modal-content" id="formTraining" data-baru="{{ route('staff.training.simpan', $staff) }}" data-ubah="{{ url('training') }}">
        @csrf <input type="hidden" name="_method" value="POST">
        <div class="modal-header"><h5 class="modal-title">Riwayat Training</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-2">
            <div class="col-md-8"><label class="form-label">Nama training *</label><input name="nama" class="form-control" required maxlength="200" placeholder="mis. Pelatihan Applied Approach (AA)"></div>
            <div class="col-md-4"><label class="form-label">Jenis *</label><select name="jenis" class="form-select" required>@foreach (\App\Models\RiwayatTraining::JENIS as $j)<option>{{ $j }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label">Penyelenggara</label><input name="penyelenggara" class="form-control" maxlength="150"></div>
            <div class="col-md-4"><label class="form-label">Tingkat</label><select name="tingkat" class="form-select"><option value="">-</option>@foreach (\App\Models\RiwayatTraining::TINGKAT as $j)<option>{{ $j }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Tanggal mulai *</label><input type="date" name="tgl_mulai" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">Tanggal selesai</label><input type="date" name="tgl_selesai" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Jumlah jam</label><input type="number" name="jam" min="1" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Pembiayaan</label><select name="pembiayaan" class="form-select"><option value="">-</option>@foreach (\App\Models\RiwayatTraining::PEMBIAYAAN as $j)<option>{{ $j }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">No. sertifikat</label><input name="nomor_sertifikat" class="form-control" maxlength="100"></div>
            <div class="col-md-4"><label class="form-label">Sertifikat berlaku s.d.</label><input type="date" name="berlaku_sampai" class="form-control"></div>
            <div class="col-12"><label class="form-label">Sertifikat / bukti <small class="text-muted">PDF/JPG/PNG, maks. 10 MB<span data-ket-berkas class="d-none"> · kosongkan bila tidak diganti</span></small></label>
                <input type="file" name="berkas" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp"></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
    </form></div>
</div>
<script>
    // Modal dipakai untuk tambah (t = null) dan ubah (t = data training)
    function isiTraining(t) {
        const f = document.getElementById('formTraining');
        f.reset();
        f.action = t ? f.dataset.ubah + '/' + t.id : f.dataset.baru;
        f.querySelector('[name=_method]').value = t ? 'PUT' : 'POST';
        f.querySelector('[data-ket-berkas]').classList.toggle('d-none', !t);
        if (t) for (const [k, v] of Object.entries(t)) { const el = f.querySelector(`[name=${k}]`); if (el && el.type !== 'file') el.value = v ?? ''; }
    }
</script>
@endif
