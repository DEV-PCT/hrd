{{-- Langkah proses gaji: $langkah = 1..4 (langkah aktif); $periode opsional untuk tautan ke langkah 3/4 --}}
@php
    $daftar = [
        1 => ['calendar3', 'Pilih periode', 'Bulan & hari kerja'],
        2 => ['mortarboard', 'Honor mengajar', 'Cek & ubah honor dosen'],
        3 => ['calculator', 'Periksa slip', 'Koreksi per pegawai'],
        4 => ['lock', 'Kunci & terbitkan', 'Slip tampil ke pegawai'],
    ];
@endphp
<div class="card mb-3">
    <div class="card-body py-3">
        <div class="d-flex align-items-start langkah-gaji">
            @foreach ($daftar as $n => [$ikon, $judul, $ket])
                @php($status = $n < $langkah ? 'selesai' : ($n === $langkah ? 'aktif' : 'nanti'))
                <div class="text-center flex-fill position-relative px-1">
                    @if (!$loop->first)<div class="garis {{ $n <= $langkah ? 'isi' : '' }}"></div>@endif
                    <div class="bulat {{ $status }} mx-auto">
                        @if ($status === 'selesai')<i class="bi bi-check-lg"></i>@else<i class="bi bi-{{ $ikon }}"></i>@endif
                    </div>
                    <div class="small fw-semibold mt-2 {{ $status === 'nanti' ? 'text-muted' : '' }}">{{ $n }}. {{ $judul }}</div>
                    <div class="text-muted d-none d-md-block" style="font-size:.75rem">{{ $ket }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@include('gaji._langkah-gaya')
