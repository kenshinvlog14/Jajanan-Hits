<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Carbon\Carbon;

class TrafficController extends Controller
{
    public function index(Request $request)
    {
        if ((Auth::user()->role ?? '') !== 'admin') {
            return redirect('/')->with('error', 'Akses ditolak. Halaman ini khusus Admin.');
        }

        // Pastikan tabel orders & order_items tersedia agar tidak terjadi error 500
        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code')->unique();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('customer_name')->default('Pelanggan');
                $table->string('order_type')->default('Take Away');
                $table->string('payment_type')->default('DOKU-QRIS');
                $table->integer('total_price')->default(0);
                $table->string('status')->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->string('menu_name');
                $table->integer('price')->default(0);
                $table->integer('quantity')->default(1);
                $table->integer('subtotal')->default(0);
                $table->timestamps();
            });
        }

        $periode = $request->get('periode', '7_hari');

        // 1. Ringkasan Metrik Utama (KPI) — Selaras dengan resources/views/admin/traffic.blade.php
        $totalOrders = DB::table('orders')->count();

        $paidOrders = DB::table('orders')
            ->whereIn('status', ['paid', 'settlement', 'success'])
            ->count();

        $pendingOrders = DB::table('orders')
            ->where('status', 'pending')
            ->count();

        $totalRevenue = (int) DB::table('orders')
            ->whereIn('status', ['paid', 'settlement', 'success'])
            ->sum('total_price');

        $totalCustomers = Schema::hasColumn('users', 'role')
            ? DB::table('users')->where('role', '!=', 'admin')->orWhereNull('role')->count()
            : DB::table('users')->count();

        // 2. Data Grafik Penjualan 7 Hari Terakhir (Opsional jika ingin ditampilkan di chart)
        $labels = [];
        $dataGrafik = [];

        for ($i = 6; $i >= 0; $i--) {
            $tanggal = Carbon::now()->subDays($i);
            $labels[] = $tanggal->translatedFormat('d M');

            $harian = DB::table('orders')
                ->whereIn('status', ['paid', 'settlement', 'success'])
                ->whereDate('created_at', $tanggal->toDateString())
                ->sum('total_price');

            $dataGrafik[] = (int) $harian;
        }

        // 3. Performa Menu Terlaris ($topMenus -> menu_name, total_qty, total_sales)
        $topMenus = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.status', ['paid', 'settlement', 'success'])
            ->select(
                'order_items.menu_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal) as total_sales')
            )
            ->groupBy('order_items.menu_name')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get();

        // 4. Riwayat Transaksi Terbaru ($recentOrders -> DOKU-QRIS, DOKU-TRANSFER, TUNAI)
        $recentOrders = DB::table('orders')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(function ($order) {
                $order->order_code    = $order->order_code ?? ('ORD-' . $order->id);
                $order->customer_name = $order->customer_name ?? 'Pelanggan';
                $order->order_type    = $order->order_type ?? 'Take Away';
                $order->payment_type  = $order->payment_type ?? 'DOKU-QRIS';
                $order->total_price   = $order->total_price ?? 0;
                $order->status        = $order->status ?? 'pending';
                return $order;
            });

        return view('admin.traffic', compact(
            'periode',
            'totalOrders',
            'paidOrders',
            'pendingOrders',
            'totalRevenue',
            'totalCustomers',
            'labels',
            'dataGrafik',
            'topMenus',
            'recentOrders'
        ));
    }
}