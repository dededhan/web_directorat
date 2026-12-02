@php
    $unreadNotifications = auth()->check()
        ? \App\Models\DirektoratOffice\OfficeNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->latest()
            ->take(6)
            ->get()
        : collect();
    $roleService = app(\App\Services\DirektoratOffice\OfficeRoleService::class);
    $officeRoleLabel = auth()->check() ? $roleService->getRoleLabel(auth()->user()) : 'Tamu';
@endphp

<header class="relative z-20 flex h-14 flex-shrink-0 items-center justify-between border-b border-[#E2E8F0] bg-white px-4 sm:px-6">
    <div class="flex items-center gap-3 min-w-0">
        <button type="button"
                @click="$dispatch('toggle-office-sidebar')"
                class="rounded-md p-1.5 text-[#64748B] hover:bg-slate-100 hover:text-[#1E293B] focus:outline-none lg:hidden">
            <span class="sr-only">Buka menu navigasi</span>
            <i data-lucide="menu" class="h-5 w-5"></i>
        </button>

        <div class="min-w-0">
            <h2 class="truncate text-sm font-semibold text-[#1E293B] sm:text-base">
                @yield('page_title', 'DITISIP Office')
            </h2>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <a href="{{ route('home') }}"
           class="hidden items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#1E293B] transition hover:bg-slate-50 md:inline-flex">
            <i data-lucide="globe" class="h-3.5 w-3.5 text-[#147D75]"></i>
            <span>Beranda Web</span>
        </a>

        @auth
            {{-- Notification Bell --}}
            <div x-data="{ notifOpen: false }" class="relative">
                <button @click="notifOpen = !notifOpen"
                        type="button"
                        class="relative flex h-8 w-8 items-center justify-center rounded-md border border-[#E2E8F0] bg-white text-[#64748B] transition hover:bg-slate-50 hover:text-[#1E293B]">
                    <i data-lucide="bell" class="h-4 w-4"></i>
                    @if($unreadNotifications->count() > 0)
                        <span class="absolute -right-1 -top-1 flex h-4 w-4 items-center justify-center rounded-full bg-[#DC2626] text-[10px] font-semibold text-white">
                            {{ $unreadNotifications->count() }}
                        </span>
                    @endif
                </button>

                <div x-show="notifOpen"
                     x-cloak
                     @click.away="notifOpen = false"
                     x-transition
                     class="absolute right-0 mt-2 w-80 rounded-md border border-[#E2E8F0] bg-white shadow-md z-40 overflow-hidden">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-2.5">
                        <span class="text-xs font-semibold text-[#1E293B]">Notifikasi</span>
                        @if($unreadNotifications->count() > 0)
                            <form method="POST" action="{{ route('direktorat_office.notifications.read_all') }}">
                                @csrf
                                <button type="submit" class="text-[11px] font-medium text-[#147D75] hover:underline">
                                    Tandai dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="max-h-72 divide-y divide-[#E2E8F0] overflow-y-auto">
                        @forelse($unreadNotifications as $notif)
                            <form method="POST" action="{{ route('direktorat_office.notifications.read', $notif->id) }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 text-left transition hover:bg-slate-50">
                                    <p class="text-xs font-medium text-[#1E293B]">{{ $notif->title }}</p>
                                    <p class="mt-0.5 text-[11px] text-[#64748B] line-clamp-2">{{ $notif->message }}</p>
                                    <p class="mt-1 text-[10px] text-[#64748B]">{{ $notif->created_at->diffForHumans() }}</p>
                                </button>
                            </form>
                        @empty
                            <div class="px-4 py-6 text-center text-xs text-[#64748B]">
                                Tidak ada notifikasi baru.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- User Menu --}}
            <div x-data="{ userMenu: false }" class="relative">
                <button @click="userMenu = !userMenu"
                        class="flex items-center gap-2 rounded-md border border-[#E2E8F0] bg-white py-1 pl-2 pr-2.5 text-left transition hover:bg-slate-50">
                    <div class="flex h-6 w-6 items-center justify-center rounded bg-[#172B4D] text-[11px] font-semibold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="hidden sm:block leading-tight">
                        <div class="text-xs font-medium text-[#1E293B]">{{ auth()->user()->name }}</div>
                        <div class="text-[10px] text-[#64748B]">{{ $officeRoleLabel }}</div>
                    </div>
                    <i data-lucide="chevron-down" class="h-3.5 w-3.5 text-[#64748B]"></i>
                </button>

                <div x-show="userMenu"
                     x-cloak
                     @click.away="userMenu = false"
                     x-transition
                     class="absolute right-0 mt-2 w-44 rounded-md border border-[#E2E8F0] bg-white py-1 shadow-md z-30">
                    <a href="{{ route('direktorat_office.dashboard') }}" class="block px-3.5 py-2 text-xs text-[#1E293B] hover:bg-slate-50">
                        Dashboard Utama
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full px-3.5 py-2 text-left text-xs text-[#DC2626] hover:bg-red-50">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        @else
            <button type="button"
                    data-bs-toggle="modal"
                    data-bs-target="#loginModal"
                    class="login inline-flex items-center gap-1.5 rounded-md bg-[#172B4D] px-3.5 py-1.5 text-xs font-medium text-white transition hover:bg-slate-800">
                <span>Masuk Akun</span>
            </button>
        @endauth
    </div>
</header>
