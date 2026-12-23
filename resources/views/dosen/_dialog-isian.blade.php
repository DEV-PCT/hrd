{{-- Dialog tambah/ubah isian rapor dosen (HRD). Tombol: [data-isian-baru=jenis] atau [data-isian=json]. Parameter: $iDosen --}}
@php($C = \App\Models\CapaianDosen::class)
{{-- Dialog tambah/ubah isian rapor; dibuka dari tombol di tiap segmen --}}
<div class="modal fade" id="dialogIsian" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg">
    <form method="post" action="{{ route('dashboard.dosen.rapor.simpan', $iDosen) }}" class="modal-content" data-baru="{{ route('dashboard.dosen.rapor.simpan', $iDosen) }}" data-ubah="{{ url('dashboard/dosen/capaian') }}">
        @csrf <input type="hidden" name="_method" value="POST">
        <div class="modal-header"><h6 class="modal-title mb-0">Tambah isian rapor</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-2 small">
            <div class="col-md-4"><label class="form-label mb-0">Jenis</label><select name="jenis" class="form-select form-select-sm">@foreach (Gate::allows('admin') ? $C::JENIS : $C::jenisPemilik() as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-8"><label class="form-label mb-0">Judul / rencana *</label><input name="judul" class="form-control form-control-sm" required></div>
            <div class="col-md-4"><label class="form-label mb-0" data-label-tahun>Tanggal</label><input name="tahun" class="form-control form-control-sm" maxlength="40"></div>
            <div class="col-md-3"><label class="form-label mb-0">Bulan</label><select name="bulan" class="form-select form-select-sm"><option value="">–</option>@foreach ($C::BULAN as $n => $b)<option value="{{ $n }}">{{ $b }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label mb-0">Penyelenggara / penerbit</label><input name="sumber" class="form-control form-control-sm"></div>
            <div class="col-12 text-muted" data-info-tahun>Tulis tanggal lengkap, atau cukup tahun lalu pilih bulannya. Ini yang tampil di sebelah kiri daftar.</div>
            <div class="col-md-6"><label class="form-label mb-0">Status / peringkat / jenis</label><input name="status" class="form-control form-control-sm" placeholder="mis. Sinta 2, HKI, Tercapai"></div>
            <div class="col-md-6"><label class="form-label mb-0">Tautan</label><input name="link" type="url" class="form-control form-control-sm" placeholder="https://"></div>
            <div class="col-12"><label class="form-label mb-0">Keterangan</label><input name="keterangan" class="form-control form-control-sm"></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-sm btn-primary">Simpan</button></div>
    </form>
</div></div>
<script>
(() => {
    const el = document.getElementById('dialogIsian'), f = el.querySelector('form'), judul = el.querySelector('.modal-title');
    // Roadmap hanya tahun (4 angka); jenis lain boleh tanggal lengkap
    const aturTahun = (baru) => {
        const roadmap = f.elements.jenis.value === 'roadmap', t = f.elements.tahun;
        t.required = roadmap || baru;
        t.placeholder = roadmap ? 'mis. {{ now()->year + 1 }}' : 'mis. 22-23 Desember {{ now()->year }}';
        roadmap ? t.setAttribute('pattern', '\\d{4}') : t.removeAttribute('pattern');
        t.title = roadmap ? 'Tahun 4 angka' : '';
        el.querySelector('[data-label-tahun]').textContent = (roadmap ? 'Tahun' : 'Tanggal') + (t.required ? ' *' : '');
        el.querySelector('[data-info-tahun]').classList.toggle('d-none', roadmap);
    };
    f.elements.jenis.addEventListener('change', () => aturTahun(f.elements._method.value === 'POST'));
    const buka = (x, baru) => {
        f.reset();
        ['jenis', 'judul', 'tahun', 'bulan', 'sumber', 'status', 'keterangan', 'link'].forEach(k => { if (x[k] != null) f.elements[k].value = x[k]; });
        f.action = baru ? f.dataset.baru : f.dataset.ubah + '/' + x.id + '/ubah';
        f.elements._method.value = baru ? 'POST' : 'PUT';
        aturTahun(baru);
        judul.textContent = (baru ? 'Tambah ' : 'Ubah ') + f.elements.jenis.selectedOptions[0].text;
        bootstrap.Modal.getOrCreateInstance(el).show();
    };
    // Pasang di #halaman (bukan document): elemen ini diganti hrd.js saat pindah halaman, jadi listener & dialog lama ikut hilang
    document.getElementById('halaman').addEventListener('click', e => {
        const t = e.target.closest('button[data-isian-baru],button[data-isian]');
        if (!t) return;
        t.dataset.isianBaru ? buka({ jenis: t.dataset.isianBaru }, true) : buka(JSON.parse(t.dataset.isian), false);
    });
})();
</script>
