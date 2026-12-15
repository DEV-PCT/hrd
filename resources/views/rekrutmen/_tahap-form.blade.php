{{-- Form tahap seleksi. $t = TahapSeleksi/LowonganTahap (baru bila !exists), $milik = 'jalur'|'lowongan', $indukId --}}
<form method="post" action="{{ $t->exists ? route('rekrutmen.tahap.ubah', [$milik, $t->id]) : route('rekrutmen.tahap.tambah', [$milik, $indukId]) }}" class="row g-2 align-items-end small">
    @csrf
    @if ($t->exists) @method('PUT') @endif
    <div class="col-md-1"><label class="form-label mb-0 small">Urut</label><input name="urutan" type="number" min="0" value="{{ $t->urutan }}" class="form-control form-control-sm"></div>
    <div class="col-md-3"><label class="form-label mb-0 small">Nama tahap *</label><input name="nama" value="{{ $t->nama }}" class="form-control form-control-sm" required maxlength="100" placeholder="mis. Tes Portofolio"></div>
    <div class="col-md-3"><label class="form-label mb-0 small">Cara menilai</label><select name="jenis_nilai" class="form-select form-select-sm">@foreach (\App\Models\TahapSeleksi::JENIS as $k => $v)<option value="{{ $k }}" @selected(($t->jenis_nilai ?? 'angka') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label mb-0 small">Batas</label><input name="batas_lulus" type="number" step="0.01" min="0" max="100" value="{{ $t->batas_lulus }}" class="form-control form-control-sm" title="Batas lulus (angka/wawancara)"></div>
    <div class="col-md-1"><label class="form-label mb-0 small">Bobot %</label><input name="bobot" type="number" min="0" max="100" value="{{ $t->bobot }}" class="form-control form-control-sm"></div>
    <div class="col-md-2"><label class="form-label mb-0 small">Penilai</label><input name="penilai" value="{{ $t->penilai }}" class="form-control form-control-sm" placeholder="HRD / Kaprodi"></div>
    <div class="col-md-1 d-flex gap-1 align-items-center">
        <div class="form-check mb-1" title="Wajib lulus sebelum lanjut/diusulkan"><input type="checkbox" name="wajib" value="1" class="form-check-input" @checked($t->exists ? $t->wajib : true)><label class="form-check-label small">Wajib</label></div>
    </div>
    <div class="col-12 d-flex gap-1">
        <button class="btn btn-sm btn-primary py-0">{{ $t->exists ? 'Simpan' : 'Tambah tahap' }}</button>
    </div>
</form>
