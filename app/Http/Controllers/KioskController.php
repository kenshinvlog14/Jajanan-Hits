<?php

namespace App\Http\Controllers;

use App\Models\MenuMakanan;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KioskController
{
    public function index()
    {
        $menus = MenuMakanan::all();
        $showcase = MenuMakanan::take(3)->get();
        return view('kiosk.index', compact('menus', 'showcase'));
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'tipe_pemesanan' => 'required|in:Dine In,Take Away',
            'metode_pembayaran' => 'required|in:qris,cash,transfer',
            'items' => 'required|array',
            'items.*.id' => 'exists:menu_makanans,id',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($request) {
            $subtotal = 0;
            $orderItemsData = [];

            foreach ($request->items as $item) {
                $menu = MenuMakanan::findOrFail($item['id']);
                $itemSubtotal = $menu->harga * $item['jumlah'];
                $subtotal += $itemSubtotal;

                $orderItemsData[] = [
                    'menu_makanan_id' => $menu->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $menu->harga,
                ];
            }

            $pajak = round($subtotal * 0.10);
            $biayaLayanan = 2000;
            $totalBayar = $subtotal + $pajak + $biayaLayanan;

            $order = Order::create([
                'user_id' => auth()->id(),
                'tipe_pemesanan' => $request->tipe_pemesanan,
                'metode_pembayaran' => $request->metode_pembayaran,
                'subtotal' => $subtotal,
                'pajak' => $pajak,
                'biaya_layanan' => $biayaLayanan,
                'total_bayar' => $totalBayar,
                'status_pembayaran' => 'lunas',
            ]);

            foreach ($orderItemsData as $itemData) {
                $order->orderItems()->create($itemData);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Pesanan berhasil diproses!',
                'order_id' => $order->id,
            ]);
        });
    }
}