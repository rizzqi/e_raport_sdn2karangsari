<!DOCTYPE html>
<html lang="id" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - E-Rapor SD Negeri 2 Karangsari</title>

    @php
        try {
            $sekolah = $sekolah ?? (\Illuminate\Support\Facades\Schema::hasTable('sekolah') ? \App\Models\Sekolah::first() : null);
        } catch (\Throwable $e) {
            $sekolah = null;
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
    @endphp

    @if($logoUrl)
        <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    @endif

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="relative min-h-screen w-full overflow-x-hidden bg-[#091c3a] font-sans text-slate-800 antialiased selection:bg-amber-400 selection:text-[#091c3a] flex flex-col">

    {{-- Garis Aksen Kuning Tipis di Paling Atas --}}
    <div class="relative z-20 h-1 w-full bg-amber-400 shrink-0"></div>

    {{-- Background Biru Navy Bersih dengan Ornamen Geometris Minimalis --}}
    <div class="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-linear-to-br from-[#0e2c5c] via-[#091e42] to-[#061329]"></div>

        {{-- Aksen Garis Lengkung Halus (Minimalis, Tidak Ramai) --}}
        <svg class="absolute -top-24 -right-24 h-[460px] w-[460px] opacity-100" viewBox="0 0 460 460" fill="none">
            <circle cx="340" cy="120" r="240" stroke="rgba(255, 255, 255, 0.05)" stroke-width="1.5" />
            <circle cx="340" cy="120" r="170" stroke="rgba(251, 191, 36, 0.12)" stroke-width="1" />
        </svg>

        <svg class="hidden sm:block absolute -bottom-32 -left-24 h-[420px] w-[420px] opacity-100" viewBox="0 0 420 420" fill="none">
            <circle cx="110" cy="310" r="220" stroke="rgba(255, 255, 255, 0.04)" stroke-width="1.5" />
        </svg>
    </div>

    {{-- Konten Utama: 1 Kolom Nyaman di HP/Tablet, 2 Kolom Proporsional di Laptop/Desktop --}}
    <main class="relative z-10 flex flex-1 items-center justify-center w-full px-4 py-8 sm:px-8 sm:py-12 lg:px-12">
        <div class="w-full max-w-[420px] lg:max-w-5xl mx-auto flex flex-col lg:flex-row items-center lg:justify-between gap-7 lg:gap-16">

            {{-- Identitas Sekolah & Sambutan --}}
            <section class="w-full lg:max-w-lg text-center lg:text-left text-white min-w-0">
                {{-- Logo Sekolah sebagai Identitas Utama --}}
                <div class="flex flex-col lg:flex-row items-center lg:items-center gap-3.5 lg:gap-4">
                    <div class="size-16 sm:size-[4.5rem] lg:size-16 shrink-0 rounded-2xl bg-white p-1.5 shadow-lg shadow-slate-950/30 ring-2 ring-amber-400/40 flex items-center justify-center">
                        @if($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo SDN 2 Karangsari" class="h-full w-full object-contain">
                        @else
                            <i class="fa-solid fa-graduation-cap text-2xl text-[#0b234a]"></i>
                        @endif
                    </div>

                    <div class="min-w-0">
                        <p class="text-sm sm:text-base font-bold uppercase tracking-wider text-white">
                            SD Negeri 2 Karangsari
                        </p>
                        <p class="text-xs sm:text-[13px] font-normal text-slate-300 mt-0.5">
                            Kecamatan Sempu, Kabupaten Banyuwangi
                        </p>
                    </div>
                </div>

                {{-- Tipografi Judul E-Rapor Digital --}}
                <div class="mt-5 lg:mt-8">
                    <p class="text-xs sm:text-sm lg:text-base font-medium text-slate-300">
                        Selamat Datang di
                    </p>
                    <h1 class="mt-1 text-2xl sm:text-3xl lg:text-[2.5rem] font-bold tracking-tight leading-tight text-white">
                        E-Rapor <span class="text-amber-400">Digital</span>
                    </h1>

                    <div class="mx-auto lg:mx-0 mt-4 h-1 w-12 rounded-full bg-amber-400"></div>

                    <p class="hidden sm:block mt-4 text-sm lg:text-[15px] text-slate-300/90 leading-relaxed max-w-md mx-auto lg:mx-0">
                        Aplikasi pengelolaan dan pelaporan hasil belajar siswa secara digital, tertib, dan akurat.
                    </p>
                </div>
            </section>

            {{-- Kartu Login Minimalis & Proporsional --}}
            <section class="w-full max-w-[420px] lg:shrink-0 min-w-0">
                <div class="w-full rounded-2xl bg-white p-6 sm:p-8 shadow-xl shadow-slate-950/35 border border-slate-200/90 border-t-[3px] border-t-amber-400">
                    {{-- Header Kartu --}}
                    <div class="mb-6">
                        <h2 class="text-lg sm:text-xl font-bold tracking-tight text-[#0b234a]">
                            Masuk ke Akun
                        </h2>
                        <p class="mt-1 text-xs sm:text-sm text-slate-500">
                            Gunakan email dan kata sandi yang terdaftar untuk mengakses aplikasi.
                        </p>
                    </div>

                    {{-- Notifikasi & Alert --}}
                    @if(session('success'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                            <i class="fa-solid fa-circle-check mt-0.5 text-emerald-600 shrink-0"></i>
                            <div class="flex-1 font-medium leading-relaxed">{{ session('success') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 shrink-0" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(session('info'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50 p-3 text-xs text-blue-900">
                            <i class="fa-solid fa-circle-info mt-0.5 text-blue-600 shrink-0"></i>
                            <div class="flex-1 font-medium leading-relaxed">{{ session('info') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-blue-500 hover:text-blue-700 shrink-0" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-600 shrink-0"></i>
                            <div class="flex-1 font-medium leading-relaxed">{{ session('warning') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-amber-500 hover:text-amber-700 shrink-0" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                            <i class="fa-solid fa-circle-exclamation mt-0.5 text-rose-600 shrink-0"></i>
                            <div class="flex-1 font-medium leading-relaxed">{{ $errors->first() }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 shrink-0" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    {{-- Form Login --}}
                    <form action="{{ route('login.post') }}" method="POST" class="flex flex-col gap-4">
                        @csrf

                        <div>
                            <label for="email" class="mb-1.5 block text-xs sm:text-[13px] font-semibold text-[#0b234a]">
                                Email Pengguna
                            </label>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <i class="fa-regular fa-envelope text-sm"></i>
                                </div>
                                <input type="email" name="email" id="email" required autocomplete="email" value="{{ old('email') }}"
                                    class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-base sm:text-sm font-medium text-slate-900 transition placeholder:font-normal placeholder:text-slate-400 focus:border-[#0c2856] focus:outline-none focus:ring-2 focus:ring-[#0c2856]/15"
                                    placeholder="nama@sdn2karangsari.sch.id">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-xs sm:text-[13px] font-semibold text-[#0b234a]">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <i class="fa-solid fa-lock text-sm"></i>
                                </div>
                                <input type="password" name="password" id="password" required autocomplete="current-password"
                                    class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-11 text-base sm:text-sm font-medium text-slate-900 transition placeholder:font-normal placeholder:text-slate-400 focus:border-[#0c2856] focus:outline-none focus:ring-2 focus:ring-[#0c2856]/15"
                                    placeholder="Masukkan kata sandi">
                                <button type="button" onclick="togglePassword()"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-[#0b234a]"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    title="Tampilkan / Sembunyikan sandi">
                                    <i id="eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5 text-xs sm:text-[13px]">
                            <label class="inline-flex cursor-pointer select-none items-center gap-2">
                                <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-[#0c2856] focus:ring-[#0c2856]">
                                <span class="font-medium text-slate-600">Ingat Saya</span>
                            </label>
                            <button type="button" onclick="document.getElementById('info-lupa-sandi').classList.toggle('hidden')"
                                class="font-semibold text-[#0c2856] hover:text-amber-600 transition cursor-pointer">
                                Lupa Kata Sandi?
                            </button>
                        </div>

                        <div id="info-lupa-sandi" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700 leading-relaxed">
                            <i class="fa-solid fa-circle-info text-[#0c2856] mr-1"></i>
                            Silakan hubungi <strong>Administrator Sekolah</strong> untuk mereset kata sandi akun Anda melalui menu <em>Kelola Pengguna</em>.
                        </div>

                        <button type="submit"
                            class="mt-1 inline-flex w-full min-h-[46px] items-center justify-center gap-2 rounded-lg bg-[#0c2856] hover:bg-[#133875] active:bg-[#081c3d] px-4 py-3 text-sm font-semibold text-white shadow-sm transition cursor-pointer">
                            <i class="fa-solid fa-arrow-right-to-bracket text-sm text-amber-400"></i>
                            <span>Masuk</span>
                        </button>
                    </form>

                    {{-- Akses Cepat Demo (Jika Demo Diaktifkan) --}}
                    @if(config('app.demo_accounts'))
                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akses Cepat Demo</span>
                                <span id="quick-status" class="text-[11px] font-semibold text-[#0c2856]"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" onclick="setDemo('admin@sdn2karangsari.sch.id', 'password', 'Admin')"
                                    class="rounded-lg border border-slate-200 bg-slate-50 hover:border-[#0c2856]/40 hover:bg-slate-100 px-2 py-2 text-center transition cursor-pointer">
                                    <span class="block text-xs font-semibold text-[#0b234a]">Admin</span>
                                </button>
                                <button type="button" onclick="setDemo('wali1@sdn2karangsari.sch.id', 'password', 'Wali 1')"
                                    class="rounded-lg border border-slate-200 bg-slate-50 hover:border-[#0c2856]/40 hover:bg-slate-100 px-2 py-2 text-center transition cursor-pointer">
                                    <span class="block text-xs font-semibold text-slate-700">Wali 1</span>
                                </button>
                                <button type="button" onclick="setDemo('wali6@sdn2karangsari.sch.id', 'password', 'Wali 6')"
                                    class="rounded-lg border border-slate-200 bg-slate-50 hover:border-[#0c2856]/40 hover:bg-slate-100 px-2 py-2 text-center transition cursor-pointer">
                                    <span class="block text-xs font-semibold text-slate-700">Wali 6</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

        </div>
    </main>

    {{-- Footer Minimalis --}}
    <footer class="relative z-10 w-full border-t border-white/10 bg-[#061329]/70 px-4 py-3.5 sm:px-8 lg:px-12">
        <div class="max-w-5xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-1.5 text-center sm:text-left text-xs text-slate-300/80">
            <div class="flex items-center justify-center sm:justify-start gap-1.5">
                <i class="fa-solid fa-location-dot text-amber-400 shrink-0"></i>
                <span>Jl. Panjatan No. 45 Karangsari, Kec. Sempu, Kab. Banyuwangi, Jawa Timur</span>
            </div>
            <div class="text-slate-400 shrink-0">
                &copy; {{ date('Y') }} SDN 2 Karangsari &bull; Kurikulum Merdeka
            </div>
        </div>
    </footer>

    <script>
        @if(config('app.demo_accounts'))
        function setDemo(email, pass, label) {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            emailInput.value = email;
            passInput.value = pass;

            emailInput.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');
            passInput.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');
            setTimeout(() => {
                emailInput.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400');
                passInput.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400');
            }, 600);

            const statusEl = document.getElementById('quick-status');
            if (statusEl) {
                statusEl.innerHTML = '<i class="fa-solid fa-check mr-1 text-amber-500"></i>' + (label || 'Akun') + ' siap';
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
    </script>
</body>
</html>
