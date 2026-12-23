{{-- Tab Kelengkapan Data: siapa yang sudah / belum mengisi dokumen wajib & riwayat pendidikan --}}
@php
    $S = \App\Support\Kelengkapan::STATUS;
    $gaya = ['lengkap' => 'success', 'sebagian' => 'warning', 'belum' => 'danger'];
    $ikon = ['lengkap' => 'check-circle', 'sebagian' => 'hourglass-split', 'belum' => 'x-circle'];
@endphp
@include('_kartu-angka', ['kolom' => 'row-cols-1 row-cols-md-3', 'kartu' => collect($S)->map(fn ($l, $k) => [
    $l, (int) ($jumlah[$k] ?? 0), $ikon[$k], $url(['isi' => $k]), 'dari ' . $jumlah->sum() . ' pegawai aktif', $gaya[$k]])->values()->all()])

<div class="card">
    <form class="bar-filter">
        <input type="hidden" name="tab" value="kelengkapan">
        <select name="isi" class="form-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach ($S as $k => $l)<option value="{{ $k }}" @selected($isi === $k)>{{ $l }}</option>@endforeach
        </select>
        <select name="kelompok" class="form-select" onchange="this.form.submit()">
            <option value="">Semua kelompok</option>
            @foreach ($daftarKelompok as $k)<option @selected($k === $kelompok)>{{ $k }}</option>@endforeach
        </select>
        @if ($baris->isNotEmpty())
        <button type="button" class="btn btn-outline-primary" onclick="salinKelengkapan(this)"><i class="bi bi-clipboard me-1"></i>Salin daftar</button>
        @endif
        <span class="info">{{ $baris->count() }} orang</span>
    </form>
    <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Pegawai</th><th>Status</th><th>Terisi</th><th>Yang belum diisi</th><th>Login terakhir</th></tr></thead>
        <tbody>
        @forelse ($baris as $o)
            <tr>
                <td>@can('admin')<a href="{{ route('staff.show', $o->id) }}#dokumen" class="fw-medium">{{ $o->nama }}</a>@else<span class="fw-medium">{{ $o->nama }}</span>@endcan
                    <br><small class="text-muted">{{ $o->nip }} · {{ $o->kelompok }}</small></td>
                <td><span class="badge text-bg-{{ $gaya[$o->data->status] }}">{{ $S[$o->data->status] }}</span></td>
                <td class="text-nowrap">{{ $o->data->isi }} dari {{ $o->data->total }}</td>
                <td class="small text-muted">{{ $o->data->status === 'belum' ? 'Semuanya' : (implode(', ', $o->data->kurang) ?: '-') }}</td>
                <td class="small text-nowrap">@if ($o->data->login){{ $o->data->login->translatedFormat('d M Y H:i') }}@else<span class="text-muted">Belum pernah</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pegawai dengan filter ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="card-footer small text-muted">Yang dihitung: dokumen bertanda wajib di Jenis Dokumen dan riwayat pendidikan. Biodata tidak dihitung karena sudah terisi dari eUniversity.</div>
</div>
<textarea id="teksKelengkapan" class="d-none" readonly>{{ $teks }}</textarea>
<script>
    function salinKelengkapan(tombol) {
        const teks = document.getElementById('teksKelengkapan').value;
        navigator.clipboard.writeText(teks)
            .then(() => HRD.toast('Daftar disalin, tinggal ditempel di chat.', 'success'))
            .catch(() => HRD.toast('Daftar gagal disalin.'));
    }
</script>
