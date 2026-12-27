@extends('layouts.app')

@section('title', 'Penempatan Siswa - ' . $kelas->nama)

@section('content')
<div class="space-y-6">

    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500 mb-1">
                <a href="{{ route('kelas.index') }}" class="hover:underline">Kelas</a>
                <span>&bull;</span>
                <a href="{{ route('kelas.show', $kelas) }}" class="hover:underline">{{ $kelas->nama }}</a>
                <span>&bull;</span>
                <span class="text-slate-800 font-bold">Penempatan Siswa</span>
            </div>
            <h1 class="text-lg sm:text-xl font-bold text-slate-900 flex items-center">
                <i class="fa-solid fa-users-rectangle text-emerald-600 mr-2 shrink-0"></i> Penempatan Siswa: {{ $kelas->nama }}
            </h1>
            <p class="text-xs text-slate-500">Tahun Ajaran: {{ $kelas->tahunAjaran->nama_lengkap ?? '-' }} &bull; Fase: {{ $kelas->fase ?? 'A' }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('kelas.mutasi.index', ['kelas_asal_id' => $kelas->id]) }}" class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-300 font-bold rounded-xl text-xs transition flex items-center shadow-xs" title="Kenaikan / Pindah Kelas">
                <i class="fa-solid fa-graduation-cap mr-1.5 text-indigo-600"></i> Kenaikan / Pindah Kelas
            </a>
            <a href="{{ route('siswa.index', ['open_import' => 1, 'kelas_id' => $kelas->id]) }}" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold rounded-xl text-xs transition flex items-center shadow-sm" title="Impor file Excel langsung ke kelas ini">
                <i class="fa-solid fa-file-excel mr-1.5 text-emerald-600"></i> Impor Excel ke {{ $kelas->nama }}
            </a>
            <a href="{{ route('kelas.show', $kelas) }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition flex items-center">
                <i class="fa-solid fa-arrow-left mr-1.5"></i> Kembali ke Kelas
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Kolom Kiri: Siswa Sudah Terdaftar -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-circle-check text-emerald-600 mr-2"></i> Siswa di Kelas Ini ({{ $kelas->kelasSiswa->count() }})
                    </h2>
                    <span class="text-xs text-slate-400">Terdaftar di {{ $kelas->nama }}</span>
                </div>

                <div class="divide-y divide-slate-100 max-h-[500px] overflow-y-auto">
                    @forelse($kelas->kelasSiswa as $index => $ks)
                        <div class="p-3.5 flex items-center justify-between gap-2 hover:bg-slate-50 transition">
                            <div class="flex items-center space-x-3 min-w-0">
                                <span class="text-xs font-bold text-slate-400 w-5 shrink-0">{{ $index + 1 }}</span>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-slate-900 truncate">{{ $ks->siswa->nama }}</p>
                                    <p class="text-xs text-slate-400 font-mono">NIS: {{ $ks->siswa->nis }}</p>
                                </div>
                            </div>

                            @if(auth()->user()->isAdmin())
                                <form action="{{ route('penempatan.remove', ['kelas' => $kelas->id, 'kelasSiswa' => $ks->id]) }}" method="POST" onsubmit="return confirm('Keluarkan siswa ini dari kelas?')" class="shrink-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition" title="Keluarkan dari kelas">
                                        <i class="fa-solid fa-user-minus"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Belum ada siswa yang ditempatkan di kelas ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tambahkan Siswa Tersedia -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-user-plus text-blue-600 mr-2"></i> Siswa Tersedia ({{ $siswaTersedia->count() }})
                </h2>
                <span class="text-xs text-slate-400">Pilih untuk masukkan ke kelas</span>
            </div>

            @if(auth()->user()->isAdmin())
                <form action="{{ route('penempatan.assign', $kelas->id) }}" method="POST" onsubmit="return cekPilihanSiswaPenempatan()">
                    @csrf

                    <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50 text-xs">
                        <label class="flex items-center cursor-pointer font-bold text-slate-700">
                            <input type="checkbox" id="checkAll" class="rounded border-slate-300 text-emerald-600 mr-2" onchange="toggleAll(this)">
                            Pilih Semua Siswa
                        </label>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-sm transition">
                            <i class="fa-solid fa-plus mr-1"></i> Tempatkan Siswa Terpilih
                        </button>
                    </div>

                    <div class="divide-y divide-slate-100 max-h-[440px] overflow-y-auto">
                        @forelse($siswaTersedia as $s)
                            <label class="p-3.5 flex items-center space-x-3 hover:bg-slate-50 cursor-pointer transition block">
                                <input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" class="siswa-checkbox rounded border-slate-300 text-emerald-600">
                                <div>
                                    <p class="font-bold text-sm text-slate-900">{{ $s->nama }}</p>
                                    <p class="text-xs text-slate-400 font-mono">NIS: {{ $s->nis }} &bull; NISN: {{ $s->nisn ?? '-' }}</p>
                                </div>
                            </label>
                        @empty
                            <div class="p-8 text-center text-slate-400 text-xs">
                                Tidak ada siswa aktif yang belum memiliki kelas.
                            </div>
                        @endforelse
                    </div>
                </form>
            @else
                <div class="divide-y divide-slate-100 max-h-[440px] overflow-y-auto">
                    @forelse($siswaTersedia as $s)
                        <div class="p-3.5 flex items-center space-x-3">
                            <div>
                                <p class="font-bold text-sm text-slate-900">{{ $s->nama }}</p>
                                <p class="text-xs text-slate-400 font-mono">NIS: {{ $s->nis }} &bull; NISN: {{ $s->nisn ?? '-' }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            Tidak ada siswa aktif yang belum memiliki kelas.
                        </div>
                    @endforelse
                </div>
            @endif
        </div>

    </div>

</div>

@push('scripts')
<script>
    function toggleAll(master) {
        document.querySelectorAll('.siswa-checkbox').forEach(cb => {
            cb.checked = master.checked;
        });
    }

    function cekPilihanSiswaPenempatan() {
        const checkedCount = document.querySelectorAll('.siswa-checkbox:checked').length;
        if (checkedCount === 0) {
            if (typeof window.showAppToast === 'function') {
                window.showAppToast('Silakan centang minimal satu siswa terlebih dahulu sebelum menempatkan ke kelas.', 'warning', 5500);
            }
            return false;
        }
        return true;
    }
</script>
@endpush
@endsection
