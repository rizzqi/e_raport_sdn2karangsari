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
    @endphp

    @if($logoUrl)
        <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    @endif

    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen w-full overflow-x-hidden bg-white font-sans text-slate-900 antialiased selection:bg-amber-300 selection:text-[#0b2247]">

    <div class="min-h-screen w-full flex flex-col lg:flex-row">

        {{-- PANEL KIRI (DESKTOP) / HEADER ATAS (HP): NAVY SOLID + IDENTITAS RESMI SEKOLAH --}}
        <aside class="w-full lg:w-[46%] xl:w-[44%] bg-[#0b2247] text-white border-b-[3px] lg:border-b-0 lg:border-r-[3px] border-amber-400 flex flex-col justify-between px-5 py-6 sm:px-10 sm:py-8 lg:px-12 lg:py-12 xl:px-16 xl:py-14 shrink-0">

            {{-- Label Instansi Atas (Desktop) --}}
            <div class="hidden lg:block">
                <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-amber-300/90">
                    Sistem Pelaporan Hasil Belajar
                </p>
            </div>

            {{-- Identitas Utama: Logo Langsung Tanpa Kotak Pembungkus --}}
            <div class="flex flex-row lg:flex-col items-center lg:items-start gap-4 lg:gap-0 max-w-md lg:my-auto">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}"
                         alt="Logo SD Negeri 2 Karangsari"
                         class="h-14 w-14 sm:h-16 sm:w-16 lg:h-24 lg:w-24 object-contain shrink-0">
                @else
                    <div class="h-14 w-14 lg:h-20 lg:w-20 rounded-xl bg-white/10 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-school text-2xl lg:text-3xl text-amber-400"></i>
                    </div>
                @endif

                <div class="min-w-0 lg:mt-6">
                    <h1 class="text-xl sm:text-2xl lg:text-[2.15rem] font-bold tracking-tight text-white leading-tight">
                        E-Rapor Digital
                    </h1>
                    <p class="mt-0.5 lg:mt-1.5 text-sm sm:text-base lg:text-lg font-medium text-slate-200">
                        SD Negeri 2 Karangsari
                    </p>
                    <p class="text-xs text-slate-300/80 mt-0.5 lg:hidden">
                        Kec. Sempu, Kab. Banyuwangi
                    </p>

                    {{-- Garis Pembatas & Informasi Sistem Nyata (Desktop) --}}
                    <div class="hidden lg:block mt-7 pt-6 border-t border-white/15 space-y-2.5 text-xs text-slate-300">
                        @if($tahunAktif)
                            <div class="flex items-center gap-2 text-slate-100 font-medium">
                                <span class="size-2 rounded-full bg-amber-400 shrink-0"></span>
                                <span>Tahun Ajaran {{ $tahunAktif->tahun }} &middot; Semester {{ ucfirst($tahunAktif->semester) }}</span>
                            </div>
                        @endif
                        <p class="text-slate-300/85 leading-relaxed">
                            Kurikulum Merdeka &middot; Kecamatan Sempu, Kabupaten Banyuwangi
                        </p>
                    </div>
                </div>
            </div>

            {{-- Footer Alamat Resmi (Desktop) --}}
            <div class="hidden lg:block pt-8 border-t border-white/10 text-xs text-slate-400 space-y-1">
                <p>Jl. Panjatan No. 45 Karangsari, Kec. Sempu, Kab. Banyuwangi, Jawa Timur</p>
                <p class="text-slate-400/80">&copy; {{ date('Y') }} SD Negeri 2 Karangsari</p>
            </div>
        </aside>

        {{-- PANEL KANAN (DESKTOP) / AREA UTAMA (HP): PUTIH BERSIH + FORM LOGIN --}}
        <main class="flex-1 bg-white flex flex-col justify-between min-w-0">
            <div class="flex-1 flex items-center justify-center px-5 py-8 sm:px-10 sm:py-12 lg:px-16">
                <div class="w-full max-w-[380px]">

                    {{-- Info Tahun Ajaran Ringkas di HP/Tablet --}}
                    @if($tahunAktif)
                        <div class="lg:hidden mb-5 inline-flex items-center gap-2 text-xs font-medium text-slate-600 bg-slate-100 px-3 py-1.5 rounded-md">
                            <span class="size-1.5 rounded-full bg-amber-500 shrink-0"></span>
                            <span>TA {{ $tahunAktif->tahun }} &middot; Semester {{ ucfirst($tahunAktif->semester) }}</span>
                        </div>
                    @endif

                    {{-- Header Form --}}
                    <div class="mb-7">
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-400">
                            Selamat Datang
                        </p>
                        <h2 class="mt-1.5 text-2xl font-bold tracking-tight text-[#0b2247]">
                            Masuk ke Akun
                        </h2>
                        <p class="mt-1.5 text-sm text-slate-500 leading-relaxed">
                            Gunakan email dan kata sandi yang terdaftar di sekolah untuk mengakses aplikasi.
                        </p>
                    </div>

                    {{-- Notifikasi & Alert --}}
                    @if(session('success'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                            <div class="flex-1 font-medium leading-relaxed">{{ session('success') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 shrink-0 cursor-pointer" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(session('info'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-900">
                            <div class="flex-1 font-medium leading-relaxed">{{ session('info') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-blue-600 hover:text-blue-800 shrink-0 cursor-pointer" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            <div class="flex-1 font-medium leading-relaxed">{{ session('warning') }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-amber-600 hover:text-amber-800 shrink-0 cursor-pointer" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    @if(isset($errors) && $errors->any())
                        <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                            <div class="flex-1 font-medium leading-relaxed">{{ $errors->first() }}</div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800 shrink-0 cursor-pointer" aria-label="Tutup notifikasi">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    @endif

                    {{-- Form Login Bersih (Tanpa Ikon Dekoratif Berlebih) --}}
                    <form action="{{ route('login.post') }}" method="POST" class="flex flex-col gap-4">
                        @csrf

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">
                                Email Pengguna
                            </label>
                            <input type="email" name="email" id="email" required autocomplete="email" value="{{ old('email') }}"
                                class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-[#0b2247] focus:outline-none focus:ring-2 focus:ring-[#0b2247]/15"
                                placeholder="nama@sdn2karangsari.sch.id">
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="password" class="block text-sm font-medium text-slate-700">
                                    Kata Sandi
                                </label>
                                <button type="button" onclick="document.getElementById('info-lupa-sandi').classList.toggle('hidden')"
                                    class="text-xs font-medium text-[#0b2247] hover:text-amber-600 transition cursor-pointer">
                                    Lupa kata sandi?
                                </button>
                            </div>
                            <div class="relative">
                                <input type="password" name="password" id="password" required autocomplete="current-password"
                                    class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-11 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition focus:border-[#0b2247] focus:outline-none focus:ring-2 focus:ring-[#0b2247]/15"
                                    placeholder="Masukkan kata sandi">
                                <button type="button" onclick="togglePassword()"
                                    class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 transition hover:text-[#0b2247] cursor-pointer"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    title="Tampilkan / Sembunyikan sandi">
                                    <i id="eye-icon" class="fa-regular fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div id="info-lupa-sandi" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 leading-relaxed">
                            Silakan hubungi <strong>Administrator Sekolah</strong> untuk mereset kata sandi akun Anda melalui menu <em>Kelola Pengguna</em>.
                        </div>

                        <label class="inline-flex cursor-pointer select-none items-center gap-2 text-sm text-slate-600 pt-0.5">
                            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-[#0b2247] focus:ring-[#0b2247]">
                            <span>Ingat saya di perangkat ini</span>
                        </label>

                        <button type="submit"
                            class="mt-1 w-full min-h-[46px] rounded-lg bg-[#0b2247] hover:bg-[#13356b] active:bg-[#081935] px-4 py-2.5 text-sm font-semibold text-white transition cursor-pointer">
                            Masuk
                        </button>
                    </form>

                    {{-- Akses Cepat Demo (Hanya Tampil Jika Demo Diaktifkan) --}}
                    @if(config('app.demo_accounts'))
                        <div class="mt-7 pt-5 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun Demo</span>
                                <span id="quick-status" class="text-[11px] font-medium text-[#0b2247]"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" onclick="setDemo('admin@sdn2karangsari.sch.id', 'password', 'Admin')"
                                    class="rounded-md border border-slate-200 bg-white hover:border-[#0b2247]/40 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Admin
                                </button>
                                <button type="button" onclick="setDemo('wali1@sdn2karangsari.sch.id', 'password', 'Wali 1')"
                                    class="rounded-md border border-slate-200 bg-white hover:border-[#0b2247]/40 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Wali 1
                                </button>
                                <button type="button" onclick="setDemo('wali6@sdn2karangsari.sch.id', 'password', 'Wali 6')"
                                    class="rounded-md border border-slate-200 bg-white hover:border-[#0b2247]/40 hover:bg-slate-50 px-2 py-2 text-center text-xs font-medium text-slate-700 transition cursor-pointer">
                                    Wali 6
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Footer Khusus HP/Tablet (Desktop sudah ada di Panel Kiri) --}}
            <footer class="lg:hidden border-t border-slate-100 bg-slate-50/70 px-5 py-4 text-center text-xs text-slate-500 space-y-1">
                <p>Jl. Panjatan No. 45 Karangsari, Kec. Sempu, Kab. Banyuwangi</p>
                <p class="text-slate-400">&copy; {{ date('Y') }} SD Negeri 2 Karangsari &bull; Kurikulum Merdeka</p>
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

            emailInput.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');
            passInput.classList.add('ring-2', 'ring-amber-400', 'border-amber-400');
            setTimeout(() => {
                emailInput.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400');
                passInput.classList.remove('ring-2', 'ring-amber-400', 'border-amber-400');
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
    </script>
</body>
</html>
