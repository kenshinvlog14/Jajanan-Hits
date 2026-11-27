<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JAJANAN HITS 7 - Self-Ordering Kiosk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 font-sans antialiased">
    <!-- Navbar Header -->
    <header class="bg-orange-600 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <span class="text-2xl font-black tracking-wide">JAJANAN HITS 7 🎪</span>
                <span class="text-xs bg-orange-700 px-2 py-1 rounded-md font-semibold tracking-wider">SELF-ORDERING KIOSK</span>
            </div>
            
            <!-- Navigation Links -->
            <nav class="flex items-center space-x-4">
                <a href="{{ route('kiosk.index') }}" class="px-3 py-2 rounded-lg text-sm font-bold bg-orange-700 hover:bg-orange-800 transition">Menu Makanan</a>
                <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-bold hover:bg-orange-700 transition">Dashboard</a>
                <a href="{{ route('settings') }}" class="px-3 py-2 rounded-lg text-sm font-bold hover:bg-orange-700 transition">Pengaturan</a>
                
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-lg text-sm font-bold transition">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="py-6">
        @yield('content')
    </main>
</body>
</html>