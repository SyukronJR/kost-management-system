<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kost System')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        milky: '#FFFDF1',
                        mantis: '#59C749',
                        mantisDark: '#3FA232',
                        ink: '#162417',
                        muted: '#5B6B5C',
                        line: '#E6E2CE',
                        surface: '#FFFFFF',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-milky text-ink antialiased">
    @auth
    <div class="min-h-screen flex">
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-surface border-r border-line flex flex-col justify-between transform -translate-x-full lg:translate-x-0 transition-transform duration-200">
            <div>
                <div class="h-16 px-6 border-b border-line flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-mantis text-white font-bold flex items-center justify-center">
                         <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 10.5L12 3l9 7.5" />
                            <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
                            <path d="M10 21v-6h4v6" />
                        </svg>
                    </div>
                    <div>
                        <p class="font-semibold text-sm leading-tight">Kost System</p>
                        <p class="text-[11px] text-muted">Manajemen Kos</p>
                    </div>
                </div>

                <nav class="p-4 space-y-1 text-sm">
                    @if(in_array(auth()->user()->role, ['owner', 'staff'], true))
                        <a href="{{ route('dashboard') }}" class="flex items-center px-3.5 py-2.5 rounded-xl {{ request()->routeIs('dashboard') ? 'bg-mantis/15 text-mantisDark font-semibold border border-mantis/30' : 'text-muted hover:bg-milky hover:text-ink' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('rooms.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl {{ request()->routeIs('rooms.*') ? 'bg-mantis/15 text-mantisDark font-semibold border border-mantis/30' : 'text-muted hover:bg-milky hover:text-ink' }}">
                            Kamar
                        </a>
                        <a href="{{ route('dashboard') }}#assign-section" class="flex items-center px-3.5 py-2.5 rounded-xl text-muted hover:bg-milky hover:text-ink">
                            Assign Penghuni
                        </a>
                        <a href="{{ route('dashboard') }}#verify-section" class="flex items-center px-3.5 py-2.5 rounded-xl text-muted hover:bg-milky hover:text-ink">
                            Verifikasi Bayar
                        </a>
                        <a href="{{ route('dashboard') }}#expense-section" class="flex items-center px-3.5 py-2.5 rounded-xl text-muted hover:bg-milky hover:text-ink">
                            Pengeluaran
                        </a>
                        @if(auth()->user()->role === 'owner' && \Illuminate\Support\Facades\Route::has('reports.export.csv'))
                            <a href="{{ route('reports.export.csv') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-muted hover:bg-milky hover:text-ink">
                                Export CSV
                            </a>
                        @endif
                    @else
                        <a href="{{ route('tenant.invoices') }}" class="flex items-center px-3.5 py-2.5 rounded-xl {{ request()->routeIs('tenant.*') ? 'bg-mantis/15 text-mantisDark font-semibold border border-mantis/30' : 'text-muted hover:bg-milky hover:text-ink' }}">
                            Tagihan Saya
                        </a>
                    @endif
                </nav>
            </div>

            <div class="p-4 border-t border-line space-y-3">
                <div class="px-3 py-2.5 rounded-xl bg-milky border border-line">
                    <p class="text-xs font-semibold truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] text-muted uppercase">{{ auth()->user()->role }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-xl text-sm font-medium border border-line hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition">
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        <div id="backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/25 z-30 hidden lg:hidden"></div>

        <div class="flex-1 lg:pl-64 min-w-0">
            <header class="sticky top-0 z-20 h-16 bg-milky/90 backdrop-blur border-b border-line px-4 sm:px-6 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden px-3 py-1.5 rounded-lg border border-line bg-surface text-sm">
                        Menu
                    </button>
                    <h1 class="text-base sm:text-lg font-bold tracking-tight">@yield('title', 'Dashboard Kos')</h1>
                </div>

                @if(auth()->user()->role === 'owner' && \Illuminate\Support\Facades\Route::has('reports.export.csv'))
                    <a href="{{ route('reports.export.csv') }}" class="px-3.5 py-2 rounded-xl bg-mantis hover:bg-mantisDark text-white text-xs sm:text-sm font-semibold transition">
                        Export CSV
                    </a>
                @endif
            </header>

            <main class="p-4 sm:p-6 max-w-7xl mx-auto space-y-6">
                @if(session('success'))
                    <div class="px-4 py-3 rounded-xl bg-mantis/15 border border-mantis/40 text-mantisDark text-sm font-medium">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
            document.getElementById('backdrop')?.classList.toggle('hidden');
        }
    </script>
    @else
        @yield('content')
    @endauth
    @stack('scripts')
</body>
</html>