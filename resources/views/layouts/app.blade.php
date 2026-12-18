<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }} - @yield('title', 'Dashboard')</title>

    @fonts

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-100 text-gray-900 antialiased">
    <nav class="bg-white shadow-sm print:hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center h-16">
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="font-semibold text-lg text-gray-900">
                    Performance &amp; Bottleneck System
                </a>

                @auth
                    <div class="flex items-center gap-4 text-sm">
                        <a href="{{ route('dashboard') }}"
                           class="{{ request()->routeIs('dashboard') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('tasks.index') }}"
                           class="{{ request()->routeIs('tasks.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                            Daftar Tugas
                        </a>
                        <a href="{{ route('blockers.index') }}"
                           class="{{ request()->routeIs('blockers.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                            Pengajuan Blocker
                        </a>
                        @if (auth()->user()->isDirector() || auth()->user()->isHrOrHod())
                            <a href="{{ route('employees.index') }}"
                               class="{{ request()->routeIs('employees.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                                Karyawan
                            </a>
                            <a href="{{ route('mitigation.index') }}"
                               class="{{ request()->routeIs('mitigation.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                                Mitigasi &amp; Eskalasi
                            </a>
                            <a href="{{ route('reports.sla') }}"
                               class="{{ request()->routeIs('reports.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                                Laporan SLA
                            </a>
                            <a href="{{ route('audit-trail.index') }}"
                               class="{{ request()->routeIs('audit-trail.*') ? 'font-semibold text-blue-600' : 'text-gray-600 hover:text-gray-900' }}">
                                Audit Trail
                            </a>
                        @endif
                    </div>
                @endauth
            </div>

            @auth
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-600">
                        {{ auth()->user()->name }}
                        <span class="text-xs uppercase text-gray-400">({{ auth()->user()->role }})</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-sm text-red-600 hover:underline">Logout</button>
                    </form>
                </div>
            @endauth
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>
</body>

</html>
