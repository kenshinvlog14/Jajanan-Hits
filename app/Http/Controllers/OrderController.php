<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrderController extends Controller
{
    public function invoice(string $orderCode)
    {
        if (!Schema::hasTable('orders')) {
            return redirect('/')->with('error', 'Data pesanan belum tersedia.');
        }

        $orderQuery = DB::table('orders');
        if (Schema::hasColumn('orders', 'order_code') && Schema::hasColumn('orders', 'order_number')) {
            $orderQuery->where(function ($q) use ($orderCode) {
                $q->where('order_code', $orderCode)->orWhere('order_number', $orderCode);
            });
        } elseif (Schema::hasColumn('orders', 'order_number')) {
            $orderQuery->where('order_number', $orderCode);
        } else {
            $orderQuery->where('order_code', $orderCode);
        }

        $order = $orderQuery->first();
        if (!$order) {
            return redirect('/')->with('error', 'Struk pesanan tidak ditemukan.');
        }

        $order->display_code   = $order->order_code ?? ($order->order_number ?? $orderCode);
        $order->display_name   = $order->customer_name ?? ($order->nama_pelanggan ?? 'Pelanggan Jajanan Hits');
        $order->display_type   = $order->order_type ?? ($order->tipe_pesanan ?? 'Take Away');
        $order->display_method = $order->payment_type ?? ($order->payment_method ?? 'MIDTRANS');
        $order->display_total  = (int) ($order->total_price ?? ($order->total_amount ?? ($order->total ?? 0)));
        $order->display_status = strtolower((string) ($order->status ?? ($order->payment_status ?? 'paid')));

        $items = collect();
        if (Schema::hasTable('order_items')) {
            $items = DB::table('order_items')
                ->where('order_id', $order->id)
                ->get()
                ->map(function ($item) {
                    $name  = $item->menu_name ?? ($item->product_name ?? ($item->nama_menu ?? ($item->name ?? 'Menu Jajanan Hits')));
                    $price = (int) ($item->price ?? ($item->harga ?? ($item->harga_satuan ?? 0)));
                    $qty   = (int) ($item->quantity ?? ($item->qty ?? ($item->jumlah ?? 1)));
                    $sub   = (int) ($item->subtotal ?? ($price * $qty));

                    return (object) [
                        'name'     => $name,
                        'price'    => $price,
                        'qty'      => $qty,
                        'subtotal' => $sub,
                    ];
                });
        }

        $itemsSubtotal = $items->sum('subtotal');
        $serviceFee    = max(0, $order->display_total - $itemsSubtotal);

        return view('invoice', compact('order', 'items', 'itemsSubtotal', 'serviceFee'));
    }
}