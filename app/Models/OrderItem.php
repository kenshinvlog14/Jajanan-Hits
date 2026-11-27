<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'menu_makanan_id',
        'jumlah',
        'harga_satuan',
    ];

    public function menuMakanan(): BelongsTo
    {
        return $this->belongsTo(MenuMakanan::class);
    }
}