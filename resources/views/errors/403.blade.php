@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('accent_bar', 'bg-amber-500')
@section('icon_bg', 'bg-amber-100 text-amber-700')
@section('code_color', 'text-amber-700')
@section('icon', 'fa-solid fa-shield-halved')

@section('message')
    {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan ini.' }}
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
