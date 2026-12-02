@php
    $roleService = app(\App\Services\DirektoratOffice\OfficeRoleService::class);
    $user = auth()->user();
    $officeRole = $roleService->getOfficeRole($user);
    $canReview = $roleService->can($user, 'review_letter');
    $canApprove = $roleService->can($user, 'approve_letter');
    $canKinerja = $roleService->can($user, 'manage_kinerja');
@endphp

<div x-data="{
        open: window.innerWidth >= 1024,
        mobileOpen: false,
        init() {
            this.$watch('mobileOpen', value => {
                document.body.style.overflow = value ? 'hidden' : '';
            });
        },
        toggleMobile() {
            this.mobileOpen = !this.mobileOpen;
        }
    }"
    @resize.window="open = window.innerWidth >= 1024"
    @toggle-office-sidebar.window="mobileOpen = !mobileOpen"
    @keydown.escape.window="mobileOpen = false"
    class="relative">

    {{-- Mobile Overlay --}}
    <div x-show="mobileOpen"
         x-cloak
         @click="toggleMobile()"
         x-transition.opacity
         class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

    {{-- Sidebar Container --}}
    <aside x-show="mobileOpen || window.innerWidth >= 1024"
           class="fixed inset-y-0 left-0 z-40 flex h-full flex-col bg-[#172B4D] text-slate-200 transition-all duration-200 lg:relative lg:z-30"
           :class="{
               '-translate-x-full lg:translate-x-0': !mobileOpen && window.innerWidth < 1024,
               'translate-x-0': mobileOpen || window.innerWidth >= 1024,
               'w-64': open || (mobileOpen && window.innerWidth < 1024),
               'w-16': !open && !mobileOpen && window.innerWidth >= 1024
           }">

        {{-- Brand Header --}}
        <div class="flex h-14 flex-shrink-0 items-center justify-between border-b border-white/10 px-4">
            <a href="{{ route('direktorat_office.dashboard') }}" class="flex items-center gap-2.5 overflow-hidden" x-show="open || mobileOpen">
                <img src="https://upload.wikimedia.org/wikipedia/commons/4/46/Lambang_baru_UNJ.png" alt="UNJ" class="h-7 w-7 shrink-0 object-contain">
                <div class="flex flex-col leading-tight">
                    <span class="text-sm font-semibold tracking-tight text-white">DITISIP Office</span>
                    <span class="text-[11px] text-slate-300">Universitas Negeri Jakarta</span>
                </div>
            </a>

            <button @click="open = !open"
                    title="Ciutkan / Lebarkan Menu"
                    class="hidden rounded p-1.5 text-slate-300 hover:bg-white/10 hover:text-white focus:outline-none lg:block">
                <i data-lucide="panel-left" class="h-4 w-4"></i>
            </button>

            <button @click="toggleMobile()"
                    class="rounded p-1.5 text-slate-300 hover:bg-white/10 hover:text-white focus:outline-none lg:hidden">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4 text-xs">
            {{-- DASHBOARD --}}
            <div class="space-y-1">
                <p x-show="open || mobileOpen" class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                    Dashboard
                </p>
                <a href="{{ route('direktorat_office.dashboard') }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.dashboard') ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="layout-dashboard" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Dashboard Utama</span>
                </a>
            </div>

            {{-- PERSURATAN --}}
            <div class="space-y-1">
                <p x-show="open || mobileOpen" class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                    Persuratan
                </p>

                <a href="{{ route('direktorat_office.surat.index', ['stage' => 'request']) }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.index') && request()->query('stage') === 'request' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="file-plus-2" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Permintaan Surat</span>
                </a>

                <a href="{{ route('direktorat_office.surat.index', ['stage' => 'all']) }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.index') && request()->query('stage', 'all') === 'all' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="files" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Daftar Surat</span>
                </a>

                <a href="{{ route('direktorat_office.lacak.index') }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.lacak.*') ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="truck" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Lacak Surat</span>
                </a>

                @if(auth()->check() && $roleService->can($user, 'create_outgoing_letter'))
                    <a href="{{ route('direktorat_office.surat.create') }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.create') ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="file-plus" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Buat Surat Keluar</span>
                    </a>
                @endif

                @if($canReview || !auth()->check())
                    <a href="{{ route('direktorat_office.surat.index', ['stage' => 'review']) }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.index') && request()->query('stage') === 'review' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="file-search" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Review Surat</span>
                    </a>
                @endif

                <a href="{{ route('direktorat_office.surat.index', ['stage' => 'revisi']) }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.index') && request()->query('stage') === 'revisi' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="file-edit" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Revisi Surat</span>
                </a>

                @if($canApprove || !auth()->check())
                    <a href="{{ route('direktorat_office.surat.index', ['stage' => 'approve']) }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.surat.index') && request()->query('stage') === 'approve' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="file-check-2" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Approval Surat</span>
                    </a>
                @endif

                <a href="{{ route('direktorat_office.arsip.index') }}"
                   class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.arsip.*') ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                   :class="{'justify-center': !open && !mobileOpen}">
                    <i data-lucide="archive" class="h-4 w-4 shrink-0"></i>
                    <span x-show="open || mobileOpen">Arsip Surat Keluar</span>
                </a>
            </div>

            {{-- KINERJA DIREKTORAT --}}
            @if($canKinerja || !auth()->check())
                <div class="space-y-1">
                    <p x-show="open || mobileOpen" class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                        Kinerja Direktorat
                    </p>
                    <a href="{{ route('direktorat_office.kinerja.index', ['tab' => 'rencana']) }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.kinerja.*') && request()->query('tab', 'rencana') === 'rencana' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="calendar-days" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Rencana Mingguan</span>
                    </a>
                    <a href="{{ route('direktorat_office.kinerja.index', ['tab' => 'laporan']) }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.kinerja.*') && request()->query('tab') === 'laporan' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="clipboard-check" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Laporan Mingguan</span>
                    </a>
                    <a href="{{ route('direktorat_office.kinerja.index', ['tab' => 'rekap']) }}"
                       class="flex items-center gap-2.5 rounded-md px-2.5 py-2 font-medium transition-colors {{ request()->routeIs('direktorat_office.kinerja.*') && request()->query('tab') === 'rekap' ? 'bg-[#147D75] text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
                       :class="{'justify-center': !open && !mobileOpen}">
                        <i data-lucide="bar-chart-3" class="h-4 w-4 shrink-0"></i>
                        <span x-show="open || mobileOpen">Rekapitulasi Kinerja</span>
                    </a>
                </div>
            @endif
        </nav>
    </aside>
</div>
