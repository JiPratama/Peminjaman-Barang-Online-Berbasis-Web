<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | SEPAK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm border-0 p-4 p-md-5 text-center" style="max-width: 460px; border-radius: 16px;">
        <div class="fw-bold mb-2" style="font-size: 56px; color: #264191; line-height: 1;">403</div>
        <h1 class="h4 fw-bold mb-2">Akses Tidak Diizinkan</h1>
        <p class="text-muted small mb-4">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau tindakan ini.' }}
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary px-4" style="background: #264191; border-color: #264191;">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>
