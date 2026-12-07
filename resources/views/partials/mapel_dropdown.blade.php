@php
    $items = array_values($items ?? []);
    $labelPrefix = $labelPrefix ?? 'Mapel:';
    $placeholder = $placeholder ?? 'Pilih Mata Pelajaran';
    $accent = $accent ?? 'emerald';
    $align = $align ?? 'left';
    $showPrevNext = $showPrevNext ?? true;
    $searchThreshold = $searchThreshold ?? 10;

    $totalItems = count($items);
    $showSearch = $totalItems > $searchThreshold;

    $activeIndex = null;
    foreach ($items as $idx => $item) {
        if (! empty($item['active'])) {
            $activeIndex = $idx;
            break;
        }
    }

    $activeItem = $activeIndex !== null ? $items[$activeIndex] : null;
    $prevItem = ($showPrevNext && $activeIndex !== null && $activeIndex > 0) ? $items[$activeIndex - 1] : null;
    $nextItem = ($showPrevNext && $activeIndex !== null && $activeIndex < ($totalItems - 1)) ? $items[$activeIndex + 1] : null;

    $dropdownUid = 'dropdown_mapel_' . uniqid();
    $searchableNames = array_map(
        static fn (array $item): string => mb_strtolower(trim((string) ($item['nama'] ?? ''))),
        $items
    );

    if ($activeItem) {
        $triggerClass = $accent === 'slate'
            ? 'bg-slate-900 hover:bg-slate-800 text-white border-slate-900 shadow-sm'
            : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600 shadow-sm';
        $prefixClass = $accent === 'slate' ? 'text-slate-300' : 'text-emerald-100';
        $iconClass = $accent === 'slate' ? 'text-emerald-400' : 'text-emerald-200';
    } else {
        $triggerClass = 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200/90';
        $prefixClass = 'text-slate-500';
        $iconClass = 'text-slate-400';
    }

    $menuAlignClass = $align === 'right' ? 'right-0' : 'left-0';
@endphp

@if($totalItems > 0)
    <div class="flex items-center gap-1.5 min-w-0 max-w-full">
        <div class="dropdown relative inline-block text-left min-w-0 max-w-full"
             :class="{ 'z-[60]': open, 'z-auto': !open }"
             x-data="{
                 open: false,
                 id: '{{ $dropdownUid }}',
                 search: '',
                 names: @js($searchableNames),
                 toggle() {
                     this.open = !this.open;
                     if (this.open) {
                         window.dispatchEvent(new CustomEvent('close-dropdowns', { detail: { except: this.id } }));
                         this.$nextTick(() => {
                             if (this.$refs.searchInput && window.innerWidth >= 640) {
                                 this.$refs.searchInput.focus();
                             }
                         });
                     } else {
                         this.search = '';
                     }
                 },
                 close() {
                     this.open = false;
                     this.search = '';
                 },
                 matches(index) {
                     const q = this.search.trim().toLowerCase();
                     if (!q) {
                         return true;
                     }
                     return (this.names[index] || '').includes(q);
                 },
                 visibleCount() {
                     const q = this.search.trim().toLowerCase();
                     if (!q) {
                         return this.names.length;
                     }
                     return this.names.filter(name => name.includes(q)).length;
                 }
             }"
             @close-dropdowns.window="if ($event.detail.except !== id) close()"
             @keydown.escape.window="close()"
             @click.outside="close()">

            <!-- Tombol Trigger Dropdown Mapel -->
            <button type="button"
                    @click="toggle()"
                    :aria-expanded="open.toString()"
                    aria-haspopup="listbox"
                    data-mapel-dropdown-trigger
                    @if($activeItem) title="{{ $labelPrefix }} {{ $activeItem['nama'] }}{{ isset($activeItem['badge']) && $activeItem['badge'] !== '' ? ' (' . $activeItem['badge'] . ')' : '' }}" @endif
                    class="px-3.5 py-2 rounded-xl text-xs font-bold border transition flex items-center gap-2 cursor-pointer max-w-full sm:max-w-md {{ $triggerClass }}">
                <i class="fa-solid fa-book-open text-[11px] shrink-0 {{ $iconClass }}"></i>

                @if($activeItem)
                    <span class="font-semibold shrink-0 {{ $prefixClass }}">{{ $labelPrefix }}</span>
                    <span class="truncate font-extrabold">{{ $activeItem['nama'] }}</span>
                    @if(isset($activeItem['badge']) && $activeItem['badge'] !== null && $activeItem['badge'] !== '')
                        @php
                            $activeBadgeTone = $activeItem['badge_tone'] ?? null;
                            $activeBadgeCompleted = ! empty($activeItem['badge_completed']);
                            if ($accent === 'slate') {
                                $triggerBadgeClass = $activeBadgeCompleted
                                    ? 'bg-emerald-400 text-slate-950'
                                    : ($activeBadgeTone === 'amber' ? 'bg-amber-400 text-slate-950' : 'bg-white/15 text-white');
                            } else {
                                $triggerBadgeClass = 'bg-emerald-800/80 text-white';
                            }
                        @endphp
                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-black tabular-nums shrink-0 {{ $triggerBadgeClass }}"
                              @if(! empty($activeItem['badge_title'])) title="{{ $activeItem['badge_title'] }}" @endif>
                            @if($activeBadgeCompleted)
                                <i class="fa-solid fa-check mr-0.5 text-[9px]"></i>
                            @endif
                            ({{ $activeItem['badge'] }})
                        </span>
                    @endif
                @else
                    <span class="truncate font-bold">{{ $placeholder }}</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono font-bold bg-slate-200/80 text-slate-600 shrink-0">
                        {{ $totalItems }}
                    </span>
                @endif

                <i class="fa-solid fa-chevron-down text-[10px] ml-0.5 opacity-80 shrink-0 transition-transform duration-150"
                   :class="{ 'rotate-180': open }"></i>
            </button>

            <!-- Backdrop Gelap di Layar HP (<= 640px) -->
            <div x-show="open"
                 x-cloak
                 x-transition:enter="transition-opacity ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="close()"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[55] sm:hidden"
                 style="display: none;"></div>

            <!-- Panel Dropdown (Desktop: Popover, Mobile: Bottom Sheet) -->
            <div x-show="open"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                 x-transition:enter-end="translate-y-0 sm:opacity-100 sm:scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="translate-y-0 sm:opacity-100 sm:scale-100"
                 x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
                 data-mapel-dropdown-menu
                 class="dropdown-menu absolute {{ $menuAlignClass }} mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-slate-200 shadow-2xl z-[60] sm:overflow-hidden"
                 style="display: none;">

                <!-- Mobile Header & Drag Handle -->
                <div class="sm:hidden px-4 pt-2.5 pb-2 border-b border-slate-100 bg-slate-50/90">
                    <div class="w-10 h-1 bg-slate-300 rounded-full mx-auto mb-2"></div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-book-open text-emerald-600"></i>
                            <span>Pilih Mata Pelajaran ({{ $totalItems }})</span>
                        </span>
                        <button type="button" @click="close()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                </div>

                <!-- Desktop Header -->
                <div class="hidden sm:flex items-center justify-between px-3.5 py-2 border-b border-slate-100 bg-slate-50/80">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">
                        Daftar Mata Pelajaran
                    </span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-200/80 text-slate-600 tabular-nums">
                        {{ $totalItems }} Mapel
                    </span>
                </div>

                <!-- Kolom Pencarian (Otomatis Tampil Jika Mapel > 10) -->
                @if($showSearch)
                    <div class="sticky top-0 z-10 px-3 py-2.5 bg-white border-b border-slate-100">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input type="text"
                                   x-model="search"
                                   x-ref="searchInput"
                                   data-mapel-search-input
                                   placeholder="Cari mata pelajaran..."
                                   autocomplete="off"
                                   class="w-full pl-8 pr-8 py-2 text-xs font-medium text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition">
                            <button type="button"
                                    x-show="search.length > 0"
                                    x-cloak
                                    @click="search = ''; $refs.searchInput.focus()"
                                    title="Bersihkan pencarian"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer">
                                <i class="fa-solid fa-circle-xmark text-xs"></i>
                            </button>
                        </div>
                        <div x-show="search.trim().length > 0" x-cloak class="mt-1.5 text-[10px] font-semibold text-slate-500 px-1">
                            Menampilkan <span class="font-bold text-slate-800" x-text="visibleCount()"></span> dari {{ $totalItems }} mata pelajaran
                        </div>
                    </div>
                @endif

                <!-- Daftar Opsi Mata Pelajaran -->
                <div class="sm:max-h-72 sm:overflow-y-auto scrollbar-thin py-1.5 divide-y divide-slate-100/80" role="listbox">
                    @foreach($items as $idx => $item)
                        @php
                            $isActive = ! empty($item['active']);
                            $badge = $item['badge'] ?? null;
                            $badgeTone = $item['badge_tone'] ?? 'slate';
                            $badgeCompleted = ! empty($item['badge_completed']);
                            $subLabel = $item['sub_label'] ?? null;

                            if ($isActive) {
                                $optionClass = $accent === 'slate'
                                    ? 'bg-slate-900/5 text-slate-950 font-bold'
                                    : 'bg-emerald-50 text-emerald-950 font-bold';
                                $checkClass = $accent === 'slate' ? 'text-slate-900' : 'text-emerald-600';
                            } else {
                                $optionClass = 'text-slate-700 hover:bg-slate-50 hover:text-slate-950 font-semibold';
                                $checkClass = 'text-transparent';
                            }

                            if ($badgeCompleted) {
                                $optionBadgeClass = $isActive
                                    ? 'bg-emerald-600 text-white'
                                    : 'bg-emerald-100 text-emerald-800';
                            } elseif ($badgeTone === 'amber') {
                                $optionBadgeClass = $isActive
                                    ? 'bg-amber-500 text-slate-950'
                                    : 'bg-amber-100 text-amber-800';
                            } else {
                                $optionBadgeClass = $isActive
                                    ? ($accent === 'slate' ? 'bg-slate-900 text-white' : 'bg-emerald-600 text-white')
                                    : 'bg-slate-100 text-slate-700 border border-slate-200/80';
                            }
                        @endphp
                        <a href="{{ $item['url'] }}"
                           role="option"
                           aria-selected="{{ $isActive ? 'true' : 'false' }}"
                           x-show="matches({{ $idx }})"
                           class="flex items-center justify-between gap-3 px-4 py-2.5 min-h-[44px] sm:min-h-0 sm:py-2 sm:px-3.5 text-xs transition {{ $optionClass }}">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="w-4 mt-0.5 text-center shrink-0">
                                    <i class="fa-solid fa-check text-[11px] {{ $checkClass }}"></i>
                                </span>
                                <div class="min-w-0">
                                    <span class="block leading-snug break-words">{{ $item['nama'] }}</span>
                                    @if($subLabel)
                                        <span class="block text-[10px] font-medium text-slate-400 mt-0.5">{{ $subLabel }}</span>
                                    @endif
                                </div>
                            </div>

                            @if($badge !== null && $badge !== '')
                                <span class="px-2 py-0.5 rounded-lg text-[11px] font-mono font-black tabular-nums shrink-0 {{ $optionBadgeClass }}"
                                      @if(! empty($item['badge_title'])) title="{{ $item['badge_title'] }}" @endif>
                                    @if($badgeCompleted)
                                        <i class="fa-solid fa-check mr-0.5 text-[9px]"></i>
                                    @endif
                                    {{ $badge }}
                                </span>
                            @endif
                        </a>
                    @endforeach

                    @if($showSearch)
                        <div x-show="visibleCount() === 0" x-cloak class="px-4 py-6 text-center text-xs text-slate-500">
                            <i class="fa-solid fa-magnifying-glass text-slate-300 text-lg mb-1.5 block"></i>
                            <p class="font-semibold text-slate-600">Mata pelajaran tidak ditemukan</p>
                            <button type="button"
                                    @click="search = ''; $refs.searchInput.focus()"
                                    class="mt-2 px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition cursor-pointer">
                                Reset Pencarian
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if($showPrevNext && $totalItems > 1 && $activeIndex !== null)
            <!-- Navigasi Cepat Sebelumnya / Berikutnya -->
            <div class="hidden sm:inline-flex items-center rounded-xl border border-slate-200 bg-slate-50/70 p-0.5 shrink-0">
                @if($prevItem)
                    <a href="{{ $prevItem['url'] }}"
                       title="Mapel sebelumnya: {{ $prevItem['nama'] }}"
                       aria-label="Mapel sebelumnya: {{ $prevItem['nama'] }}"
                       class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-xs transition">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </a>
                @else
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-300 cursor-not-allowed"
                          aria-disabled="true">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </span>
                @endif

                <span class="px-1.5 text-[10px] font-mono font-bold text-slate-500 tabular-nums select-none"
                      title="Mapel ke-{{ $activeIndex + 1 }} dari {{ $totalItems }}">
                    {{ $activeIndex + 1 }}/{{ $totalItems }}
                </span>

                @if($nextItem)
                    <a href="{{ $nextItem['url'] }}"
                       title="Mapel berikutnya: {{ $nextItem['nama'] }}"
                       aria-label="Mapel berikutnya: {{ $nextItem['nama'] }}"
                       class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-600 hover:bg-white hover:text-slate-900 hover:shadow-xs transition">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                @else
                    <span class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-300 cursor-not-allowed"
                          aria-disabled="true">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </span>
                @endif
            </div>
        @endif
    </div>
@endif
