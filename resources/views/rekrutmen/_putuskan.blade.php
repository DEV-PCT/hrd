{{-- Form keputusan Rektor untuk pelamar $p (status Diusulkan) --}}
<form method="post" action="{{ route('rekrutmen.pelamar.putuskan', $p) }}" class="card border-warning">@csrf
    <div class="card-header bg-warning-subtle"><i class="bi bi-person-check me-1"></i> Keputusan Rektor</div>
    <div class="card-body d-flex flex-column gap-2">
        <input name="catatan" class="form-control form-control-sm" placeholder="Catatan (opsional)">
        <div class="d-flex gap-2">
            <button name="keputusan" value="terima" class="btn btn-sm btn-success flex-fill" onclick="return confirm('Terima {{ addslashes($p->nama) }}? Email pemberitahuan dikirim ke pelamar.')"><i class="bi bi-check-lg me-1"></i>Terima</button>
            <button name="keputusan" value="tolak" class="btn btn-sm btn-outline-danger flex-fill" onclick="return confirm('Tolak {{ addslashes($p->nama) }}?')"><i class="bi bi-x-lg me-1"></i>Tolak</button>
        </div>
    </div>
</form>
