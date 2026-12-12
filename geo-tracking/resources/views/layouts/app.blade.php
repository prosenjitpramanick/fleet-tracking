<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GeoTrack Cargo Fleet')</title>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @yield('styles')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900">
    <header class="sticky top-0 z-50 h-15 border-b border-white/10 bg-slate-900 px-4 text-white sm:px-6">
        <div class="mx-auto flex h-full max-w-[1440px] items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-base font-bold tracking-tight text-white no-underline">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-600 to-cyan-500 text-sm font-extrabold text-white shadow-sm">
                    GT
                </span>
                <span>GeoTrack Cargo Fleet</span>
            </a>

            <nav class="flex items-center gap-2">
                <a href="{{ route('home') }}"
                   class="rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('home') ? 'border-blue-400/40 bg-blue-600/30 text-white' : 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    Dash-Cam Transmitter
                </a>
                <a href="{{ route('admin.dashboard') }}"
                   class="rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('admin.dashboard') ? 'border-blue-400/40 bg-blue-600/30 text-white' : 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    Admin Fleet Panel
                </a>
                @auth
                    @if(auth()->user()->is_admin)
                        <a href="{{ route('admin.health') }}"
                           class="rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('admin.health') ? 'border-blue-400/40 bg-blue-600/30 text-white' : 'border-transparent text-slate-300 hover:bg-white/10 hover:text-white' }}">
                            System Health
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
                            @csrf
                            <button type="submit"
                                    class="cursor-pointer rounded-lg border border-white/20 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-white/15 hover:text-white">
                                Sign Out
                            </button>
                        </form>
                    @else
                        <span class="hidden rounded-lg border border-emerald-400/30 bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-200 sm:inline-flex">
                            {{ auth()->user()->vehicle_code ? auth()->user()->vehicle_code.' · ' : '' }}{{ auth()->user()->name }}
                        </span>
                        <form method="POST" action="{{ route('driver.logout') }}" class="m-0">
                            @csrf
                            <button type="submit"
                                    class="cursor-pointer rounded-lg border border-white/20 bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:bg-white/15 hover:text-white">
                                Driver Sign Out
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('driver.login') }}"
                       class="rounded-lg border px-3 py-1.5 text-sm font-medium transition {{ request()->routeIs('driver.*') ? 'border-emerald-400/40 bg-emerald-600/30 text-white' : 'border-white/20 bg-white/5 text-slate-200 hover:bg-white/15 hover:text-white' }}">
                        Driver Login
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    @yield('scripts')
</body>
</html>
