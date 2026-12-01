<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Jajanan Hits - Modern Food Experience</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            dark: '#1e1b18',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Midtrans Snap Production -->
    @php
        $rawMidtransClientKey = (string) (config('services.midtrans.client_key') ?: env('MIDTRANS_CLIENT_KEY', ''));
        $midtransClientKey = trim($rawMidtransClientKey, " \t\n\r\0\x0B\"'");
        $midtransClientKey = preg_replace('/\s+/', '', $midtransClientKey);
        $midtransClientKey = preg_replace('/^Mid-client[\s:-]+(Mid-client-)/i', '$1', $midtransClientKey);
    @endphp
    @if($midtransClientKey !== '')
        <script src="https://app.midtrans.com/snap/snap.js" data-client-key="{{ $midtransClientKey }}"></script>
    @endif

    <style>
        body { font-family: 'Inter', sans-serif; background-color: #FFFDF7; }
        .hero-gradient {
            background: radial-gradient(circle at top right, rgba(251, 191, 36, 0.15), transparent 50%),
                        radial-gradient(circle at bottom left, rgba(217, 119, 6, 0.1), transparent 50%);
        }
        @keyframes slideIn {
            from { transform: translateY(100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .animate-slide-in { animation: slideIn 0.3s ease-out forwards; }
    </style>
</head>
<body class="bg-[#FFFDF7] text-slate-800 min-h-screen flex flex-col justify-between hero-gradient selection:bg-amber-500 selection:text-white">

    <!-- ================= FLOATING TOAST NOTIFICATION ================= -->
    <div id="toast-container" class="fixed bottom-6 right-6 z-50 space-y-3 pointer-events-none"></div>

    <!-- ================= NAVBAR ================= -->
    <nav class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-amber-100 shadow-sm transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <div class="flex items-center space-x-3 cursor-pointer group" onclick="switchTab('beranda')">
                    <div class="relative w-12 h-12 rounded-2xl overflow-hidden border border-amber-200 bg-amber-50 flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform shrink-0">
                        <img id="navbar-logo-img"
                             src="{{ asset('Gemini_Generated_Image_6r853z6r853z6r85-Photoroom.png') }}"
                             onerror="this.src='https://placehold.co/100x100/f59e0b/ffffff?text=JH'"
                             alt="Logo Jajanan Hits"
                             class="w-full h-full object-contain p-1">
                    </div>
                    <div>
                        <span class="text-2xl font-black tracking-tight bg-gradient-to-r from-amber-600 via-amber-700 to-amber-500 bg-clip-text text-transparent">Jajanan Hits</span>
                    </div>
                </div>

                <!-- Navigation Links Center -->
                <div class="hidden md:flex items-center space-x-1 bg-amber-50/80 p-1.5 rounded-full border border-amber-200/60 shadow-inner">
                    <button onclick="switchTab('beranda')" id="nav-beranda" class="nav-btn px-4 py-2 rounded-full text-xs font-semibold transition-all duration-200 text-amber-700 bg-white shadow-sm">
                        <i class="fa-solid fa-house mr-1 text-amber-500"></i> Beranda
                    </button>
                    <button onclick="switchTab('menu')" id="nav-menu" class="nav-btn px-4 py-2 rounded-full text-xs font-semibold transition-all duration-200 text-slate-600 hover:text-amber-600">
                        <i class="fa-solid fa-bowl-food mr-1 text-amber-500"></i> Menu
                    </button>
                    <button onclick="switchTab('rincian')" id="nav-rincian" class="nav-btn px-4 py-2 rounded-full text-xs font-semibold transition-all duration-200 text-slate-600 hover:text-amber-600 relative">
                        <i class="fa-solid fa-receipt mr-1 text-amber-500"></i> Rincian
                        <span id="cart-badge" class="hidden absolute -top-1 -right-1 bg-amber-600 text-white text-[10px] font-extrabold w-5 h-5 rounded-full flex items-center justify-center border-2 border-white animate-pulse">0</span>
                    </button>
                    <button onclick="switchTab('feedback')" id="nav-feedback" class="nav-btn px-4 py-2 rounded-full text-xs font-semibold transition-all duration-200 text-slate-600 hover:text-amber-600">
                        <i class="fa-solid fa-comments mr-1 text-amber-500"></i> Feedback
                    </button>
                    <button onclick="switchTab('pengaturan')" id="nav-pengaturan" class="nav-btn px-4 py-2 rounded-full text-xs font-semibold transition-all duration-200 text-slate-600 hover:text-amber-600">
                        <i class="fa-solid fa-user-gear mr-1 text-amber-500"></i> Data Diri
                    </button>

                    @auth
                        @if((auth()->user()->role ?? '') === 'admin' || (bool) (auth()->user()->is_admin ?? false))
                            <a href="{{ route('admin.traffic') }}" class="px-4 py-2 rounded-full text-xs font-bold transition-all duration-200 bg-slate-900 text-amber-400 hover:bg-slate-800 shadow-sm">
                                <i class="fa-solid fa-chart-line mr-1"></i> Admin Traffic
                            </a>
                        @endif
                    @endauth
                </div>

                <!-- Auth Buttons Right / Profile Icon -->
                <div class="hidden sm:flex items-center space-x-2.5">
                    @auth
                        <div onclick="switchTab('pengaturan')" class="flex items-center gap-3 bg-amber-50 border border-amber-200 px-4 py-2 rounded-full shadow-sm cursor-pointer hover:bg-amber-100 transition">
                            <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-amber-600 to-amber-400 flex items-center justify-center text-white font-bold text-xs shadow">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                            <div class="text-left">
                                <span class="block text-xs font-bold text-slate-800 leading-tight">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] text-amber-600 font-semibold">
                                    {{ ((auth()->user()->role ?? '') === 'admin' || (bool) (auth()->user()->is_admin ?? false)) ? 'Administrator' : 'Member Aktif' }}
                                </span>
                            </div>
                            <form action="{{ route('logout') }}" method="POST" class="inline ml-2" onsubmit="event.stopPropagation();">
                                @csrf
                                <button type="submit" title="Keluar" class="text-slate-400 hover:text-red-500 text-xs p-1 transition-colors">
                                    <i class="fa-solid fa-power-off"></i>
                                </button>
                            </form>
                        </div>
                    @else
                        <button onclick="openModal('adminLoginModal')" title="Portal Admin" class="px-4 py-2.5 rounded-full bg-slate-900 hover:bg-slate-800 text-amber-400 font-bold text-xs shadow-sm active:scale-95 transition-all duration-200 flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved"></i> Admin
                        </button>
                        <button onclick="openModal('loginModal')" class="px-5 py-2.5 rounded-full border-2 border-amber-500 text-amber-600 font-bold text-sm hover:bg-amber-50 active:scale-95 transition-all duration-200">
                            Masuk
                        </button>
                        <button onclick="openModal('signupModal')" class="px-5 py-2.5 rounded-full bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold text-sm shadow-md shadow-amber-500/20 hover:shadow-lg active:scale-95 transition-all duration-200">
                            Daftar
                        </button>
                    @endauth
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center">
                    <button onclick="toggleMobileMenu()" class="text-slate-700 hover:text-amber-600 p-2">
                        <i class="fa-solid fa-bars text-2xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-b border-amber-100 px-4 pt-2 pb-6 space-y-2">
            <button onclick="switchTab('beranda'); toggleMobileMenu()" class="w-full text-left px-4 py-3 rounded-xl font-medium text-amber-700 bg-amber-50">Beranda</button>
            <button onclick="switchTab('menu'); toggleMobileMenu()" class="w-full text-left px-4 py-3 rounded-xl font-medium text-slate-700 hover:bg-amber-50">Menu Makanan</button>
            <button onclick="switchTab('rincian'); toggleMobileMenu()" class="w-full text-left px-4 py-3 rounded-xl font-medium text-slate-700 hover:bg-amber-50">Rincian Pemesanan</button>
            <button onclick="switchTab('feedback'); toggleMobileMenu()" class="w-full text-left px-4 py-3 rounded-xl font-medium text-slate-700 hover:bg-amber-50">Feedback & Ulasan</button>
            <button onclick="switchTab('pengaturan'); toggleMobileMenu()" class="w-full text-left px-4 py-3 rounded-xl font-medium text-slate-700 hover:bg-amber-50">Data Diri & Pengaturan</button>

            @auth
                @if((auth()->user()->role ?? '') === 'admin' || (bool) (auth()->user()->is_admin ?? false))
                    <a href="{{ route('admin.traffic') }}" class="block w-full text-left px-4 py-3 rounded-xl font-bold text-amber-400 bg-slate-900">
                        <i class="fa-solid fa-chart-line mr-2"></i> Dashboard Admin Traffic
                    </a>
                @endif
            @endauth

            <div class="pt-4 border-t border-slate-100 space-y-2">
                @auth
                    <form action="{{ route('logout') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit" class="w-full py-2.5 text-center font-bold text-white bg-red-500 rounded-xl">Keluar</button>
                    </form>
                @else
                    <div class="flex gap-3">
                        <button onclick="openModal('loginModal'); toggleMobileMenu()" class="w-1/2 py-2.5 text-center font-bold text-amber-600 border border-amber-500 rounded-xl">Masuk</button>
                        <button onclick="openModal('signupModal'); toggleMobileMenu()" class="w-1/2 py-2.5 text-center font-bold text-white bg-amber-500 rounded-xl">Daftar</button>
                    </div>
                    <button onclick="openModal('adminLoginModal'); toggleMobileMenu()" class="w-full py-2.5 text-center font-bold text-amber-400 bg-slate-900 rounded-xl text-xs">
                        <i class="fa-solid fa-shield-halved mr-1"></i> Masuk sebagai Admin
                    </button>
                @endauth
            </div>
        </div>
    </nav>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full">

        <!-- TAB 1: BERANDA / DASHBOARD -->
        <section id="tab-beranda" class="tab-content space-y-12">
            <div class="relative rounded-3xl overflow-hidden bg-amber-900 text-white shadow-2xl p-8 sm:p-12 lg:p-16 group">
                <div class="absolute inset-0 z-0 grid grid-cols-2 sm:grid-cols-3 grid-rows-3 sm:grid-rows-2 gap-1.5 opacity-75">
                    <img src="https://cdn.antaranews.com/cache/1200x800/2021/11/04/Dimsum-Salmon.jpg.webp" alt="Dimsum" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <img src="https://asset.kompas.com/crops/M9kJTmXxic3XRvCmyQ8sQ3keALc=/0x0:1920x1280/1200x800/data/photo/2021/01/04/5ff2caec5696b.jpg" alt="Risol" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <img src="https://www.bimoli.com/images/dapuribu/resep-panada_003754396_2.jpg" alt="Panada Ikan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <img src="https://cdn1-production-images-kly.akamaized.net/OVqmGO5qnLzVZJRysGtLmibhL8Q=/1200x675/smart/filters:quality(75):strip_icc():format(jpeg)/kly-media-production/medias/2338162/original/030676300_1534997231-tupperware_dot_co_dot_id.jpg" alt="Pastel" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <img src="https://asset.kompas.com/crops/r7t6Ib8XNUEVtmBZ-VQ0vHgd0fk=/0x0:698x465/1200x800/data/photo/2021/03/16/6050217084fc5.jpg" alt="Tahu Isi" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                    <img src="https://www.dapurkintamani.com/wp-content/uploads/2022/01/kroket-kentang-isi-daging.webp" alt="Kroket" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                </div>

                <div class="absolute inset-0 z-0 bg-gradient-to-r from-amber-950/95 via-amber-800/80 to-amber-600/45"></div>

                <div class="relative z-10 max-w-2xl space-y-6">
                    <span class="inline-flex items-center gap-2 bg-amber-950/50 backdrop-blur-md px-4 py-1.5 rounded-full text-xs font-semibold tracking-wide uppercase text-amber-200 border border-amber-300/30">
                        <i class="fa-solid fa-star text-amber-300"></i> Cita Rasa Otentik & Premium
                    </span>
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-tight drop-shadow-sm">
                        Camilan Lezat, Dibuat Sepenuh Hati.
                    </h1>
                    <p class="text-amber-50/95 text-base sm:text-lg leading-relaxed drop-shadow-sm">
                        Nikmati kelezatan aneka kudapan tradisional dan modern kualitas premium. Diproses secara higienis menggunakan bahan-bahan segar pilihan untuk menemani momen berharga Anda.
                    </p>
                    <div class="pt-4 flex flex-wrap gap-4">
                        <button onclick="switchTab('menu')" class="bg-white text-amber-700 font-bold px-8 py-4 rounded-2xl shadow-xl hover:bg-amber-50 active:scale-95 transition-all duration-200 flex items-center gap-3">
                            <i class="fa-solid fa-utensils"></i> Lihat Menu Makanan
                        </button>
                        <button onclick="switchTab('feedback')" class="bg-amber-950/50 backdrop-blur-md border border-white/30 text-white font-semibold px-6 py-4 rounded-2xl hover:bg-amber-900/70 active:scale-95 transition-all duration-200 flex items-center gap-2">
                            <i class="fa-solid fa-comments"></i> Ulasan Pelanggan
                        </button>
                    </div>
                </div>
            </div>

            <!-- Deskripsi & Info Resto -->
            <div class="max-w-4xl mx-auto text-center space-y-6 py-6">
                <div class="flex items-center justify-center gap-3">
                    <span class="w-8 h-1 bg-amber-500 rounded-full"></span>
                    <h2 class="text-xs font-extrabold uppercase tracking-widest text-amber-600">Tentang Jajanan Kami</h2>
                    <span class="w-8 h-1 bg-amber-500 rounded-full"></span>
                </div>
                <h3 class="text-3xl sm:text-4xl font-extrabold text-slate-900 leading-tight">Pengalaman Kuliner Terbaik dengan Cita Rasa Tradisional</h3>
                <p class="text-slate-600 leading-relaxed text-base sm:text-lg max-w-3xl mx-auto">
                    Jajanan Hits menyajikan beraneka ragam kudapan terbaik seperti Dimsum, Risol, Panada Ikan, dan hidangan unggulan lainnya. Kami mengombinasikan resep warisan kuliner Nusantara dengan standar penyajian restoran modern.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-6">
                    <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm text-center hover:shadow-md transition-shadow">
                        <div class="text-3xl font-black text-amber-600 mb-1">100%</div>
                        <div class="text-xs font-semibold text-slate-500">Bahan Halal & Segar</div>
                    </div>
                    <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm text-center hover:shadow-md transition-shadow">
                        <div class="text-3xl font-black text-amber-600 mb-1">4.9 ★</div>
                        <div class="text-xs font-semibold text-slate-500">Ulasan Pelanggan</div>
                    </div>
                    <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm text-center hover:shadow-md transition-shadow">
                        <div class="text-3xl font-black text-amber-600 mb-1">&lt; 20 Mins</div>
                        <div class="text-xs font-semibold text-slate-500">Penyajian Cepat</div>
                    </div>
                </div>
            </div>

            <!-- Showcase Menu Utama -->
            <div class="space-y-6 pt-4">
                <div class="flex justify-between items-end">
                    <div>
                        <h3 class="text-2xl font-extrabold text-slate-900">Menu Unggulan Favorit</h3>
                        <p class="text-slate-500 text-sm">Kudapan paling populer pilihan para pelanggan kami.</p>
                    </div>
                    <button onclick="switchTab('menu')" class="text-amber-600 font-bold hover:text-amber-700 text-sm flex items-center gap-2 group">
                        Lihat Semua Menu <i class="fa-solid fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="group relative rounded-3xl overflow-hidden shadow-lg border border-amber-100 bg-white transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl">
                        <div class="h-64 overflow-hidden relative">
                            <img src="https://cdn.antaranews.com/cache/1200x800/2021/11/04/Dimsum-Salmon.jpg.webp" alt="Dimsum" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <span class="absolute top-4 left-4 bg-amber-500 text-white font-bold text-xs px-3 py-1 rounded-full shadow-md">Best Seller</span>
                        </div>
                        <div class="p-6 space-y-2">
                            <div class="flex justify-between items-center">
                                <h4 class="text-lg font-bold text-slate-800">Dimsum</h4>
                                <span class="text-amber-600 font-black">Rp 3.500</span>
                            </div>
                        </div>
                    </div>

                    <div class="group relative rounded-3xl overflow-hidden shadow-lg border border-amber-100 bg-white transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl">
                        <div class="h-64 overflow-hidden relative">
                            <img src="https://asset.kompas.com/crops/M9kJTmXxic3XRvCmyQ8sQ3keALc=/0x0:1920x1280/1200x800/data/photo/2021/01/04/5ff2caec5696b.jpg" alt="Risol" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <span class="absolute top-4 left-4 bg-amber-600 text-white font-bold text-xs px-3 py-1 rounded-full shadow-md">Best Seller</span>
                        </div>
                        <div class="p-6 space-y-2">
                            <div class="flex justify-between items-center">
                                <h4 class="text-lg font-bold text-slate-800">Risol</h4>
                                <span class="text-amber-600 font-black">Rp 3.500</span>
                            </div>
                        </div>
                    </div>

                    <div class="group relative rounded-3xl overflow-hidden shadow-lg border border-amber-100 bg-white transition-all duration-300 hover:-translate-y-1.5 hover:shadow-2xl">
                        <div class="h-64 overflow-hidden relative">
                            <img src="https://www.bimoli.com/images/dapuribu/resep-panada_003754396_2.jpg" alt="Panada Ikan" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                            <span class="absolute top-4 left-4 bg-amber-500 text-white font-bold text-xs px-3 py-1 rounded-full shadow-md">Best Seller</span>
                        </div>
                        <div class="p-6 space-y-2">
                            <div class="flex justify-between items-center">
                                <h4 class="text-lg font-bold text-slate-800">Panada Ikan</h4>
                                <span class="text-amber-600 font-black">Rp 3.500</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: MENU MAKANAN -->
        <section id="tab-menu" class="tab-content hidden space-y-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-amber-200/80 pb-6">
                <div>
                    <h2 class="text-3xl font-extrabold text-slate-900">Daftar Menu Makanan</h2>
                    <p class="text-slate-500 text-sm">Pilih makanan favorit Anda dan tentukan opsi tipe pemesanan di bawah.</p>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="relative w-full sm:w-64">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                            <i class="fa-solid fa-search"></i>
                        </span>
                        <input type="text" id="menu-search" oninput="filterMenu()" placeholder="Cari menu lezat..." class="w-full pl-10 pr-4 py-2.5 bg-white rounded-xl border border-amber-200 focus:outline-none focus:border-amber-500 text-xs shadow-sm">
                    </div>
                    <div class="bg-amber-100/70 p-1.5 rounded-2xl border border-amber-200 flex items-center">
                        <button id="btn-dinein" onclick="setOrderType('Dine In')" class="px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 text-slate-600 hover:text-amber-700">
                            <i class="fa-solid fa-utensils mr-1"></i> Dine In
                        </button>
                        <button id="btn-takeaway" onclick="setOrderType('Take Away')" class="px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 bg-amber-600 text-white shadow-md">
                            <i class="fa-solid fa-bag-shopping mr-1"></i> Take Away
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8" id="menu-grid"></div>
        </section>

        <!-- TAB 3: RINCIAN PEMESANAN & PEMBAYARAN -->
        <section id="tab-rincian" class="tab-content hidden space-y-8">
            <div class="border-b border-amber-200/80 pb-4">
                <h2 class="text-3xl font-extrabold text-slate-900">Rincian Pemesanan & Pembayaran</h2>
                <p class="text-slate-500 text-sm">Periksa kembali item pesanan Anda serta selesaikan metode pembayaran.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-4">
                    <div class="bg-white rounded-3xl p-6 border border-amber-100 shadow-sm space-y-4">
                        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                            <h3 class="font-bold text-slate-800 text-lg">Item Yang Dipesan</h3>
                            <span id="order-type-badge" class="bg-amber-100 text-amber-800 text-xs font-extrabold px-3 py-1 rounded-full border border-amber-200">
                                Tipe: Take Away
                            </span>
                        </div>

                        <div id="cart-items-container" class="space-y-4"></div>

                        <div id="empty-cart-msg" class="py-12 text-center text-slate-400">
                            <i class="fa-solid fa-basket-shopping text-5xl text-amber-200 mb-3 animate-bounce"></i>
                            <p class="text-sm font-medium">Keranjang belanja Anda masih kosong.</p>
                            <button onclick="switchTab('menu')" class="mt-4 px-5 py-2.5 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white rounded-xl text-xs font-bold transition shadow-md">Pilih Menu Sekarang</button>
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-3xl p-6 border border-amber-100 shadow-md space-y-6">
                        <h3 class="font-bold text-slate-800 text-lg border-b border-slate-100 pb-3">Ringkasan Pembayaran</h3>

                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Pesanan</span>
                                <span id="subtotal-val" class="font-semibold">Rp 0</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Biaya Layanan/Packing</span>
                                <span id="service-val" class="font-semibold">Rp 2.000</span>
                            </div>
                            <div class="border-t border-slate-100 pt-3 flex justify-between text-base font-black text-slate-900">
                                <span>Total Bayar</span>
                                <span id="total-val" class="text-amber-600">Rp 0</span>
                            </div>
                        </div>

                        <div class="space-y-3 pt-2">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Metode Pembayaran (Midtrans)</label>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" onclick="setPaymentMethod('qris')" id="pay-qris" class="pay-btn p-3 rounded-2xl border-2 border-amber-500 bg-amber-50 text-center flex flex-col items-center gap-1 transition-all">
                                    <i class="fa-solid fa-qrcode text-lg text-amber-600"></i>
                                    <span class="text-[11px] font-bold">QRIS</span>
                                </button>
                                <button type="button" onclick="setPaymentMethod('cash')" id="pay-cash" class="pay-btn p-3 rounded-2xl border border-slate-200 text-center flex flex-col items-center gap-1 hover:border-amber-300 transition-all">
                                    <i class="fa-solid fa-money-bill-wave text-lg text-slate-500"></i>
                                    <span class="text-[11px] font-bold text-slate-700">Tunai</span>
                                </button>
                                <button type="button" onclick="setPaymentMethod('transfer')" id="pay-transfer" class="pay-btn p-3 rounded-2xl border border-slate-200 text-center flex flex-col items-center gap-1 hover:border-amber-300 transition-all">
                                    <i class="fa-solid fa-building-columns text-lg text-slate-500"></i>
                                    <span class="text-[11px] font-bold text-slate-700">Transfer</span>
                                </button>
                            </div>
                        </div>

                        <button type="button" id="btn-pay-now" onclick="processOrder()" class="w-full py-4 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold text-sm rounded-2xl shadow-lg shadow-amber-500/30 hover:shadow-xl active:scale-95 transition-all duration-200">
                            Konfirmasi & Bayar Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 4: FEEDBACK & ULASAN PELANGGAN -->
        <section id="tab-feedback" class="tab-content hidden space-y-8">
            <div class="border-b border-amber-200/80 pb-4">
                <h2 class="text-3xl font-extrabold text-slate-900">Feedback & Ulasan Pelanggan</h2>
                <p class="text-slate-500 text-sm">Bagikan pengalaman kuliner Anda atau lihat testimoni dari pelanggan setia Jajanan Hits.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-1 bg-white rounded-3xl p-6 border border-amber-100 shadow-md space-y-6 h-fit">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white font-bold shadow-md">
                            <i class="fa-solid fa-pen-nib"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800 text-base">Tulis Ulasan Anda</h3>
                            <p class="text-xs text-slate-500">Masukan Anda sangat berarti bagi kami</p>
                        </div>
                    </div>

                    <form onsubmit="submitFeedback(event)" class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-700 uppercase">Nama Lengkap</label>
                            <input type="text" id="fb-name" required value="{{ auth()->check() ? auth()->user()->name : '' }}" placeholder="Masukkan nama Anda" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm">
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-700 uppercase">Rating Pelayanan & Makanan</label>
                            <div class="flex gap-2 text-2xl text-amber-400 cursor-pointer" id="star-container">
                                <i class="fa-solid fa-star hover:scale-110 transition-transform" onclick="setRating(1)" id="star-1"></i>
                                <i class="fa-solid fa-star hover:scale-110 transition-transform" onclick="setRating(2)" id="star-2"></i>
                                <i class="fa-solid fa-star hover:scale-110 transition-transform" onclick="setRating(3)" id="star-3"></i>
                                <i class="fa-solid fa-star hover:scale-110 transition-transform" onclick="setRating(4)" id="star-4"></i>
                                <i class="fa-solid fa-star hover:scale-110 transition-transform" onclick="setRating(5)" id="star-5"></i>
                                <input type="hidden" id="fb-rating" value="5">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-slate-700 uppercase">Pesan / Komentar</label>
                            <textarea id="fb-message" required rows="4" placeholder="Contoh: Dimsum dan risolnya enak banget, pelayanan cepat!" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm"></textarea>
                        </div>

                        <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/20 hover:shadow-xl active:scale-95 transition-all duration-200">
                            Kirim Ulasan Sekarang
                        </button>
                    </form>
                </div>

                <div class="lg:col-span-2 space-y-4">
                    <div class="flex justify-between items-center bg-white px-6 py-4 rounded-2xl border border-amber-100 shadow-sm">
                        <span class="font-bold text-slate-800 text-sm">Semua Ulasan Pelanggan</span>
                        <span class="text-xs bg-amber-100 text-amber-800 font-bold px-3 py-1 rounded-full" id="fb-count">2 Ulasan</span>
                    </div>

                    <div id="feedback-list-container" class="space-y-4"></div>
                </div>
            </div>
        </section>

        <!-- TAB 5: PENGATURAN / DATA DIRI -->
        <section id="tab-pengaturan" class="tab-content hidden space-y-8">
            <div class="border-b border-amber-200/80 pb-4">
                <h2 class="text-3xl font-extrabold text-slate-900">Pengaturan & Data Diri</h2>
                <p class="text-slate-500 text-sm">Kelola informasi akun dan alamat pengiriman Anda.</p>
            </div>

            <div class="max-w-3xl mx-auto bg-white rounded-3xl p-8 border border-amber-100 shadow-md">
                <form onsubmit="saveProfile(event)" class="space-y-6">
                    <div class="flex items-center gap-6 pb-6 border-b border-slate-100">
                        <div class="w-20 h-20 rounded-full bg-gradient-to-tr from-amber-500 to-amber-300 flex items-center justify-center text-white text-3xl font-black shadow-lg">
                            <i class="fa-solid fa-user"></i>
                        </div>
                        <div>
                            <h3 id="profile-display-name" class="text-xl font-bold text-slate-800">{{ auth()->check() ? auth()->user()->name : 'Pelanggan Setia' }}</h3>
                            <p class="text-xs text-slate-500">Member Premium Jajanan Hits</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-700 uppercase">Nama Lengkap</label>
                            <input type="text" id="prof-nama" value="{{ auth()->check() ? auth()->user()->name : 'Ahmad Rizky' }}" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-700 uppercase">Alamat Email</label>
                            <input type="email" id="prof-email" value="{{ auth()->check() ? auth()->user()->email : 'rizky@example.com' }}" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-700 uppercase">Nomor WhatsApp / HP</label>
                            <input type="tel" id="prof-hp" value="081234567890" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm">
                        </div>
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-700 uppercase">Catatan Pengiriman</label>
                            <input type="text" id="prof-catatan" value="Bungkus rapat" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200 text-sm">
                        </div>
                    </div>

                    <div class="pt-6 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/20 hover:shadow-xl active:scale-95 transition-all duration-200">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </section>

    </main>

    <!-- ================= FOOTER ================= -->
    <footer class="bg-white border-t border-amber-100 mt-16 py-8 text-center text-slate-500 text-xs">
        <div class="max-w-7xl mx-auto px-4 space-y-2">
            <p class="font-bold text-slate-700 text-sm">Jajanan Hits — Modern Food Experience &copy; 2026</p>
            <p>Dibuat sepenuh hati untuk menyajikan kuliner terbaik Nusantara.</p>
        </div>
    </footer>

    <!-- ================= MODAL AUTH ================= -->
    <div id="authModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4 transition-opacity">
        <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden relative shadow-2xl transform transition-transform scale-100 border border-amber-100">
            <button type="button" onclick="closeModal()" class="absolute top-5 right-5 z-20 w-8 h-8 rounded-full bg-slate-100/80 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div id="modal-content-container"></div>
        </div>
    </div>

    <!-- ================= MODAL PEMBAYARAN MIDTRANS QRIS & TRANSFER ================= -->
    <div id="paymentGatewayModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full overflow-hidden shadow-2xl border border-amber-200 animate-slide-in">
            <!-- Header Midtrans Style -->
            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-amber-950 px-6 py-5 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500/20 border border-amber-400/40 flex items-center justify-center text-amber-400">
                        <i class="fa-solid fa-shield-halved text-lg"></i>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase tracking-widest text-amber-300 font-bold block">Midtrans Payment Gateway</span>
                        <h3 id="pg-title" class="text-base font-black">Pembayaran QRIS</h3>
                    </div>
                </div>
                <button type="button" onclick="closePaymentGatewayModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xs transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Body -->
            <div id="pg-body" class="p-6 space-y-5"></div>
        </div>
    </div>

    <!-- ================= JAVASCRIPT LOGIC ================= -->
    <script>
        let currentTab = 'beranda';
        let orderType = 'Take Away';
        let paymentMethod = 'qris';
        let cart = [];
        let isProcessingOrder = false;

        const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        let menuItems = [
            { id: 1, name: 'Dimsum', price: 3500, image: 'https://cdn.antaranews.com/cache/1200x800/2021/11/04/Dimsum-Salmon.jpg.webp', desc: 'Dimsum lembut isi ayam & udang segar.' },
            { id: 2, name: 'Risol', price: 3500, image: 'https://asset.kompas.com/crops/M9kJTmXxic3XRvCmyQ8sQ3keALc=/0x0:1920x1280/1200x800/data/photo/2021/01/04/5ff2caec5696b.jpg', desc: 'Risol ragout sayur dan ayam crispy di luar.' },
            { id: 3, name: 'Panada Ikan', price: 3500, image: 'https://www.bimoli.com/images/dapuribu/resep-panada_003754396_2.jpg', desc: 'Roti goreng khas dengan isian ikan pedas manis.' },
            { id: 4, name: 'Pastel', price: 3500, image: 'https://cdn1-production-images-kly.akamaized.net/OVqmGO5qnLzVZJRysGtLmibhL8Q=/1200x675/smart/filters:quality(75):strip_icc():format(jpeg)/kly-media-production/medias/2338162/original/030676300_1534997231-tupperware_dot_co_dot_id.jpg', desc: 'Gorengan renyah berbentuk setengah lingkaran berisi tumisan bihun, sayuran, dan irisan telur rebus.' },
            { id: 5, name: 'Tahu Isi', price: 3500, image: 'https://asset.kompas.com/crops/r7t6Ib8XNUEVtmBZ-VQ0vHgd0fk=/0x0:698x465/1200x800/data/photo/2021/03/16/6050217084fc5.jpg', desc: 'Tahu goreng berbalut tepung renyah dengan isian tumisan sayuran (tauge, kol, wortel) atau daging cincang di dalamnya.' },
            { id: 6, name: 'Kroket', price: 3500, image: 'https://www.dapurkintamani.com/wp-content/uploads/2022/01/kroket-kentang-isi-daging.webp', desc: 'Camilan kentang tumbuk lembut berbalut tepung panir renyah dengan isian ragout ayam dan sayuran yang gurih.' }
        ];

        let feedbacks = [
            { name: 'Siti Rahma', rating: 5, comment: 'Dimsumnya juara banget! Hangat dan sausnya pas.', date: '12 Nov 2026' },
            { name: 'Budi Santoso', rating: 5, comment: 'Pelayanan cepat dan ramah. Recommended buat nongkrong.', date: '10 Nov 2026' }
        ];

        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            const bgClass = type === 'success' ? 'bg-slate-900 text-white border-amber-500' : 'bg-red-600 text-white border-red-400';
            const icon = type === 'success' ? 'fa-circle-check text-amber-400' : 'fa-circle-exclamation text-white';

            toast.className = `pointer-events-auto flex items-center gap-3 px-5 py-3.5 rounded-2xl shadow-xl border-l-4 text-xs font-bold animate-slide-in ${bgClass}`;
            toast.innerHTML = `<i class="fa-solid ${icon} text-base"></i><span>${message}</span>`;

            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                toast.style.transition = 'all 0.3s ease';
                setTimeout(() => toast.remove(), 300);
            }, 4500);
        }

        function switchTab(tabId) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
            const targetTab = document.getElementById(`tab-${tabId}`);
            if (targetTab) targetTab.classList.remove('hidden');

            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('text-amber-700', 'bg-white', 'shadow-sm');
                btn.classList.add('text-slate-600');
            });
            const activeNav = document.getElementById(`nav-${tabId}`);
            if (activeNav) {
                activeNav.classList.remove('text-slate-600');
                activeNav.classList.add('text-amber-700', 'bg-white', 'shadow-sm');
            }
            currentTab = tabId;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }

        function renderMenu(itemsToRender = menuItems) {
            const grid = document.getElementById('menu-grid');
            if (!grid) return;

            if (itemsToRender.length === 0) {
                grid.innerHTML = `<div class="col-span-full py-12 text-center text-slate-400"><i class="fa-solid fa-face-frown text-4xl mb-2 text-amber-300"></i><p>Menu tidak ditemukan.</p></div>`;
                return;
            }

            grid.innerHTML = itemsToRender.map(item => `
                <div class="bg-white rounded-3xl overflow-hidden border border-amber-100 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                    <div>
                        <div class="h-48 overflow-hidden relative">
                            <img src="${item.image}" onerror="this.src='https://placehold.co/600x400/f59e0b/ffffff?text=Jajanan+Hits'" alt="${item.name}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <span class="absolute top-3 left-3 bg-amber-500 text-white font-bold text-[10px] px-2.5 py-1 rounded-full shadow">Favorit</span>
                        </div>
                        <div class="p-6 space-y-2">
                            <h4 class="text-lg font-bold text-slate-800">${item.name}</h4>
                            <p class="text-xs text-slate-500 line-clamp-2">${item.desc}</p>
                        </div>
                    </div>
                    <div class="p-6 pt-0 flex items-center justify-between">
                        <span class="text-amber-600 font-black">Rp ${item.price.toLocaleString('id-ID')}</span>
                        <button type="button" onclick="addToCart(${item.id})" class="px-4 py-2.5 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white text-xs font-bold rounded-xl shadow-md transition">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function filterMenu() {
            const query = document.getElementById('menu-search').value.toLowerCase();
            const filtered = menuItems.filter(m => m.name.toLowerCase().includes(query) || m.desc.toLowerCase().includes(query));
            renderMenu(filtered);
        }

        function setOrderType(type) {
            orderType = type;
            const btnDine = document.getElementById('btn-dinein');
            const btnTake = document.getElementById('btn-takeaway');
            const badge = document.getElementById('order-type-badge');

            if (type === 'Dine In') {
                btnDine.className = "px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 bg-amber-600 text-white shadow-md";
                btnTake.className = "px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 text-slate-600 hover:text-amber-700";
            } else {
                btnTake.className = "px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 bg-amber-600 text-white shadow-md";
                btnDine.className = "px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 text-slate-600 hover:text-amber-700";
            }
            if (badge) badge.innerText = `Tipe: ${type}`;
            showToast(`Tipe pesanan diubah ke: ${type}`);
        }

        function addToCart(id) {
            const item = menuItems.find(m => m.id === id);
            if (!item) return;
            const existing = cart.find(c => c.id === id);
            if (existing) {
                existing.qty += 1;
            } else {
                cart.push({ ...item, qty: 1 });
            }
            updateCartUI();
            showToast(`Berhasil menambahkan ${item.name} ke keranjang!`);
        }

        function updateQty(id, change) {
            const item = cart.find(c => c.id === id);
            if (item) {
                item.qty += change;
                if (item.qty <= 0) {
                    cart = cart.filter(c => c.id !== id);
                    showToast(`Item dihapus dari keranjang.`, 'error');
                }
            }
            updateCartUI();
        }

        function updateCartUI() {
            const container = document.getElementById('cart-items-container');
            const emptyMsg = document.getElementById('empty-cart-msg');
            const badge = document.getElementById('cart-badge');

            let totalQty = cart.reduce((sum, i) => sum + i.qty, 0);
            if (badge) {
                if (totalQty > 0) {
                    badge.innerText = totalQty;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            if (cart.length === 0) {
                if (container) container.innerHTML = '';
                if (emptyMsg) emptyMsg.classList.remove('hidden');
                document.getElementById('subtotal-val').innerText = 'Rp 0';
                document.getElementById('total-val').innerText = 'Rp 0';
                return;
            }

            if (emptyMsg) emptyMsg.classList.add('hidden');
            if (container) {
                container.innerHTML = cart.map(item => `
                    <div class="flex items-center justify-between p-4 rounded-2xl bg-amber-50/50 border border-amber-100 hover:bg-amber-50 transition">
                        <div class="flex items-center gap-3">
                            <img src="${item.image}" class="w-14 h-14 object-cover rounded-xl border border-amber-200">
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm">${item.name}</h4>
                                <span class="text-xs text-amber-600 font-semibold">Rp ${item.price.toLocaleString('id-ID')}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="button" onclick="updateQty(${item.id}, -1)" class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 font-bold hover:bg-amber-100 active:scale-95 transition">-</button>
                            <span class="text-sm font-bold text-slate-800">${item.qty}</span>
                            <button type="button" onclick="updateQty(${item.id}, 1)" class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-600 font-bold hover:bg-amber-100 active:scale-95 transition">+</button>
                        </div>
                    </div>
                `).join('');
            }

            let subtotal = cart.reduce((sum, i) => sum + (i.price * i.qty), 0);
            let service = 2000;
            document.getElementById('subtotal-val').innerText = `Rp ${subtotal.toLocaleString('id-ID')}`;
            document.getElementById('total-val').innerText = `Rp ${(subtotal + service).toLocaleString('id-ID')}`;
        }

        function setPaymentMethod(method) {
            paymentMethod = method;
            document.querySelectorAll('.pay-btn').forEach(btn => {
                btn.className = "pay-btn p-3 rounded-2xl border border-slate-200 text-center flex flex-col items-center gap-1 hover:border-amber-300 transition-all";
                let icon = btn.querySelector('i');
                let text = btn.querySelector('span');
                if (icon) icon.className = icon.className.replace('text-amber-600', 'text-slate-500');
                if (text) text.className = "text-[11px] font-bold text-slate-700";
            });
            const active = document.getElementById(`pay-${method}`);
            if (active) {
                active.className = "pay-btn p-3 rounded-2xl border-2 border-amber-500 bg-amber-50 text-center flex flex-col items-center gap-1 shadow-sm";
                let icon = active.querySelector('i');
                let text = active.querySelector('span');
                if (icon) icon.className = icon.className.replace('text-slate-500', 'text-amber-600');
                if (text) text.className = "text-[11px] font-bold text-amber-800";
            }
        }

        async function parseJsonSafe(res) {
            const rawText = await res.text();
            try {
                return JSON.parse(rawText);
            } catch (_) {
                return {
                    status: 'error',
                    message: `HTTP ${res.status}: ${rawText.replace(/<[^>]*>/g, ' ').trim().slice(0, 180) || 'Respons server tidak valid'}`
                };
            }
        }

        function copyTextValue(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
            showToast('Nomor berhasil disalin: ' + text);
        }

        function closePaymentGatewayModal() {
            document.getElementById('paymentGatewayModal').classList.add('hidden');
        }

        async function confirmGatewayPayment(orderCode) {
            try {
                const res = await fetch('/order/confirm-payment', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({ order_code: orderCode })
                });
                const data = await parseJsonSafe(res);
                closePaymentGatewayModal();
                cart = [];
                updateCartUI();
                showToast(data.message || `Pembayaran ${orderCode} berhasil dikonfirmasi!`);
                switchTab('beranda');
            } catch (err) {
                closePaymentGatewayModal();
                cart = [];
                updateCartUI();
                showToast(`Pembayaran ${orderCode} selesai diproses!`);
                switchTab('beranda');
            }
        }

        function openPaymentGatewayModal(data) {
            const modal = document.getElementById('paymentGatewayModal');
            const title = document.getElementById('pg-title');
            const body = document.getElementById('pg-body');
            const isQris = (data.payment_method || '').toUpperCase() === 'QRIS';
            const formattedTotal = `Rp ${Number(data.total || 0).toLocaleString('id-ID')}`;

            title.innerText = isQris ? 'Midtrans QRIS Payment' : 'Midtrans Virtual Account Transfer';

            if (isQris) {
                const qrData = encodeURIComponent(data.qris_payload || `JAJANANHITS|${data.order_code}|${data.total}`);
                const qrImgUrl = `https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=${qrData}`;

                body.innerHTML = `
                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-500 block">Total Pembayaran</span>
                            <span class="text-xl font-black text-amber-700">${formattedTotal}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold text-slate-500 block">Order ID</span>
                            <span class="text-xs font-extrabold text-slate-800">${data.order_code}</span>
                        </div>
                    </div>

                    <div class="text-center space-y-3">
                        <div class="inline-block p-3 bg-white rounded-2xl border-2 border-amber-300 shadow-md">
                            <img src="${qrImgUrl}" alt="QRIS Jajanan Hits" class="w-52 h-52 mx-auto rounded-lg">
                        </div>
                        <p class="text-xs text-slate-600 font-medium">
                            Scan kode <strong>QRIS</strong> di atas menggunakan GoPay, OVO, DANA, ShopeePay, BCA Mobile, atau aplikasi m-Banking Anda.
                        </p>
                    </div>

                    <div class="pt-2 space-y-2.5">
                        <button type="button" onclick="confirmGatewayPayment('${data.order_code}')" class="w-full py-3.5 bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 text-white font-bold text-sm rounded-2xl shadow-lg active:scale-95 transition">
                            <i class="fa-solid fa-circle-check mr-1.5"></i> Saya Sudah Bayar QRIS
                        </button>
                        <button type="button" onclick="closePaymentGatewayModal()" class="w-full py-2.5 text-xs font-bold text-slate-500 hover:text-slate-700">
                            Tutup Jendela Pembayaran
                        </button>
                    </div>
                `;
            } else {
                body.innerHTML = `
                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-500 block">Total Transfer</span>
                            <span class="text-xl font-black text-amber-700">${formattedTotal}</span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold text-slate-500 block">Order ID</span>
                            <span class="text-xs font-extrabold text-slate-800">${data.order_code}</span>
                        </div>
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-medium">Metode</span>
                            <span class="font-bold text-slate-800">${data.bank_name || 'Virtual Account Bank'}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500 font-medium">Penerima</span>
                            <span class="font-bold text-slate-800">JAJANAN HITS</span>
                        </div>
                        <div class="pt-2 border-t border-slate-200">
                            <span class="text-[11px] text-slate-500 block mb-1">Nomor Virtual Account</span>
                            <div class="flex items-center justify-between bg-white px-3.5 py-2.5 rounded-xl border border-slate-300">
                                <span class="font-mono font-black text-base text-slate-900 tracking-wider">${data.va_number}</span>
                                <button type="button" onclick="copyTextValue('${data.va_number}')" class="px-3 py-1 bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold rounded-lg">
                                    Salin
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 space-y-2.5">
                        <button type="button" onclick="confirmGatewayPayment('${data.order_code}')" class="w-full py-3.5 bg-gradient-to-r from-emerald-500 to-emerald-600 hover:from-emerald-600 hover:to-emerald-700 text-white font-bold text-sm rounded-2xl shadow-lg active:scale-95 transition">
                            <i class="fa-solid fa-circle-check mr-1.5"></i> Saya Sudah Transfer
                        </button>
                        <button type="button" onclick="closePaymentGatewayModal()" class="w-full py-2.5 text-xs font-bold text-slate-500 hover:text-slate-700">
                            Tutup Jendela Pembayaran
                        </button>
                    </div>
                `;
            }

            modal.classList.remove('hidden');
        }

        async function processOrder() {
            if (isProcessingOrder) return;

            if (cart.length === 0) {
                showToast('Keranjang belanja Anda masih kosong!', 'error');
                switchTab('menu');
                return;
            }

            isProcessingOrder = true;
            const payBtn = document.getElementById('btn-pay-now');
            if (payBtn) {
                payBtn.disabled = true;
                payBtn.classList.add('opacity-70', 'cursor-not-allowed');
            }

            try {
                let subtotal = cart.reduce((sum, i) => sum + (i.price * i.qty), 0);
                let serviceFee = 2000;
                let totalBayar = subtotal + serviceFee;

                if (paymentMethod === 'cash') {
                    const res = await fetch('/order/cash', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken()
                        },
                        body: JSON.stringify({
                            total: totalBayar,
                            service_fee: serviceFee,
                            order_type: orderType,
                            items: cart
                        })
                    });
                    const data = await parseJsonSafe(res);
                    if (res.ok && data.status === 'success') {
                        showToast(`Pesanan (${orderType} - Tunai) berhasil dibuat!`);
                        cart = [];
                        updateCartUI();
                        switchTab('beranda');
                    } else {
                        showToast(data.message || 'Gagal menyimpan pesanan tunai.', 'error');
                    }
                    return;
                }

                showToast('Menghubungkan ke Midtrans Payment...');

                const res = await fetch('/midtrans/checkout', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken()
                    },
                    body: JSON.stringify({
                        total: totalBayar,
                        service_fee: serviceFee,
                        payment_method: paymentMethod.toUpperCase(),
                        order_type: orderType,
                        items: cart
                    })
                });

                const data = await parseJsonSafe(res);

                // 1. Jika Midtrans mengembalikan snap_token resmi, buka popup Snap asli
                if (res.ok && data.status === 'success' && data.snap_token && typeof window.snap !== 'undefined' && typeof window.snap.pay === 'function') {
                    window.snap.pay(data.snap_token, {
                        onSuccess: function () {
                            showToast(`Pembayaran ${data.order_code || ''} berhasil!`);
                            cart = [];
                            updateCartUI();
                            switchTab('beranda');
                        },
                        onPending: function () {
                            showToast(`Pesanan ${data.order_code || ''} menunggu pembayaran di Midtrans.`);
                            cart = [];
                            updateCartUI();
                            switchTab('beranda');
                        },
                        onError: function (result) {
                            console.error('Midtrans Snap Error:', result);
                            showToast('Pembayaran gagal diproses. Silakan coba lagi.', 'error');
                        },
                        onClose: function () {
                            showToast('Popup pembayaran ditutup sebelum selesai.', 'error');
                        }
                    });
                    return;
                }

                // 2. Jika akun Midtrans Production belum aktif/401, buka Modal QRIS / Virtual Account Transfer
                if (res.ok && data.status === 'success') {
                    openPaymentGatewayModal(data);
                    return;
                }

                console.error('Midtrans response:', data);
                showToast(data.midtrans_error || data.message || `Gagal membuat transaksi Midtrans (HTTP ${res.status}).`, 'error');
            } catch (err) {
                console.error(err);
                showToast('Error jaringan/server: ' + (err?.message || 'Gagal terhubung ke server pembayaran Midtrans.'), 'error');
            } finally {
                isProcessingOrder = false;
                if (payBtn) {
                    payBtn.disabled = false;
                    payBtn.classList.remove('opacity-70', 'cursor-not-allowed');
                }
            }
        }

        function setRating(score) {
            document.getElementById('fb-rating').value = score;
            for (let i = 1; i <= 5; i++) {
                let star = document.getElementById(`star-${i}`);
                if (i <= score) {
                    star.classList.remove('text-slate-300');
                    star.classList.add('text-amber-400');
                } else {
                    star.classList.remove('text-amber-400');
                    star.classList.add('text-slate-300');
                }
            }
        }

        function renderFeedbacks() {
            const container = document.getElementById('feedback-list-container');
            const count = document.getElementById('fb-count');
            if (!container) return;
            if (count) count.innerText = `${feedbacks.length} Ulasan`;

            container.innerHTML = feedbacks.map(f => `
                <div class="bg-white p-6 rounded-2xl border border-amber-100 shadow-sm space-y-2 hover:shadow transition">
                    <div class="flex justify-between items-center">
                        <h4 class="font-bold text-slate-800 text-sm">${f.name}</h4>
                        <span class="text-xs text-slate-400">${f.date}</span>
                    </div>
                    <div class="flex text-amber-400 text-xs gap-1">
                        ${Array(f.rating).fill('<i class="fa-solid fa-star"></i>').join('')}
                    </div>
                    <p class="text-slate-600 text-sm leading-relaxed">${f.comment}</p>
                </div>
            `).join('');
        }

        function submitFeedback(e) {
            e.preventDefault();
            const name = document.getElementById('fb-name').value;
            const rating = parseInt(document.getElementById('fb-rating').value);
            const comment = document.getElementById('fb-message').value;

            feedbacks.unshift({ name, rating, comment, date: 'Baru saja' });
            renderFeedbacks();
            e.target.reset();
            setRating(5);
            showToast('Terima kasih! Ulasan Anda berhasil dikirim.');
        }

        function saveProfile(e) {
            e.preventDefault();
            const nama = document.getElementById('prof-nama').value;
            document.getElementById('profile-display-name').innerText = nama;
            showToast('Data diri berhasil diperbarui!');
        }

        function toggleModalPassword(btn) {
            const input = btn.parentElement.querySelector('input');
            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Tutup';
            } else {
                input.type = 'password';
                btn.textContent = 'Lihat';
            }
        }

        function openModal(modalType) {
            const modal = document.getElementById('authModal');
            const container = document.getElementById('modal-content-container');
            modal.classList.remove('hidden');

            if (modalType === 'loginModal') {
                container.innerHTML = `
                    <div class="p-8">
                        <h3 class="text-2xl font-black text-slate-800 mb-1">Masuk ke Akun</h3>
                        <p class="text-xs text-slate-500 mb-6">Silakan masuk untuk melanjutkan pemesanan.</p>

                        <a href="{{ route('google.login') }}" class="w-full py-3 px-4 border border-slate-200 rounded-xl font-bold text-xs text-slate-700 flex items-center justify-center gap-3 hover:bg-slate-50 active:scale-95 transition mb-4 shadow-sm">
                            <i class="fa-brands fa-google text-red-500 text-base"></i> Masuk dengan Akun Google
                        </a>

                        <div class="relative flex py-2 items-center">
                            <div class="flex-grow border-t border-slate-200"></div>
                            <span class="flex-shrink mx-4 text-slate-400 text-[10px] uppercase font-bold">Atau Email</span>
                            <div class="flex-grow border-t border-slate-200"></div>
                        </div>

                        <form action="{{ route('login.post') }}" method="POST" class="space-y-4 mt-4">
                            <input type="hidden" name="_token" value="${getCsrfToken()}">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email</label>
                                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password</label>
                                <div class="relative">
                                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-amber-500 pr-14">
                                    <button type="button" onclick="toggleModalPassword(this)" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-amber-600 text-xs font-bold">Lihat</button>
                                </div>
                            </div>
                            <button type="submit" class="w-full py-3.5 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-bold text-sm rounded-xl shadow-lg transition">Masuk</button>
                        </form>

                        <p class="mt-4 text-center text-xs text-slate-500">
                            Belum punya akun? <button type="button" onclick="openModal('signupModal')" class="font-bold text-amber-600 hover:underline">Daftar sekarang</button>
                        </p>

                        <div class="mt-5 pt-4 border-t border-slate-100 text-center">
                            <button type="button" onclick="openModal('adminLoginModal')" class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-amber-400 text-xs font-bold transition shadow-sm">
                                <i class="fa-solid fa-shield-halved"></i> Masuk sebagai Admin
                            </button>
                        </div>
                    </div>
                `;
            } else if (modalType === 'adminLoginModal') {
                container.innerHTML = `
                    <div class="bg-gradient-to-r from-amber-950 via-amber-900 to-amber-800 p-7 text-center text-white">
                        <div class="inline-flex items-center gap-1.5 bg-amber-500/20 border border-amber-400/30 text-amber-300 text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full mb-2">
                            <i class="fa-solid fa-shield-halved"></i> Portal Administrator
                        </div>
                        <h3 class="text-2xl font-black tracking-tight">Login Admin</h3>
                        <p class="text-amber-100/80 text-xs mt-1">Akses Dashboard Data Traffic & Pesanan Jajanan Hits</p>
                    </div>

                    <div class="p-8">
                        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                            <input type="hidden" name="_token" value="${getCsrfToken()}">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email Admin</label>
                                <input type="email" name="email" value="vlogica27@gmail.com" required class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/60 text-sm focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kata Sandi Admin</label>
                                <div class="relative">
                                    <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/60 text-sm focus:outline-none focus:border-amber-500 pr-14">
                                    <button type="button" onclick="toggleModalPassword(this)" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-amber-600 text-xs font-bold">Lihat</button>
                                </div>
                            </div>
                            <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 active:scale-95 text-white font-bold text-sm rounded-xl shadow-lg shadow-amber-500/25 transition">
                                Masuk ke Dashboard Admin
                            </button>
                        </form>

                        <div class="relative flex py-4 items-center">
                            <div class="flex-grow border-t border-slate-200"></div>
                            <span class="flex-shrink mx-3 text-slate-400 text-[10px] uppercase font-bold">Atau Login Cepat</span>
                            <div class="flex-grow border-t border-slate-200"></div>
                        </div>

                        <a href="{{ route('google.login', ['admin' => 1]) }}" class="w-full py-3 px-4 border border-slate-200 rounded-xl font-bold text-xs text-slate-700 flex items-center justify-center gap-3 hover:bg-slate-50 active:scale-95 transition shadow-sm">
                            <i class="fa-brands fa-google text-red-500 text-base"></i> Masuk dengan Google Admin
                        </a>

                        <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
                            <button type="button" onclick="openModal('loginModal')" class="font-semibold text-slate-500 hover:text-amber-600 transition">
                                <i class="fa-solid fa-arrow-left mr-1"></i> Login Pelanggan
                            </button>
                            <a href="{{ route('admin.login') }}" class="font-semibold text-amber-600 hover:underline">
                                Buka Halaman Penuh &rarr;
                            </a>
                        </div>
                    </div>
                `;
            } else if (modalType === 'signupModal') {
                container.innerHTML = `
                    <div class="p-8">
                        <h3 class="text-2xl font-black text-slate-800 mb-1">Daftar Akun Baru</h3>
                        <p class="text-xs text-slate-500 mb-6">Daftar cepat dengan Google atau buat akun secara langsung.</p>

                        <a href="{{ route('google.login') }}" class="w-full py-3 px-4 border border-slate-200 rounded-xl font-bold text-xs text-slate-700 flex items-center justify-center gap-3 hover:bg-slate-50 active:scale-95 transition mb-4 shadow-sm">
                            <i class="fa-brands fa-google text-red-500 text-base"></i> Daftar dengan Akun Google
                        </a>

                        <div class="relative flex py-2 items-center">
                            <div class="flex-grow border-t border-slate-200"></div>
                            <span class="flex-shrink mx-4 text-slate-400 text-[10px] uppercase font-bold">Atau Daftar Manual</span>
                            <div class="flex-grow border-t border-slate-200"></div>
                        </div>

                        <form action="{{ route('register') }}" method="POST" class="space-y-4 mt-4">
                            <input type="hidden" name="_token" value="${getCsrfToken()}">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Lengkap</label>
                                <input type="text" name="name" required placeholder="Masukkan nama lengkap" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Email</label>
                                <input type="email" name="email" required placeholder="nama@email.com" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Password</label>
                                <div class="relative">
                                    <input type="password" name="password" minlength="6" required placeholder="Minimal 6 karakter" class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-amber-500 pr-14">
                                    <button type="button" onclick="toggleModalPassword(this)" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-amber-600 text-xs font-bold">Lihat</button>
                                </div>
                            </div>
                            <button type="submit" class="w-full py-3.5 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white font-bold text-sm rounded-xl shadow-lg transition">Daftar Sekarang</button>
                        </form>

                        <p class="mt-4 text-center text-xs text-slate-500">
                            Sudah punya akun? <button type="button" onclick="openModal('loginModal')" class="font-bold text-amber-600 hover:underline">Masuk di sini</button>
                        </p>
                    </div>
                `;
            }
        }

        function closeModal() {
            document.getElementById('authModal').classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderMenu();
            renderFeedbacks();
            updateCartUI();

            @if(session('success'))
                showToast("{{ session('success') }}", 'success');
            @endif

            @if(session('open_login'))
                openModal('loginModal');
            @endif

            @if(session('error'))
                showToast("{{ session('error') }}", 'error');
                openModal('loginModal');
            @endif

            @if(isset($errors) && $errors->any())
                showToast("{{ $errors->first() }}", 'error');
                openModal('loginModal');
            @endif
        });
    </script>
</body>
</html>