@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center">
                <i class="fa-solid fa-calendar-days text-emerald-600 mr-2"></i> Tahun Pelajaran &amp; Semester
            </h1>
            <p class="text-xs text-slate-500">Kelola tahun ajaran, tetapkan periode aktif, dan salin rombel antar semester tanpa menghapus arsip lama</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Form Tambah Tahun Ajaran -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm h-fit">
            <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4 flex items-center">
                <i class="fa-solid fa-plus-circle text-emerald-600 mr-2"></i> Tambah Tahun Ajaran
            </h2>

            <form action="{{ route('tahun-ajaran.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Tahun Pelajaran *</label>
                    <input type="text" name="tahun" placeholder="Contoh: 2026/2027" required
                        class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Semester *</label>
                    <select name="semester" required class="w-full px-3 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="ganjil">Ganjil</option>
                        <option value="genap">Genap</option>
                    </select>
                </div>

                @if($sumberRombelList->isNotEmpty())
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                Salin Rombel Sekaligus (Opsional)
                            </label>
                            <select name="salin_dari_tahun_ajaran_id" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white focus:ring-2 focus:ring-emerald-500">
                                <option value="">-- Jangan salin dulu (mulai kosong) --</option>
                                @foreach($sumberRombelList as $sumber)
                                    <option value="{{ $sumber->id }}">
                                        Salin dari {{ $sumber->nama_lengkap }} ({{ $sumber->kelas_count }} Kelas)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                            <input type="checkbox" name="salin_siswa" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Sertakan seluruh siswa aktif di tiap rombel</span>
                        </label>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Menyalin kelas, wali kelas, guru pengampu, KKM, dan siswa aktif. Nilai &amp; rapor semester lama tetap aman sebagai arsip.
                        </p>
                    </div>
                @endif

                <div class="flex items-center text-xs text-slate-600">
                    <input type="checkbox" name="aktif" value="1" id="aktif" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 mr-2">
                    <label for="aktif" class="cursor-pointer font-medium">Jadikan langsung sebagai tahun ajaran aktif</label>
                </div>

                <button type="submit" class="w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition shadow-sm flex items-center justify-center cursor-pointer">
                    <i class="fa-solid fa-save mr-1.5"></i> Simpan Periode
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Tahun Ajaran -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Daftar Tahun Pelajaran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Saat pindah ke semester baru, gunakan tombol <strong>Salin Rombel</strong> agar kelas &amp; siswa otomatis siap diisi.</p>
                </div>
            </div>

            <!-- Tampilan Kartu Khusus HP -->
            <div class="block md:hidden divide-y divide-slate-100">
                @forelse($tahunAjaranList as $ta)
                    @php
                        $sumberLain = $sumberRombelList->filter(fn ($s) => $s->id !== $ta->id)->values();
                        $defaultSumber = $sumberLain->firstWhere('tahun', $ta->tahun) ?? $sumberLain->first();
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-bold text-sm text-slate-900">{{ $ta->tahun }} &middot; <span class="capitalize">{{ $ta->semester }}</span></p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    @if($ta->kelas_count > 0)
                                        <a href="{{ route('kelas.index', ['tahun_ajaran_id' => $ta->id]) }}" class="text-emerald-700 font-semibold underline">{{ $ta->kelas_count }} Kelas</a>
                                    @else
                                        <span class="text-amber-700 font-semibold">0 Kelas</span>
                                    @endif
                                </p>
                            </div>
                            @if($ta->aktif)
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 whitespace-nowrap shrink-0">
                                    <i class="fa-solid fa-check-circle mr-1 text-emerald-600"></i> Aktif
                                </span>
                            @else
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 whitespace-nowrap shrink-0">
                                    Tidak Aktif
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100">
                            @if($sumberLain->isNotEmpty())
                                <button type="button"
                                    onclick="openSalinRombelModal({{ $ta->id }}, @js($ta->nama_lengkap), {{ $defaultSumber?->id ?? 'null' }})"
                                    class="px-3 py-1.5 text-xs font-semibold rounded-lg border transition cursor-pointer inline-flex items-center gap-1 {{ $ta->kelas_count === 0 ? 'bg-indigo-600 hover:bg-indigo-700 text-white border-indigo-600 shadow-xs' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200' }}">
                                    <i class="fa-solid fa-copy text-[11px]"></i>
                                    <span>Salin Rombel</span>
                                </button>
                            @endif

                            @if(!$ta->aktif)
                                <form action="{{ route('tahun-ajaran.set-aktif', $ta->id) }}" method="POST" class="inline"
                                      onsubmit="return window.confirmFormSubmit(event, { title: 'Aktifkan Tahun Ajaran {{ $ta->nama_lengkap }}?', message: 'Perubahan ini langsung mengganti periode aktif di dashboard, absensi, dan input nilai seluruh guru.', confirmText: 'Ya, Aktifkan', tone: 'primary', icon: 'fa-calendar-check' })">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition cursor-pointer">
                                        Aktifkan
                                    </button>
                                </form>

                                <form action="{{ route('tahun-ajaran.destroy', $ta->id) }}" method="POST" class="inline ml-auto" onsubmit="return confirm('Hapus tahun ajaran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition cursor-pointer" title="Hapus">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-400 text-xs">Belum ada tahun ajaran.</div>
                @endforelse
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase text-slate-600">
                        <tr>
                            <th class="py-3 px-4">Tahun Pelajaran</th>
                            <th class="py-3 px-4">Semester</th>
                            <th class="py-3 px-4 text-center">Jumlah Kelas</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tahunAjaranList as $ta)
                            @php
                                $sumberLain = $sumberRombelList->filter(fn ($s) => $s->id !== $ta->id)->values();
                                $defaultSumber = $sumberLain->firstWhere('tahun', $ta->tahun) ?? $sumberLain->first();
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3 px-4 font-bold text-slate-900">{{ $ta->tahun }}</td>
                                <td class="py-3 px-4 capitalize text-slate-700">{{ $ta->semester }}</td>
                                <td class="py-3 px-4 text-center font-medium">
                                    @if($ta->kelas_count > 0)
                                        <a href="{{ route('kelas.index', ['tahun_ajaran_id' => $ta->id]) }}" class="text-slate-700 hover:text-emerald-700 underline decoration-slate-300 underline-offset-2">
                                            {{ $ta->kelas_count }} Kelas
                                        </a>
                                    @else
                                        <span class="text-amber-700 font-semibold">0 Kelas</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if($ta->aktif)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            <i class="fa-solid fa-check-circle mr-1 text-emerald-600"></i> Aktif
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500 whitespace-nowrap">
                                            Tidak Aktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($sumberLain->isNotEmpty())
                                            <button type="button"
                                                onclick="openSalinRombelModal({{ $ta->id }}, @js($ta->nama_lengkap), {{ $defaultSumber?->id ?? 'null' }})"
                                                class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition cursor-pointer inline-flex items-center gap-1 {{ $ta->kelas_count === 0 ? 'bg-indigo-600 hover:bg-indigo-700 text-white border-indigo-600 shadow-xs' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200' }}"
                                                title="Salin rombel, wali kelas, guru pengampu, KKM, dan siswa aktif dari periode lain">
                                                <i class="fa-solid fa-copy text-[11px]"></i>
                                                <span>Salin Rombel</span>
                                            </button>
                                        @endif

                                        @if(!$ta->aktif)
                                            <form action="{{ route('tahun-ajaran.set-aktif', $ta->id) }}" method="POST" class="inline"
                                                  onsubmit="return window.confirmFormSubmit(event, { title: 'Aktifkan Tahun Ajaran {{ $ta->nama_lengkap }}?', message: 'Perubahan ini langsung mengganti periode aktif di dashboard, absensi, dan input nilai seluruh guru.', confirmText: 'Ya, Aktifkan', tone: 'primary', icon: 'fa-calendar-check' })">
                                                @csrf
                                                <button type="submit" class="px-2.5 py-1 text-xs font-semibold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg border border-emerald-200 transition cursor-pointer">
                                                    Aktifkan
                                                </button>
                                            </form>

                                            <form action="{{ route('tahun-ajaran.destroy', $ta->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus tahun ajaran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 transition cursor-pointer" title="Hapus">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada tahun ajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

@if($sumberRombelList->isNotEmpty())
    <!-- Modal Salin Rombel Antar Semester -->
    <div id="modalSalinRombel" class="fixed inset-0 bg-slate-950/60 backdrop-blur-md z-50 flex items-center justify-center p-3 sm:p-4 hidden">
        <div class="bg-white rounded-3xl max-w-md w-full max-h-[90vh] overflow-y-auto shadow-2xl p-5 sm:p-6 border border-slate-100">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-copy"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Salin Rombel Semester</h3>
                        <p id="salin_tujuan_label" class="text-xs font-bold text-indigo-700 mt-0.5"></p>
                    </div>
                </div>
                <button type="button" onclick="closeSalinRombelModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-400 hover:text-slate-600 flex items-center justify-center transition leading-none text-xl cursor-pointer">&times;</button>
            </div>

            <form id="formSalinRombel" method="POST" class="space-y-4 mt-5">
                @csrf

                <div>
                    <label for="salin_sumber_select" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Salin Dari Periode Sumber *
                    </label>
                    <select name="sumber_tahun_ajaran_id" id="salin_sumber_select" required
                        class="w-full px-3.5 py-2.5 border border-slate-200 focus:border-indigo-500 rounded-xl text-sm font-semibold text-slate-800 focus:ring-4 focus:ring-indigo-500/15 bg-white transition">
                        @foreach($sumberRombelList as $sumber)
                            <option value="{{ $sumber->id }}" data-ta-id="{{ $sumber->id }}">
                                {{ $sumber->nama_lengkap }} ({{ $sumber->kelas_count }} Kelas)
                            </option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="hidden" name="salin_siswa" value="0">
                    <input type="checkbox" name="salin_siswa" value="1" checked class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        <strong class="block text-slate-900">Sertakan seluruh siswa aktif</strong>
                        Cocok saat pindah dari <strong>Semester Ganjil ke Genap</strong> di tahun ajaran yang sama (siswa tidak perlu ditempatkan ulang satu per satu).
                    </span>
                </label>

                <div class="rounded-xl bg-emerald-50 border border-emerald-200/80 p-3 text-xs text-emerald-900 leading-relaxed">
                    <p class="font-bold flex items-center gap-1.5 text-emerald-800 mb-1">
                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                        <span>Data Arsip Semester Lama Tetap Aman</span>
                    </p>
                    <p>Yang disalin: daftar kelas, wali kelas &amp; NIP, guru pengampu mapel, KKM rombel, serta siswa aktif. Nilai, kehadiran, dan rapor semester baru dimulai bersih dari nol.</p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" onclick="closeSalinRombelModal()"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-md shadow-indigo-600/20 flex items-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-copy"></i>
                        <span>Salin Rombel Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    function openSalinRombelModal(tujuanId, tujuanLabel, defaultSumberId) {
        const modal = document.getElementById('modalSalinRombel');
        const form = document.getElementById('formSalinRombel');
        const label = document.getElementById('salin_tujuan_label');
        const select = document.getElementById('salin_sumber_select');

        if (!modal || !form || !select) {
            return;
        }

        form.action = '/tahun-ajaran/' + tujuanId + '/salin-rombel';
        label.textContent = 'Tujuan: ' + tujuanLabel;

        let firstAvailable = null;
        Array.from(select.options).forEach(opt => {
            const isSame = String(opt.value) === String(tujuanId);
            opt.disabled = isSame;
            opt.hidden = isSame;
            if (!isSame && firstAvailable === null) {
                firstAvailable = opt.value;
            }
        });

        if (defaultSumberId && String(defaultSumberId) !== String(tujuanId)) {
            select.value = String(defaultSumberId);
        } else if (firstAvailable !== null) {
            select.value = firstAvailable;
        }

        modal.classList.remove('hidden');
    }

    function closeSalinRombelModal() {
        const modal = document.getElementById('modalSalinRombel');
        if (modal) {
            modal.classList.add('hidden');
        }
    }
</script>
@endpush
@endsection
