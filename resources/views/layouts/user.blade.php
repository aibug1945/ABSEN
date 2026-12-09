<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <title>@yield('title', 'Absensi Pegawai')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-200/70 text-slate-800 antialiased min-h-screen">
    <div class="max-w-md mx-auto min-h-screen bg-slate-50 shadow-xl flex flex-col relative pb-20">
        <!-- Top App Header -->
        <header class="bg-slate-900 text-white px-5 pt-5 pb-6 rounded-b-3xl shadow-md">
            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs text-slate-400">Halo,</p>
                    <h1 class="text-lg font-bold truncate">{{ auth()->user()->name }}</h1>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if(auth()->user()->category === \App\Models\User::CATEGORY_POS_BAKUM)
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-500/20 text-indigo-200 border border-indigo-400/30">
                            Pos Bakum
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-200 border border-amber-400/30">
                            Outsourcing
                        </span>
                    @endif
                </div>
            </div>
            @yield('header-extra')
        </header>

        <!-- Main Content -->
        <main class="flex-1 px-4 py-4 space-y-4">
            @if (session('success'))
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('warning'))
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                    {{ session('warning') }}
                </div>
            @endif
            @if (session('error'))
                <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Bottom Navigation Bar (Mobile App Style) -->
        <nav class="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-md bg-white/95 backdrop-blur border-t border-slate-200 px-3 py-2 z-40 shadow-[0_-4px_20px_rgba(15,23,42,0.06)]">
            <div class="grid grid-cols-3 gap-1">
                <a href="{{ route('user.attendance.index') }}"
                   class="flex flex-col items-center justify-center py-1.5 rounded-xl transition {{ request()->routeIs('user.attendance.*') ? 'text-emerald-600 bg-emerald-50 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                    </svg>
                    <span class="text-[11px]">Absensi</span>
                </a>
                <a href="{{ route('user.history') }}"
                   class="flex flex-col items-center justify-center py-1.5 rounded-xl transition {{ request()->routeIs('user.history') ? 'text-emerald-600 bg-emerald-50 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                    <span class="text-[11px]">Riwayat</span>
                </a>
                <a href="{{ route('user.profile') }}"
                   class="flex flex-col items-center justify-center py-1.5 rounded-xl transition {{ request()->routeIs('user.profile*') ? 'text-emerald-600 bg-emerald-50 font-semibold' : 'text-slate-500 hover:text-slate-800' }}">
                    <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    <span class="text-[11px]">Profil</span>
                </a>
            </div>
        </nav>
    </div>

    @stack('scripts')
</body>
</html>
