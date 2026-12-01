<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Data Traffic - Jajanan Hits</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #FFFDF7; }
    </style>
</head>
<body class="bg-[#FFFDF7] text-slate-800 min-h-screen">

    <!-- Navbar Admin -->
    <nav class="sticky top-0 z-40 bg-slate-900 text-white border-b border-amber-500/20 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center font-black text-sm shadow">
                    JH
                </div>
                <div>
                    <span class="font-black text-base tracking-tight text-amber-400">Jajanan Hits</span>
                    <span class="ml-2 text-[10px] uppercase font-bold bg-amber-500/20 text-amber-300 px-2 py-0.5 rounded-full border border-amber-400/30">Admin Traffic</span>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('home') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-semibold text-amber-100 transition">
                    <i class="fa-solid fa-store mr-1"></i> Lihat Kiosk
                </a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-xs font-bold text-white transition">
                        <i class="fa-solid fa-power-off mr-1"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-slate-900">Dashboard Data Traffic & Penjualan</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Ringkasan transaksi masuk, pendapatan, dan performa menu Jajanan Hits.</p>
            </div>
            <div class="text-xs font-semibold text-slate-500 bg-white px-4 py-2.5 rounded-2xl border border-amber-100 shadow-sm">
                Admin aktif: <span class="font-bold text-slate-800">{{ auth()->user()->email }}</span>
            </div>
        </div>

        <!-- Kartu Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase text-slate-400">Total Pendapatan</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-wallet"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                <p class="text-[11px] text-emerald-600 font-semibold mt-1">Dari pesanan berstatus lunas</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase text-slate-400">Total Pesanan</span>
                    <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-receipt"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900">{{ $totalOrders }}</div>
                <p class="text-[11px] text-slate-500 font-medium mt-1">{{ $paidOrders }} transaksi telah lunas</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase text-slate-400">Pelanggan Terdaftar</span>
                    <span class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center"><i class="fa-solid fa-users"></i></span>
                </div>
                <div class="text-2xl font-black text-slate-900">{{ $totalCustomers }}</div>
                <p class="text-[11px] text-slate-500 font-medium mt-1">Akun member pelanggan</p>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-amber-100 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold uppercase text-slate-400">Menu Terlaris</span>
                    <span class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center"><i class="fa-solid fa-fire"></i></span>
                </div>
                <div class="text-xl font-black text-slate-900 truncate">{{ $topMenus->first()->menu_name ?? 'Belum ada data' }}</div>
                <p class="text-[11px] text-slate-500 font-medium mt-1">{{ $topMenus->first()->total_qty ?? 0 }} porsi terjual</p>
            </div>
        </div>

        <!-- Tabel Pesanan Terbaru & Menu Terlaris -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Tabel Riwayat Transaksi -->
            <div class="lg:col-span-2 bg-white rounded-3xl border border-amber-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-bold text-slate-800 text-base">Riwayat Transaksi Terbaru</h2>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-slate-400">20 terakhir</span>
                        <form action="{{ route('admin.traffic.clearPending') }}" method="POST" onsubmit="return confirm('Hapus semua transaksi yang masih Pending / Expired?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-full bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 text-[11px] font-bold transition cursor-pointer">
                                <i class="fa-solid fa-broom mr-1"></i> Hapus Pending
                            </button>
                        </form>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-amber-50/60 text-[11px] uppercase text-slate-500 border-b border-amber-100">
                                <th class="py-3 px-4">Kode Order</th>
                                <th class="py-3 px-4">Pelanggan</th>
                                <th class="py-3 px-4">Tipe / Bayar</th>
                                <th class="py-3 px-4">Total</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($recentOrders as $order)
                                <tr class="hover:bg-amber-50/30">
                                    <td class="py-3.5 px-4 font-bold text-slate-800">{{ $order->order_code }}</td>
                                    <td class="py-3.5 px-4 text-slate-600">{{ $order->customer_name }}</td>
                                    <td class="py-3.5 px-4 text-slate-600">{{ $order->order_type }} • <span class="font-semibold">{{ $order->payment_type }}</span></td>
                                    <td class="py-3.5 px-4 font-bold text-amber-700">Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                                    <td class="py-3.5 px-4">
                                        @if($order->status === 'paid')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Lunas</span>
                                        @elseif($order->status === 'pending')
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">Pending</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-700">{{ ucfirst($order->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <form action="{{ route('admin.traffic.destroy', $order->id ?? $order->order_code) }}" method="POST" onsubmit="return confirm('Yakin hapus transaksi {{ $order->order_code }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 hover:border-red-600 text-[11px] font-bold transition cursor-pointer" title="Hapus Transaksi">
                                                <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-slate-400">Belum ada transaksi pesanan masuk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Rekap Penjualan per Menu -->
            <div class="bg-white rounded-3xl border border-amber-100 shadow-sm overflow-hidden h-fit">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-bold text-slate-800 text-base">Performa Menu</h2>
                </div>
                <div class="p-6 space-y-4">
                    @forelse($topMenus as $menu)
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                            <div>
                                <div class="font-bold text-sm text-slate-800">{{ $menu->menu_name }}</div>
                                <div class="text-xs text-slate-400">{{ $menu->total_qty }} terjual</div>
                            </div>
                            <div class="font-extrabold text-xs text-amber-600">
                                Rp {{ number_format($menu->total_sales, 0, ',', '.') }}
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Belum ada data penjualan menu.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </main>

</body>
</html>