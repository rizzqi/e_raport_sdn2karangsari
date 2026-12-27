<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') - @yield('title') | E-Raport SDN 2 Karangsari</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-200/90 shadow-xl shadow-slate-900/5 overflow-hidden">
        <div class="h-1.5 w-full @yield('accent_bar', 'bg-slate-900')"></div>
        <div class="p-7 sm:p-8 text-center">
            <div class="mx-auto size-16 rounded-2xl @yield('icon_bg', 'bg-slate-100 text-slate-700') flex items-center justify-center text-2xl mb-5">
                <i class="@yield('icon', 'fa-solid fa-triangle-exclamation')"></i>
            </div>

            <p class="text-xs font-extrabold uppercase tracking-[0.2em] @yield('code_color', 'text-slate-500')">
                Kode @yield('code')
            </p>
            <h1 class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-slate-900">
                @yield('title')
            </h1>
            <p class="mt-2.5 text-sm text-slate-600 leading-relaxed">
                @yield('message')
            </p>

            <div class="mt-7 flex flex-col sm:flex-row items-center justify-center gap-2.5">
                @yield('actions')
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 text-center text-[11px] text-slate-400">
            E-Raport Digital &bull; SD Negeri 2 Karangsari
        </div>
    </div>
</body>
</html>
