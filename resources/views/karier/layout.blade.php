<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Karier ITB PalComTech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .hero { background: linear-gradient(135deg, #0d6efd, #6f42c1); color: #fff; }
        .card { border: 0; box-shadow: 0 1px 3px rgba(0,0,0,.08); border-radius: .75rem; }
        .lowongan:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,.1); transition: .15s; }
        .langkah { counter-reset: l; } .langkah li { list-style: none; position: relative; padding-left: 2.2rem; margin-bottom: .6rem; }
        .langkah li::before { counter-increment: l; content: counter(l); position: absolute; left: 0; top: 0; width: 1.6rem; height: 1.6rem; border-radius: 50%;
            background: #e7f1ff; color: #0d6efd; font-weight: 600; font-size: .8rem; display: flex; align-items: center; justify-content: center; }
        .langkah li.selesai::before { background: #198754; color: #fff; content: '✓'; } .langkah li.aktif::before { background: #0d6efd; color: #fff; }
        .langkah li.gagal::before { background: #dc3545; color: #fff; content: '✕'; }
    </style>
</head>
<body>
<nav class="navbar bg-white border-bottom">
    <div class="container">
        <a href="{{ route('karier.index') }}" class="navbar-brand d-flex align-items-center gap-2"><img src="{{ asset('logo-pct1.png') }}" height="32" alt=""> <span class="fw-semibold">Karier ITB PalComTech</span></a>
        <a href="{{ route('karier.status') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-search me-1"></i>Cek Status Lamaran</a>
    </div>
</nav>
@yield('hero')
<main class="container py-4">
    @if (session('ok'))<div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>{{ session('ok') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}@if ($errors->count() > 1)<ul class="mb-0 small mt-1">@foreach (array_slice($errors->all(), 1) as $e)<li>{{ $e }}</li>@endforeach</ul>@endif</div>@endif
    @yield('content')
</main>
<footer class="text-center text-muted small py-4">© {{ date('Y') }} Institut Teknologi dan Bisnis PalComTech</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
