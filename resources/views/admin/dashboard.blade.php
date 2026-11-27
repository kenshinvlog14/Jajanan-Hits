@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4">
    <h2 class="text-2xl font-black text-gray-800 mb-6">Ringkasan Dashboard</h2>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-orange-500">
            <p class="text-xs font-bold text-gray-500 uppercase">Total Transaksi</p>
            <p class="text-3xl font-black text-gray-800 mt-1">{{ $totalOrders }} Pesanan</p>
        </div>
        <div class="bg-white p-6 rounded-2xl shadow-sm border-l-4 border-green-500">
            <p class="text-xs font-bold text-gray-500 uppercase">Total Pendapatan</p>
            <p class="text-3xl font-black text-green-600 mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6 border">
        <h3 class="text-lg font-bold text-gray-800 mb-4">Transaksi Terakhir</h3>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b text-xs font-bold text-gray-500 uppercase">
                    <th class="py-3">No. Order</th>
                    <th class="py-3">Tipe</th>
                    <th class="py-3">Metode</th>
                    <th class="py-3">Total</th>
                    <th class="py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y text-sm">
                @foreach($recentOrders as $order)
                <tr>
                    <td class="py-3 font-bold text-orange-600">{{ $order->order_number }}</td>
                    <td class="py-3 uppercase text-xs font-bold">{{ str_replace('_', ' ', $order->type) }}</td>
                    <td class="py-3 uppercase text-xs font-bold">{{ $order->payment_method }}</td>
                    <td class="py-3 font-bold">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td class="py-3"><span class="bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">LUNAS</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection