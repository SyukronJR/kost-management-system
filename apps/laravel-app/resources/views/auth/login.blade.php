<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Kost Management</title>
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
<body class="min-h-screen flex items-center justify-center p-4 text-ink antialiased bg-milky">
    <div class="w-full max-w-md bg-surface border border-line rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
        <div class="flex flex-col items-center text-center gap-2.5">
            <div class="w-12 h-12 rounded-2xl bg-mantis text-white flex items-center justify-center shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 10.5L12 3l9 7.5" />
                    <path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5" />
                    <path d="M10 21v-6h4v6" />
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-bold leading-tight">Masuk Sistem Kos</h1>
                <p class="text-xs text-muted mt-0.5">Kost Management System</p>
            </div>
        </div>

        @if($errors->any())
            <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ url('/login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium mb-1.5">Email</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="owner@kost.local"
                    class="w-full rounded-xl border border-line bg-milky px-3.5 py-2.5 text-sm focus:outline-none focus:border-mantis focus:ring-2 focus:ring-mantis/25"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-medium mb-1.5">Password</label>
                <div class="relative">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-line bg-milky pl-3.5 pr-11 py-2.5 text-sm focus:outline-none focus:border-mantis focus:ring-2 focus:ring-mantis/25"
                    >
                    <button
                        type="button"
                        onclick="togglePasswordVisibility()"
                        aria-label="Tampilkan atau sembunyikan password"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-muted hover:text-mantisDark transition"
                    >
                        <svg id="eyeOpen" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg id="eyeClosed" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                            <line x1="2" y1="2" x2="22" y2="22" />
                        </svg>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                class="w-full rounded-xl bg-mantis hover:bg-mantisDark text-white font-semibold text-sm py-2.5 shadow-sm transition"
            >
                Masuk
            </button>

            <div class="pt-1 text-center">
                <button
                    type="button"
                    onclick="toggleForgotModal(true)"
                    class="text-xs font-semibold text-mantisDark hover:underline"
                >
                    Lupa password?
                </button>
            </div>
        </form>
    </div>

    <!-- Modal Lupa Password -->
    <div id="forgotModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-sm bg-surface border border-line rounded-2xl p-6 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold">Lupa Password</h2>
                <button type="button" onclick="toggleForgotModal(false)" class="text-muted hover:text-ink text-sm font-semibold">
                    Tutup
                </button>
            </div>
            <p class="text-xs text-muted leading-relaxed">
                Untuk reset akun internal kos, hubungi <span class="font-semibold text-ink">Owner</span> atau jalankan reset via Artisan di server:
            </p>
            <div class="rounded-xl bg-milky border border-line p-3 text-[11px] font-mono text-ink overflow-x-auto">
                php artisan tinker
            </div>
            <button
                type="button"
                onclick="toggleForgotModal(false)"
                class="w-full rounded-xl bg-mantis hover:bg-mantisDark text-white font-semibold text-sm py-2 transition"
            >
                Mengerti
            </button>
        </div>
    </div>

    <script>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpen');
            const eyeClosed = document.getElementById('eyeClosed');
            if (!input) return;

            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            eyeOpen?.classList.toggle('hidden', isHidden);
            eyeClosed?.classList.toggle('hidden', !isHidden);
        }

        function toggleForgotModal(show) {
            const modal = document.getElementById('forgotModal');
            if (!modal) return;
            modal.classList.toggle('hidden', !show);
            modal.classList.toggle('flex', show);
        }
    </script>
</body>
</html>