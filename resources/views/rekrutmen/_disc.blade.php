{{-- Chip profil DISC: $disc (mis. "DI") --}}
@if ($disc)
    @foreach (str_split($disc) as $h)<span class="badge rounded-pill me-1" style="background:{{ ['D' => '#dc3545', 'I' => '#f0ad00', 'S' => '#198754', 'C' => '#0d6efd'][$h] ?? '#6c757d' }}">{{ $h }}</span>@endforeach
@endif
