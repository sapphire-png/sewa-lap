<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#F9FAF8] text-slate-800 flex flex-col justify-between px-6 py-6 antialiased">
    <!-- Header Brand -->
    <header class="w-full max-w-6xl mx-auto">
        <div class="inline-flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-[#064E3B] text-white flex items-center justify-center font-bold text-sm shadow-sm">
                GOR
            </div>
            <div class="leading-tight">
                <div class="font-bold text-slate-900 text-base">GOR</div>
                <div class="text-xs text-[#064E3B]">Sistem Reservasi &amp; Operasional Lapangan</div>
            </div>
        </div>
    </header>

    <!-- Card Login -->
    <main class="w-full max-w-md mx-auto my-auto py-8">
        <div class="bg-white border border-slate-200/90 rounded-2xl p-8 shadow-xs">
            <h1 class="text-2xl font-bold text-slate-900 mb-6">Masuk ke Akun</h1>

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="{{ old('username') }}"
                        placeholder="Masukkan username"
                        required
                        autofocus
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#064E3B] focus:outline-none focus:ring-2 focus:ring-[#064E3B]/15"
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                    </div>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan kata sandi"
                            required
                            class="w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-10 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#064E3B] focus:outline-none focus:ring-2 focus:ring-[#064E3B]/15"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600"
                        >
                            <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="w-full mt-2 rounded-lg bg-[#064E3B] hover:bg-[#053e2f] text-white font-semibold text-sm py-2.5 transition cursor-pointer"
                >
                    Masuk
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
                Belum punya akun penyewa?
                <a href="{{ route('register') }}" class="font-semibold text-[#064E3B] hover:underline">
                    Daftar akun baru
                </a>
            </div>
        </div>

        <!-- Jam Operasional -->
        <div class="mt-6 flex items-center justify-between text-xs text-slate-500 px-1">
            <span class="text-[#064E3B] font-medium">Jam Operasional Harian</span>
            <span class="font-mono font-semibold text-slate-700">07:00 - 23:00 WIB</span>
        </div>
    </main>

    <div class="h-2"></div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>