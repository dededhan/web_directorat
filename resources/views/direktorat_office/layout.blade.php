<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DITISIP Office — Sistem Administrasi & Persuratan UNJ')</title>

    <link rel="icon" href="https://upload.wikimedia.org/wikipedia/commons/4/46/Lambang_baru_UNJ.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #F5F7FA;
            color: #1E293B;
        }
    </style>

    @stack('styles')
</head>

@guest
    @include('layout.loginpopup')
@endguest

<body class="bg-[#F5F7FA] text-[#1E293B] antialiased">
    <div x-data="{ sidebarOpen: true }" class="flex h-screen overflow-hidden bg-[#F5F7FA]">
        @include('direktorat_office.sidebar')

        <div class="flex flex-1 flex-col overflow-hidden min-w-0">
            @include('direktorat_office.navbar')

            <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6">
                <div class="mx-auto max-w-7xl space-y-5">
                    @if(session('success'))
                        <div class="flex items-center justify-between rounded-md border border-emerald-200 bg-white px-4 py-3 text-sm text-[#15803D]">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="check-circle-2" class="h-4 w-4 shrink-0"></i>
                                <span class="font-medium">{{ session('success') }}</span>
                            </div>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="flex items-center justify-between rounded-md border border-red-200 bg-white px-4 py-3 text-sm text-[#DC2626]">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i>
                                <span class="font-medium">{{ session('error') }}</span>
                            </div>
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="rounded-md border border-red-200 bg-white px-4 py-3 text-sm text-[#DC2626]">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>

</html>
