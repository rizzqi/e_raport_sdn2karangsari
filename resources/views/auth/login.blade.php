<!DOCTYPE html>
<html lang="id" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - E-Rapor SD Negeri 2 Karangsari</title>

    @php
        try {
            $sekolah = $sekolah ?? (\Illuminate\Support\Facades\Schema::hasTable('sekolah') ? \App\Models\Sekolah::first() : null);
            $tahunAktif = $tahunAktif ?? (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran') ? \App\Models\TahunAjaran::aktif()->first() : null);
        } catch (\Throwable $e) {
            $sekolah = null;
            $tahunAktif = null;
        }
        $logoUrl = null;
        if (file_exists(public_path('images/logo-sdn2.png'))) {
            $logoUrl = asset('images/logo-sdn2.png');
        } elseif (file_exists(public_path('images/logo-sdn2.jpg'))) {
            $logoUrl = asset('images/logo-sdn2.jpg');
        } elseif ($sekolah && $sekolah->logo_kanan && file_exists(public_path('storage/' . $sekolah->logo_kanan))) {
            $logoUrl = asset('storage/' . $sekolah->logo_kanan);
        } elseif ($sekolah && $sekolah->logo && file_exists(public_path('storage/' . $sekolah->logo))) {
            $logoUrl = asset('storage/' . $sekolah->logo);
        }

        $namaSekolah = ($sekolah && trim((string) $sekolah->nama) !== '')
            ? \Illuminate\Support\Str::title(strtolower(trim((string) $sekolah->nama)))
            : 'SD Negeri 2 Karangsari';
        $namaSekolah = preg_replace('/\bSd\b/', 'SD', $namaSekolah);
        $alamatSekolah = ($sekolah && trim((string) $sekolah->alamat) !== '')
            ? trim((string) $sekolah->alamat)
            : 'Jl. Panjatan No. 45 Karangsari, Kec. Sempu, Kab. Banyuwangi, Jawa Timur';
        $hasLoginError = isset($errors) && $errors->any();
        $hasOldEmail = old('email') !== null && old('email') !== '';
    @endphp

    @if($logoUrl)
        <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    @endif

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen w-full overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased selection:bg-amber-300 selection:text-slate-950">

    {{-- Floating Toast Notification (Pojok Kanan Atas — Progress Bar, Auto-Dismiss, Pause saat Hover) --}}
    @php
        $loginToasts = [];
        if (session('success')) {
            $sMsg = (string) session('success');
            $isLogoutMsg = (bool) preg_match('/keluar|logout/i', $sMsg);
            $loginToasts[] = [
                'type' => 'success',
                'role' => 'status',
                'duration' => 5500,
                'title' => $isLogoutMsg ? 'Berhasil Keluar' : 'Berhasil',
                'message' => $sMsg,
                'icon' => $isLogoutMsg ? 'fa-arrow-right-from-bracket' : 'fa-circle-check',
                'border' => 'border-emerald-200',
                'iconBg' => 'bg-emerald-100 text-emerald-700',
                'titleCls' => 'text-slate-900',
                'bar' => 'bg-emerald-500',
            ];
        }
        if (session('info')) {
            $loginToasts[] = [
                'type' => 'info',
                'role' => 'status',
                'duration' => 5500,
                'title' => 'Informasi',
                'message' => (string) session('info'),
                'icon' => 'fa-circle-info',
                'border' => 'border-blue-200',
                'iconBg' => 'bg-blue-100 text-blue-600',
                'titleCls' => 'text-blue-900',
                'bar' => 'bg-blue-500',
            ];
        }
        if (session('warning')) {
            $loginToasts[] = [
                'type' => 'warning',
                'role' => 'alert',
                'duration' => 7500,
                'title' => 'Peringatan',
                'message' => (string) session('warning'),
                'icon' => 'fa-triangle-exclamation',
                'border' => 'border-amber-200',
                'iconBg' => 'bg-amber-100 text-amber-600',
                'titleCls' => 'text-amber-900',
                'bar' => 'bg-amber-500',
            ];
        }
        if (session('error')) {
            $loginToasts[] = [
                'type' => 'error',
                'role' => 'alert',
                'duration' => 7500,
                'title' => 'Terjadi Kesalahan',
                'message' => (string) session('error'),
                'icon' => 'fa-circle-xmark',
                'border' => 'border-rose-200',
                'iconBg' => 'bg-rose-100 text-rose-600',
                'titleCls' => 'text-rose-900',
                'bar' => 'bg-rose-500',
            ];
        }
    @endphp

    @if(count($loginToasts) > 0)
        <div id="loginToastContainer" class="fixed top-5 left-4 right-4 sm:left-auto sm:right-6 z-50 flex flex-col gap-3 sm:max-w-sm sm:w-full pointer-events-none">
            @foreach($loginToasts as $toast)
                <div role="{{ $toast['role'] }}"
                     data-auto-dismiss="{{ $toast['duration'] }}"
                     class="pointer-events-auto bg-white rounded-2xl shadow-xl shadow-slate-900/15 border {{ $toast['border'] }} overflow-hidden transition-all duration-300">
                    <div class="p-4 flex items-start gap-3">
                        <div class="size-9 rounded-xl {{ $toast['iconBg'] }} flex items-center justify-center shrink-0 text-sm shadow-2xs">
                            <i class="fa-solid {{ $toast['icon'] }}"></i>
                        </div>
                        <div class="flex-1 min-w-0 pt-0.5">
                            <p class="text-xs font-bold {{ $toast['titleCls'] }}">{{ $toast['title'] }}</p>
                            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed break-words">{{ $toast['message'] }}</p>
                        </div>
                        <button type="button" onclick="this.closest('[data-auto-dismiss]').remove()"
                                class="text-slate-400 hover:text-slate-600 transition p-1 -mr-1 -mt-1 rounded-lg cursor-pointer"
                                aria-label="Tutup notifikasi">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    </div>
                    <div class="h-1 bg-slate-100 w-full">
                        <div data-toast-progress class="h-full {{ $toast['bar'] }} transition-all duration-100 ease-linear" style="width: 100%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="min-h-screen w-full flex flex-col lg:flex-row">

        {{-- PANEL KIRI (DESKTOP) / HEADER ATAS (HP): NAVY-INDIGO RESMI SELURUH APLIKASI + POLA HALUS --}}
        <aside class="relative w-full lg:w-[46%] xl:w-[44%] bg-gradient-to-br from-slate-900 via-indigo-950 to-[#0b2247] text-white border-b-[3px] lg:border-b-0 lg:border-r-[3px] border-amber-400/90 flex flex-col justify-between px-5 py-6 sm:px-10 sm:py-8 lg:px-12 lg:py-12 xl:px-16 xl:py-14 shrink-0 overflow-hidden">

            {{-- Pola Titik Geometris & Cahaya Halus (Ringan, CSS Murni) --}}
            <div class="pointer-events-none absolute inset-0 opacity-[0.14]"
                 style="background-image: radial-gradient(rgba(255, 255, 255, 0.45) 1px, transparent 1px); background-size: 24px 24px;"></div>
            <div class="pointer-events-none absolute -top-24 -right-24 size-72 rounded-full bg-emerald-400/12 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full bg-amber-400/10 blur-3xl"></div>

            {{-- Label Instansi Atas (Desktop) --}}
            <div class="relative z-10 hidden lg:flex items-center gap-2.5">
                <span class="h-px w-6 bg-amber-400/80"></span>
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-300/95">
                    Sistem Pelaporan Hasil Belajar
                </p>
            </div>

            {{-- Identitas Utama: Logo Tajam dengan Shadow Lembut --}}
            <div class="relative z-10 flex flex-row lg:flex-col items-center lg:items-start gap-4 lg:gap-0 max-w-md lg:my-auto">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}"
                         alt="Logo {{ $namaSekolah }}"
                         class="size-14 sm:size-16 lg:size-24 object-contain shrink-0 drop-shadow-[0_10px_22px_rgba(0,0,0,0.4)]">
                @else
                    <div class="size-14 lg:size-20 rounded-2xl bg-white/10 ring-1 ring-white/15 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-school text-2xl lg:text-3xl text-amber-400"></i>
                    </div>
                @endif

                <div class="min-w-0 lg:mt-7">
                    <h1 class="text-xl sm:text-2xl lg:text-[2.2rem] font-bold tracking-tight text-white leading-tight">
                        E-Rapor Digital
                    </h1>
                    <p class="mt-0.5 lg:mt-1.5 text-sm sm:text-base lg:text-lg font-medium text-slate-200">
                        {{ $namaSekolah }}
                    </p>
                    <p class="text-xs text-slate-300/80 mt-0.5 lg:hidden">
                        Kec. Sempu, Kab. Banyuwangi
                    </p>

                    {{-- Informasi Periode Aktif & Kurikulum (Desktop) --}}
                    <div class="hidden lg:flex flex-col gap-3 mt-7 pt-6 border-t border-white/15 text-xs text-slate-300">
                        @if($tahunAktif)
                            <div>
                                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3.5 py-1.5 text-xs font-medium text-slate-100 backdrop-blur-xs">
                                    <span class="size-2 rounded-full bg-emerald-400 shrink-0 shadow-[0_0_8px_rgba(52,211,153,0.8)]"></span>
                                    <span>Tahun Ajaran {{ $tahunAktif->tahun }} &middot; Semester {{ ucfirst($tahunAktif->semester) }}</span>
                                </span>
                            </div>
                        @endif
                        <p class="text-slate-300/85 leading-relaxed">
                            Kurikulum Merdeka &middot; Kecamatan Sempu, Kabupaten Banyuwangi
                        </p>
                    </div>
                </div>
            </div>

            {{-- Footer Alamat Resmi (Desktop) --}}
            <div class="relative z-10 hidden lg:block pt-8 border-t border-white/10 text-xs text-slate-400 space-y-1">
                <p class="leading-relaxed">{{ $alamatSekolah }}</p>
                <p class="text-slate-400/75">&copy; {{ date('Y') }} {{ $namaSekolah }}</p>
            </div>
        </aside>

        {{-- PANEL KANAN (DESKTOP) / AREA UTAMA (HP): PUTIH BERSIH + FORM LOGIN --}}
        <main class="flex-1 bg-white flex flex-col justify-between min-w-0">
            <div class="flex-1 flex items-center justify-center px-5 py-8 sm:px-10 sm:py-12 lg:px-16">
                <div class="w-full max-w-[390px]">

                    {{-- Info Tahun Ajaran Ringkas di HP/Tablet --}}
                    @if($tahunAktif)
                        <div class="lg:hidden mb-5 inline-flex items-center gap-2 text-xs font-medium text-slate-700 bg-slate-100 border border-slate-200/80 px-3 py-1.5 rounded-full">
                            <span class="size-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>TA {{ $tahunAktif->tahun }} &middot; Semester {{ ucfirst($tahunAktif->semester) }}</span>
                        </div>
                    @endif

                    {{-- Header Form --}}
                    <div class="mb-7">
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-emerald-700">
                            Selamat Datang
                        </p>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-slate-900">
                            Masuk ke Akun
                        </h2>
                        <p class="mt-1.5 text-sm text-slate-500 leading-relaxed">
                            Gunakan email dan kata sandi yang terdaftar di sekolah untuk mengakses aplikasi.
                        </p>
                    </div>

                    {{-- Alert Error Validasi Form (Otomatis Hilang Sendiri & Pause saat Hover) --}}
                    @if($hasLoginError)
                        <div role="alert" data-auto-dismiss="8000" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 overflow-hidden transition-all duration-300">
                            <div class="flex items-start gap-2.5 p-3.5 text-xs text-rose-900">
                                <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
                                <div class="flex-1 font-medium leading-relaxed">{{ $errors->first() }}</div>
                                <button type="button" onclick="this.closest('[data-auto-dismiss]').remove()" class="text-rose-600 hover:text-rose-800 shrink-0 cursor-pointer" aria-label="Tutup notifikasi">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>
                            <div class="h-1 bg-rose-100 w-full">
                                <div data-toast-progress class="h-full bg-rose-500 transition-all duration-100 ease-linear" style="width: 100%"></div>
                            </div>
                        </div>
                    @endif

                    {{-- Form Login dengan UX Polesan (Fokus Halus, Error Border, Deteksi Caps Lock, Loading Submit) --}}
                    <form id="login-form" action="{{ route('login.post') }}" method="POST" class="flex flex-col gap-4">
                        @csrf

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Email Pengguna
                            </label>
                            <div class="group relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 {{ $hasLoginError ? 'text-rose-400' : 'text-slate-400 group-focus-within:text-slate-800' }} transition-colors">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </span>
                                <input type="email" name="email" id="email" required autocomplete="email"
                                    value="{{ old('email') }}"
                                    @if(! $hasOldEmail) autofocus @endif
                                    @if($hasLoginError) aria-invalid="true" @endif
                                    class="w-full min-h-[46px] rounded-xl border {{ $hasLoginError ? 'border-rose-400 bg-rose-50/30 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-300 bg-white focus:border-slate-900 focus:ring-slate-900/10' }} py-2.5 pl-10 pr-3.5 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-4"
                                    placeholder="nama@sdn2karangsari.sch.id">
                            </div>
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="password" class="block text-sm font-medium text-slate-700">
                                    Kata Sandi
                                </label>
                                <button type="button" onclick="document.getElementById('info-lupa-sandi').classList.toggle('hidden')"
                                    class="text-xs font-medium text-slate-600 hover:text-slate-900 underline-offset-2 hover:underline transition cursor-pointer">
                                    Lupa kata sandi?
                                </button>
                            </div>
                            <div class="group relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 {{ $hasLoginError ? 'text-rose-400' : 'text-slate-400 group-focus-within:text-slate-800' }} transition-colors">
                                    <i class="fa-solid fa-lock text-xs"></i>
                                </span>
                                <input type="password" name="password" id="password" required autocomplete="current-password"
                                    @if($hasOldEmail) autofocus @endif
                                    @if($hasLoginError) aria-invalid="true" @endif
                                    class="w-full min-h-[46px] rounded-xl border {{ $hasLoginError ? 'border-rose-400 bg-rose-50/30 focus:border-rose-500 focus:ring-rose-500/15' : 'border-slate-300 bg-white focus:border-slate-900 focus:ring-slate-900/10' }} py-2.5 pl-10 pr-11 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:bg-white focus:outline-none focus:ring-4"
                                    placeholder="Masukkan kata sandi">
                                <button type="button" onclick="togglePassword()"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-slate-800 cursor-pointer"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    title="Tampilkan / Sembunyikan sandi">
                                    <i id="eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>

                            {{-- Indikator Caps Lock Otomatis --}}
                            <div id="caps-lock-warning" class="hidden mt-1.5" role="status">
                                <p class="inline-flex items-center gap-1.5 text-xs font-medium text-amber-700">
                                    <i class="fa-solid fa-triangle-exclamation text-[11px] text-amber-500"></i>
                                    <span>Caps Lock sedang aktif — periksa huruf besar/kecil sandi Anda.</span>
                                </p>
                            </div>
                        </div>

                        <div id="info-lupa-sandi" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 leading-relaxed">
                            <div class="flex items-start gap-2">
                                <i class="fa-solid fa-circle-info text-slate-400 mt-0.5 shrink-0"></i>
                                <span>Silakan hubungi <strong>Administrator Sekolah</strong> untuk mereset kata sandi akun Anda melalui menu <em>Kelola Pengguna</em>.</span>
                            </div>
                        </div>

                        <label class="inline-flex cursor-pointer select-none items-center gap-2 text-sm text-slate-600 pt-0.5">
                            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-slate-900 focus:ring-slate-900">
                            <span>Ingat saya di perangkat ini</span>
                        </label>

                        <button type="submit" id="login-submit-btn"
                            class="mt-1 inline-flex w-full min-h-[46px] items-center justify-center gap-2 rounded-xl bg-slate-900 hover:bg-indigo-950 active:bg-slate-950 disabled:opacity-75 disabled:cursor-not-allowed px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:shadow-md transition cursor-pointer">
                            <span id="login-btn-text">Masuk</span>
                            <i id="login-btn-icon" class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>

                    {{-- Akses Cepat Demo (Hanya Tampil Jika Demo Diaktifkan) --}}
                    @if(config('app.demo_accounts'))
                        <div class="mt-7 pt-5 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun Demo</span>
                                <span id="quick-status" class="text-[11px] font-medium text-emerald-700"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" onclick="setDemo('admin@sdn2karangsari.sch.id', 'password', 'Admin')"
                                    class="rounded-lg border border-slate-200 bg-white hover:border-slate-400 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Admin
                                </button>
                                <button type="button" onclick="setDemo('wali1@sdn2karangsari.sch.id', 'password', 'Wali 1')"
                                    class="rounded-lg border border-slate-200 bg-white hover:border-slate-400 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Wali 1
                                </button>
                                <button type="button" onclick="setDemo('wali6@sdn2karangsari.sch.id', 'password', 'Wali 6')"
                                    class="rounded-lg border border-slate-200 bg-white hover:border-slate-400 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Wali 6
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Footer Khusus HP/Tablet (Desktop sudah ada di Panel Kiri) --}}
            <footer class="lg:hidden border-t border-slate-100 bg-slate-50/70 px-5 py-4 text-center text-xs text-slate-500 space-y-1">
                <p>{{ $alamatSekolah }}</p>
                <p class="text-slate-400">&copy; {{ date('Y') }} {{ $namaSekolah }} &bull; Kurikulum Merdeka</p>
            </footer>
        </main>

    </div>

    <script>
        @if(config('app.demo_accounts'))
        function setDemo(email, pass, label) {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            emailInput.value = email;
            passInput.value = pass;

            emailInput.classList.add('ring-4', 'ring-emerald-500/20', 'border-emerald-500');
            passInput.classList.add('ring-4', 'ring-emerald-500/20', 'border-emerald-500');
            setTimeout(() => {
                emailInput.classList.remove('ring-4', 'ring-emerald-500/20', 'border-emerald-500');
                passInput.classList.remove('ring-4', 'ring-emerald-500/20', 'border-emerald-500');
            }, 600);

            const statusEl = document.getElementById('quick-status');
            if (statusEl) {
                statusEl.textContent = (label || 'Akun') + ' terisi';
                setTimeout(() => { statusEl.textContent = ''; }, 2500);
            }
        }
        @endif

        function togglePassword() {
            const passInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            if (passInput.type === 'password') {
                passInput.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passInput.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }

        (function () {
            const passInput = document.getElementById('password');
            const capsWarning = document.getElementById('caps-lock-warning');
            const loginForm = document.getElementById('login-form');
            const submitBtn = document.getElementById('login-submit-btn');
            const btnText = document.getElementById('login-btn-text');
            const btnIcon = document.getElementById('login-btn-icon');

            if (passInput && capsWarning) {
                const checkCapsLock = (event) => {
                    if (typeof event.getModifierState === 'function') {
                        capsWarning.classList.toggle('hidden', ! event.getModifierState('CapsLock'));
                    }
                };
                passInput.addEventListener('keydown', checkCapsLock);
                passInput.addEventListener('keyup', checkCapsLock);
                passInput.addEventListener('blur', () => capsWarning.classList.add('hidden'));
            }

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', () => {
                    submitBtn.disabled = true;
                    if (btnText) {
                        btnText.textContent = 'Memproses...';
                    }
                    if (btnIcon) {
                        btnIcon.className = 'fa-solid fa-circle-notch fa-spin text-xs';
                    }
                });
            }

            document.querySelectorAll('[data-auto-dismiss]').forEach((el) => {
                const duration = parseInt(el.getAttribute('data-auto-dismiss') || '6000', 10);
                const bar = el.querySelector('[data-toast-progress]');
                let remaining = duration;
                let paused = false;
                const timer = setInterval(() => {
                    if (paused || !document.body.contains(el)) {
                        if (!document.body.contains(el)) {
                            clearInterval(timer);
                        }
                        return;
                    }
                    remaining -= 100;
                    if (bar) {
                        bar.style.width = Math.max(0, (remaining / duration) * 100) + '%';
                    }
                    if (remaining <= 0) {
                        clearInterval(timer);
                        el.classList.add('opacity-0', 'scale-95');
                        setTimeout(() => el.remove(), 300);
                    }
                }, 100);
                el.addEventListener('mouseenter', () => { paused = true; });
                el.addEventListener('mouseleave', () => { paused = false; });
            });
        })();
    </script>
</body>
</html>
