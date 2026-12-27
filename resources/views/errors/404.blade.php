@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('accent_bar', 'bg-slate-900')
@section('icon_bg', 'bg-slate-100 text-slate-700')
@section('code_color', 'text-slate-500')
@section('icon', 'fa-solid fa-compass')

@section('message')
    {{ $exception->getMessage() ?: 'Halaman atau data yang Anda cari tidak ditemukan, mungkin sudah dipindahkan atau dihapus.' }}
@endsection

@section('actions')
    <button type="button" onclick="window.history.back()"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition cursor-pointer">
        <i class="fa-solid fa-arrow-left"></i>
        <span>Kembali</span>
    </button>
    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-950 text-white font-semibold text-xs transition shadow-xs">
        <i class="fa-solid fa-house"></i>
        <span>{{ auth()->check() ? 'Ke Dashboard' : 'Halaman Login' }}</span>
    </a>
@endsection
