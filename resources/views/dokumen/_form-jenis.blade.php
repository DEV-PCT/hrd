{{-- Form tambah/ubah jenis dokumen. $j = JenisDokumen (baru bila !exists) --}}
<form method="post" action="{{ $j->exists ? route('dokumen.jenis.ubah', $j) : route('dokumen.jenis.simpan') }}" class="row g-2 align-items-end">
    @csrf
    @if ($j->exists) @method('PUT') @endif
    <div class="{{ $j->exists ? 'col-md-4' : 'col-12' }}"><label class="form-label small mb-1">Nama *</label>
        <input name="nama" value="{{ $j->nama }}" class="form-control form-control-sm" required maxlength="100" placeholder="mis. Sertifikat Vaksin"></div>
    <div class="{{ $j->exists ? 'col-md-5' : 'col-12' }}"><label class="form-label small mb-1">Keterangan</label>
        <input name="keterangan" value="{{ $j->keterangan }}" class="form-control form-control-sm" maxlength="255"></div>
    <div class="{{ $j->exists ? 'col-md-1' : 'col-4' }}"><label class="form-label small mb-1">Urut</label>
        <input name="urutan" type="number" min="0" value="{{ $j->urutan }}" class="form-control form-control-sm"></div>
    <div class="col-12 d-flex flex-wrap gap-3 small">
        @foreach (['wajib' => 'Wajib', 'pakai_nomor' => 'Isian nomor', 'pantau_berlaku' => 'Pantau berlaku (ingatkan 2 bln sebelum habis)', 'aktif' => 'Aktif'] as $k => $l)
            <div class="form-check"><input type="checkbox" name="{{ $k }}" value="1" class="form-check-input" id="{{ $k }}{{ $j->id ?? 'baru' }}" @checked($j->$k)>
                <label class="form-check-label" for="{{ $k }}{{ $j->id ?? 'baru' }}">{{ $l }}</label></div>
        @endforeach
    </div>
    <div class="col-12"><button class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1"></i>Simpan</button></div>
</form>
