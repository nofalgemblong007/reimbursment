<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — Klaimku PT Pukka Indonusa</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6FA] text-[#151923] min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center space-y-4">
        <div class="w-14 h-14 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center mx-auto text-2xl">
            <i class="bi bi-shield-x"></i>
        </div>
        <div class="text-xs font-extrabold uppercase tracking-wider text-red-600">Error 403</div>
        <h1 class="text-xl font-extrabold text-[#151923]">Akses Portal Ditolak</h1>
        <p class="text-sm text-slate-600">{{ $exception?->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau portal ini.' }}</p>
        <div class="pt-2 flex justify-center gap-2">
            @auth
                <a href="{{ auth()->user()->dashboardRoute() }}" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                    Kembali ke Portal Saya
                </a>
            @else
                <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                    Ke Halaman Login
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
