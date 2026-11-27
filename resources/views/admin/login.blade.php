<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Jajanan Hits</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FFFDF7;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-[#FFFDF7] via-[#FEF3C7]/40 to-[#FDE68A]/30">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-amber-100 overflow-hidden">
        <!-- Header Card -->
        <div class="bg-gradient-to-r from-[#5C3A21] to-[#3E2412] p-8 text-center relative overflow-hidden">
            <div class="inline-flex items-center gap-2 bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-semibold px-3 py-1 rounded-full mb-3">
                <span>🔒</span> PORTAL ADMINISTRATOR
            </div>
            <h1 class="text-2xl font-extrabold text-white tracking-tight">Jajanan Hits</h1>
            <p class="text-amber-100/80 text-sm mt-1">Masuk untuk mengelola menu, pesanan, dan data pelanggan</p>
        </div>

        <!-- Form Body -->
        <div class="p-8">
            @if ($errors->any())
                <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" class="space-y-5">
                @csrf

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-stone-700 mb-1.5">Email Admin</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="{{ old('email') }}"
                        placeholder="admin@jajananhits.com" 
                        required 
                        autofocus
                        class="w-full px-4 py-3 rounded-xl border border-stone-200 bg-stone-50/50 text-stone-800 placeholder-stone-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition"
                    >
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-semibold text-stone-700">Kata Sandi</label>
                    </div>
                    <div class="relative">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="••••••••" 
                            required
                            class="w-full px-4 py-3 rounded-xl border border-stone-200 bg-stone-50/50 text-stone-800 placeholder-stone-400 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-amber-500 transition pr-12"
                        >
                        <button 
                            type="button" 
                            onclick="togglePassword()" 
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-stone-400 hover:text-amber-600 text-sm font-medium"
                        >
                            Lihat
                        </button>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-stone-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-stone-300 text-amber-600 focus:ring-amber-500">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <button 
                    type="submit" 
                    class="w-full py-3.5 px-4 bg-[#E68A00] hover:bg-[#CC7A00] text-white font-bold rounded-full shadow-lg shadow-amber-500/25 transition duration-200 transform active:scale-[0.99]"
                >
                    Masuk ke Dashboard Admin
                </button>
            </form>

            <!-- Back to Home -->
            <div class="mt-6 pt-5 border-t border-stone-100 text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-amber-600 transition">
                    <span>←</span> Kembali ke Beranda Jajanan Hits
                </a>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const btn = event.currentTarget;
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Tutup';
            } else {
                input.type = 'password';
                btn.textContent = 'Lihat';
            }
        }
    </script>
</body>
</html>