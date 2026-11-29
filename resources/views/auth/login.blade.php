<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Klaimku PT Pukka Indonusa</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pukka.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F4F6FA] text-[#151923] antialiased min-h-screen flex items-center justify-center p-4 sm:p-6 m-0">
    <main class="w-full max-w-[920px] bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden grid grid-cols-1 lg:grid-cols-12 animate-fade-up">
        <!-- Kolom Kiri (Desktop): Branding PT Pukka Indonusa -->
        <section class="lg:col-span-5 bg-[#123566] text-white p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-3 no-underline">
                    <img src="{{ asset('images/logo-pukka.png') }}" alt="Logo Resmi PT Pukka Indonusa"
                         class="h-11 w-auto rounded-xl bg-white p-1.5 object-contain shadow-xs">
                    <div>
                        <div class="text-lg font-extrabold tracking-tight text-white leading-tight">Klaimku</div>
                        <div class="text-[11px] font-semibold text-blue-200 uppercase tracking-wider">PT Pukka Indonusa</div>
                    </div>
                </a>

                <div class="mt-6 lg:mt-10 space-y-2.5">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight m-0 leading-snug">
                        Sistem Reimbursement &amp; Verifikasi Terpadu
                    </h1>
                    <p class="text-xs sm:text-sm text-blue-100/90 leading-relaxed m-0">
                        Portal pengajuan klaim operasional, persetujuan berjenjang Atasan, serta verifikasi bukti &amp; forensik ELA oleh Finance.
                    </p>
                </div>
            </div>

            <div class="hidden lg:block mt-8 pt-5 border-t border-white/15 space-y-2 text-xs text-blue-100/90">
                <div class="flex items-center gap-2">
                    <i class="bi bi-person-badge text-blue-200"></i>
                    <span><strong>Karyawan:</strong> Masuk menggunakan <strong>NIK</strong></span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="bi bi-shield-lock text-blue-200"></i>
                    <span><strong>Atasan / Finance / Admin / Pengelola:</strong> Gunakan <strong>Username</strong></span>
                </div>
            </div>
        </section>

        <!-- Kolom Kanan: Form Masuk -->
        <section class="lg:col-span-7 p-6 sm:p-8 lg:p-10 flex flex-col justify-center">
            <div class="mb-5">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#155EEF]">Autentikasi Akun</span>
                <h2 class="text-xl font-extrabold text-[#151923] tracking-tight mt-0.5 mb-1">Masuk ke Portal</h2>
                <p class="text-xs text-slate-500 m-0">Masukkan NIK atau Username Anda untuk diarahkan ke portal sesuai peran.</p>
            </div>

            @if(session('status'))
                <div class="mb-4 rounded-xl bg-blue-50 border border-blue-200 px-3.5 py-2.5 text-xs text-[#123566] font-medium flex items-center gap-2" role="status">
                    <i class="bi bi-info-circle-fill text-[#155EEF] shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-800 font-medium flex items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-circle-fill text-red-600 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="space-y-4" id="login-form">
                @csrf

                <div>
                    <label for="identity" class="block text-xs font-bold text-slate-700 mb-1.5">
                        NIK (Karyawan) / Username
                    </label>
                    <input type="text" name="identity" id="identity" value="{{ old('identity') }}" required autofocus autocomplete="username"
                           placeholder="Contoh: PKK001 atau finance.demo"
                           class="w-full h-11 rounded-xl border border-slate-300 bg-[#F4F6FA]/50 focus:bg-white px-3.5 text-sm text-[#151923] placeholder:text-slate-400 focus:border-[#155EEF] focus:outline-none focus:ring-3 focus:ring-[#155EEF]/15 transition-ui">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold text-slate-700 m-0">Password</label>
                        <button type="button" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal"
                                class="text-xs font-semibold text-[#155EEF] hover:text-[#123566] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                            Lupa password?
                        </button>
                    </div>
                    <div class="relative flex items-center">
                        <input type="password" name="password" id="password" required autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full h-11 rounded-xl border border-slate-300 bg-[#F4F6FA]/50 focus:bg-white pl-3.5 pr-11 text-sm text-[#151923] placeholder:text-slate-400 focus:border-[#155EEF] focus:outline-none focus:ring-3 focus:ring-[#155EEF]/15 transition-ui">
                        <button type="button" id="toggle-password" aria-label="Tampilkan atau sembunyikan password"
                                class="absolute right-2 w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 hover:text-[#151923] flex items-center justify-center transition-ui cursor-pointer border-0 bg-transparent">
                            <i class="bi bi-eye text-base" id="toggle-password-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-1">
                    <button type="submit" id="login-submit-btn"
                            class="w-full h-11 rounded-xl bg-[#155EEF] hover:bg-[#123566] active:scale-[0.99] text-white font-bold text-sm shadow-xs transition-ui flex items-center justify-center gap-2 cursor-pointer border-0 disabled:opacity-60 disabled:cursor-not-allowed">
                        <span id="login-btn-text">Masuk</span>
                        <span id="login-btn-spinner" class="hidden spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    </button>
                </div>
            </form>
        </section>
    </main>

    <!-- Lupa Password Modal (Bootstrap 5) -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content rounded-2xl border-0 shadow-xl overflow-hidden">
                <div class="modal-header border-b border-slate-100 px-5 py-3.5">
                    <h5 class="modal-title text-sm font-extrabold text-[#151923] m-0" id="forgotPasswordLabel">Lupa Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body px-5 py-4 text-xs text-slate-600 leading-relaxed space-y-2">
                    <p class="m-0">
                        Untuk mereset password akun Klaimku, silakan hubungi <strong>Pengelola Akun</strong> internal PT Pukka Indonusa dengan menyertakan <strong>Username</strong> atau <strong>NIK</strong> Anda.
                    </p>
                </div>
                <div class="modal-footer border-t border-slate-100 px-5 py-3">
                    <button type="button" class="px-4 py-2 rounded-xl bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer" data-bs-dismiss="modal">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const passwordInput = document.getElementById('password');
            const togglePasswordBtn = document.getElementById('toggle-password');
            const togglePasswordIcon = document.getElementById('toggle-password-icon');
            const loginForm = document.getElementById('login-form');
            const submitBtn = document.getElementById('login-submit-btn');
            const btnText = document.getElementById('login-btn-text');
            const btnSpinner = document.getElementById('login-btn-spinner');

            const resetSubmitState = () => {
                submitBtn.disabled = false;
                btnText.textContent = 'Masuk';
                btnSpinner.classList.add('hidden');
            };

            window.addEventListener('pageshow', resetSubmitState);

            togglePasswordBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const isPwd = passwordInput.type === 'password';
                passwordInput.type = isPwd ? 'text' : 'password';
                togglePasswordIcon.className = isPwd ? 'bi bi-eye-slash text-base' : 'bi bi-eye text-base';
            });

            loginForm.addEventListener('submit', () => {
                if (submitBtn.disabled) return false;
                submitBtn.disabled = true;
                btnText.textContent = 'Memproses...';
                btnSpinner.classList.remove('hidden');
            });
        });
    </script>
</body>
</html>
