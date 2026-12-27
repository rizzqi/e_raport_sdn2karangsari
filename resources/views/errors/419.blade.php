@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('accent_bar', 'bg-rose-500')
@section('icon_bg', 'bg-rose-100 text-rose-700')
@section('code_color', 'text-rose-700')
@section('icon', 'fa-solid fa-clock-rotate-left')

@section('message')
    Sesi formulir Anda telah habis karena terlalu lama tidak aktif. Silakan muat ulang halaman atau masuk kembali untuk melanjutkan.
@endsection

@section('actions')
    <button type="button" onclick="window.location.reload()"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition cursor-pointer">
        <i class="fa-solid fa-rotate-right"></i>
        <span>Muat Ulang</span>
    </button>
    <a href="{{ route('login') }}"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-950 text-white font-semibold text-xs transition shadow-xs">
        <i class="fa-solid fa-right-to-bracket"></i>
        <span>Masuk Kembali</span>
    </a>
@endsection
