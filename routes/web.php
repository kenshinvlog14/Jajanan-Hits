<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\AuthCustomController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;

$getMidtransConfig = function () {
    $rawMerchantId = config('services.midtrans.merchant_id') ?: env('MIDTRANS_MERCHANT_ID') ?: ($_ENV['MIDTRANS_MERCHANT_ID'] ?? getenv('MIDTRANS_MERCHANT_ID'));
    $rawClientKey  = config('services.midtrans.client_key') ?: env('MIDTRANS_CLIENT_KEY') ?: ($_ENV['MIDTRANS_CLIENT_KEY'] ?? getenv('MIDTRANS_CLIENT_KEY'));
    $rawServerKey  = config('services.midtrans.server_key') ?: env('MIDTRANS_SERVER_KEY') ?: ($_ENV['MIDTRANS_SERVER_KEY'] ?? getenv('MIDTRANS_SERVER_KEY'));
    $rawIsProd     = config('services.midtrans.is_production') ?? env('MIDTRANS_IS_PRODUCTION') ?? ($_ENV['MIDTRANS_IS_PRODUCTION'] ?? getenv('MIDTRANS_IS_PRODUCTION') ?: true);

    $merchantId   = trim((string) $rawMerchantId, " \t\n\r\0\x0B\"'");
    $clientKey    = trim((string) $rawClientKey, " \t\n\r\0\x0B\"'");
    $clientKey    = str_replace('Mid-client Mid-client-', 'Mid-client-', $clientKey);
    $serverKey    = trim((string) $rawServerKey, " \t\n\r\0\x0B\"'");
    $isProduction = filter_var($rawIsProd, FILTER_VALIDATE_BOOLEAN);

    return [
        'merchant_id'   => $merchantId,
        'client_key'    => $clientKey,
        'server_key'    => $serverKey,
        'is_production' => $isProduction,
        'snap_api_url'  => $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
        'snap_js_url'   => $isProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js',
        'core_api_url'  => $isProduction
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2',
    ];
};

$updateOrderStatusByCode = function (string $invoiceNumber, string $newStatus) {
    if ($invoiceNumber === '' || !Schema::hasTable('orders')) {
        return;
    }

    $query = DB::table('orders');
    if (Schema::hasColumn('orders', 'order_code') && Schema::hasColumn('orders', 'order_number')) {
        $query->where(function ($q) use ($invoiceNumber) {
            $q->where('order_code', $invoiceNumber)->orWhere('order_number', $invoiceNumber);
        });
    } elseif (Schema::hasColumn('orders', 'order_number')) {
        $query->where('order_number', $invoiceNumber);
    } elseif (Schema::hasColumn('orders', 'order_code')) {
        $query->where('order_code', $invoiceNumber);
    }

    $updateData = ['updated_at' => now()];
    if (Schema::hasColumn('orders', 'status')) {
        $updateData['status'] = $newStatus;
    }
    if (Schema::hasColumn('orders', 'payment_status')) {
        $updateData['payment_status'] = $newStatus;
    }

    $query->update($updateData);
};

Route::get('/', function (Request $request) use ($updateOrderStatusByCode) {
    $paidInvoice = trim((string) $request->query('payment_success', ''));
    if ($paidInvoice !== '') {
        try {
            $updateOrderStatusByCode($paidInvoice, 'paid');
        } catch (\Throwable $ignore) {
        }
    }

    return view('kiosk.index');
})->name('home');

Route::get('/auth/google', [AuthCustomController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [AuthCustomController::class, 'handleGoogleCallback']);

Route::post('/register', function (Request $request) {
    $validated = $request->validate([
        'name'     => ['required', 'string', 'max:255'],
        'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:6'],
    ], [
        'email.unique' => 'Email ini sudah terdaftar. Silakan langsung masuk ke akun.',
        'password.min' => 'Kata sandi minimal 6 karakter.',
    ]);

    if (!Schema::hasColumn('users', 'role')) {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->after('password');
        });
    }

    DB::table('users')->insert([
        'name'       => $validated['name'],
        'email'      => $validated['email'],
        'password'   => Hash::make($validated['password']),
        'role'       => 'customer',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return redirect('/')
        ->with('success', 'Pendaftaran berhasil! Silakan masuk dengan email dan password Anda.')
        ->with('open_login', true)
        ->withInput(['email' => $validated['email']]);
})->name('register.direct');

Route::get('/login', function () {
    return redirect('/')->with('open_login', true);
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();

        if ((Auth::user()->role ?? '') === 'admin') {
            return redirect()->route('admin.traffic')->with('success', 'Selamat datang Admin!');
        }

        return redirect()->intended('/')->with('success', 'Berhasil masuk! Selamat datang kembali.');
    }

    return redirect('/')
        ->with('error', 'Email atau password salah.')
        ->with('open_login', true)
        ->withInput($request->only('email'));
});

Route::get('/admin/login', function () {
    if (Auth::check() && (Auth::user()->role ?? '') === 'admin') {
        return redirect()->route('admin.traffic');
    }

    if (!Schema::hasColumn('users', 'role')) {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('customer')->after('password');
        });
    }

    DB::table('users')->updateOrInsert(
        ['email' => 'admin@jajananhits.com'],
        [
            'name'       => 'Admin Jajanan Hits',
            'password'   => Hash::make('admin12345'),
            'role'       => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );

    return view('admin.login');
})->name('admin.login');

Route::post('/admin/login', function (Request $request) {
    $credentials = $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        if ((Auth::user()->role ?? '') !== 'admin') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun ini tidak memiliki hak akses Administrator.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        return redirect()->route('admin.traffic')->with('success', 'Selamat datang Admin!');
    }

    return back()->withErrors([
        'email' => 'Email atau kata sandi admin salah.',
    ])->onlyInput('email');
})->name('admin.login.submit');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/')->with('success', 'Anda telah keluar dari akun.');
})->name('logout');

$saveOrderUniversal = function (array $items, int $totalAmount, string $orderType, string $paymentGateway, string $paymentMethodRaw, string $status) {
    if (!Schema::hasTable('orders')) {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('customer_name')->default('Pelanggan');
            $table->string('order_type')->default('Take Away');
            $table->string('payment_type')->default('QRIS');
            $table->integer('total_price')->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    } else {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'order_code')) $table->string('order_code')->nullable();
            if (!Schema::hasColumn('orders', 'user_id')) $table->unsignedBigInteger('user_id')->nullable();
            if (!Schema::hasColumn('orders', 'customer_name')) $table->string('customer_name')->default('Pelanggan');
            if (!Schema::hasColumn('orders', 'order_type')) $table->string('order_type')->default('Take Away');
            if (!Schema::hasColumn('orders', 'payment_type')) $table->string('payment_type')->default('QRIS');
            if (!Schema::hasColumn('orders', 'total_price')) $table->integer('total_price')->default(0);
            if (!Schema::hasColumn('orders', 'status')) $table->string('status')->default('pending');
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
    } else {
        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'menu_name')) $table->string('menu_name')->nullable();
            if (!Schema::hasColumn('order_items', 'price')) $table->integer('price')->default(0);
            if (!Schema::hasColumn('order_items', 'quantity')) $table->integer('quantity')->default(1);
            if (!Schema::hasColumn('order_items', 'subtotal')) $table->integer('subtotal')->default(0);
        });
    }

    $orderCode = 'JH7-' . time() . '-' . rand(100, 999);
    $customerName = Auth::check() ? Auth::user()->name : 'Pelanggan Jajanan Hits';

    $orderData = [];
    $orderCols = DB::select("SHOW COLUMNS FROM orders");
    foreach ($orderCols as $col) {
        $field = $col->Field;
        if ($field === 'id') continue;

        if (str_starts_with(strtolower($col->Type), 'enum')) {
            try {
                DB::statement("ALTER TABLE orders MODIFY COLUMN `{$field}` VARCHAR(100) NULL");
            } catch (\Throwable $ignore) {}
        }

        if (in_array($field, ['order_code', 'order_number', 'invoice_number', 'kode_pesanan'])) {
            $orderData[$field] = $orderCode;
        } elseif ($field === 'user_id') {
            $orderData[$field] = Auth::id();
        } elseif (in_array($field, ['customer_name', 'nama_pelanggan', 'name'])) {
            $orderData[$field] = $customerName;
        } elseif (in_array($field, ['order_type', 'tipe_pesanan'])) {
            $orderData[$field] = $orderType;
        } elseif ($field === 'type') {
            $orderData[$field] = strtolower(str_replace(' ', '_', $orderType));
        } elseif ($field === 'payment_type') {
            $orderData[$field] = $paymentGateway;
        } elseif ($field === 'payment_method') {
            $orderData[$field] = strtolower($paymentMethodRaw);
        } elseif (in_array($field, ['total_price', 'total_amount', 'total', 'total_harga', 'grand_total'])) {
            $orderData[$field] = $totalAmount;
        } elseif (in_array($field, ['status', 'payment_status'])) {
            $orderData[$field] = $status;
        } elseif (in_array($field, ['created_at', 'updated_at'])) {
            $orderData[$field] = now();
        } elseif ($col->Null === 'NO' && $col->Default === null) {
            $type = strtolower($col->Type);
            $orderData[$field] = (str_contains($type, 'int') || str_contains($type, 'dec') || str_contains($type, 'float')) ? 0 : 'default';
        }
    }

    $orderId = DB::table('orders')->insertGetId($orderData);

    $defaultMenuId = 1;
    $activeMenuTable = null;
    foreach (['menu_makanans', 'menus', 'products'] as $menuTable) {
        if (Schema::hasTable($menuTable)) {
            $activeMenuTable = $menuTable;
            $firstId = DB::table($menuTable)->value('id');
            if (!$firstId) {
                $menuRow = [];
                $menuCols = DB::select("SHOW COLUMNS FROM `{$menuTable}`");
                foreach ($menuCols as $mCol) {
                    $f = $mCol->Field;
                    if ($f === 'id') continue;

                    if (str_starts_with(strtolower($mCol->Type), 'enum')) {
                        try {
                            DB::statement("ALTER TABLE `{$menuTable}` MODIFY COLUMN `{$f}` VARCHAR(100) NULL");
                        } catch (\Throwable $ignore) {}
                    }

                    if (in_array($f, ['nama', 'nama_menu', 'nama_makanan', 'name', 'title'])) {
                        $menuRow[$f] = 'Menu Jajanan Hits';
                    } elseif (in_array($f, ['harga', 'price', 'harga_satuan'])) {
                        $menuRow[$f] = 3500;
                    } elseif (in_array($f, ['stok', 'stock'])) {
                        $menuRow[$f] = 999;
                    } elseif (in_array($f, ['deskripsi', 'description', 'keterangan'])) {
                        $menuRow[$f] = 'Menu Kiosk Jajanan Hits';
                    } elseif (in_array($f, ['kategori', 'category'])) {
                        $menuRow[$f] = 'Jajanan';
                    } elseif (in_array($f, ['created_at', 'updated_at'])) {
                        $menuRow[$f] = now();
                    } elseif ($mCol->Null === 'NO' && $mCol->Default === null) {
                        $t = strtolower($mCol->Type);
                        $menuRow[$f] = (str_contains($t, 'int') || str_contains($t, 'dec') || str_contains($t, 'float')) ? 1 : 'Umum';
                    }
                }
                $firstId = DB::table($menuTable)->insertGetId($menuRow);
            }
            $defaultMenuId = (int) $firstId;
            break;
        }
    }

    $itemCols = DB::select("SHOW COLUMNS FROM order_items");
    foreach ($itemCols as $col) {
        if (str_starts_with(strtolower($col->Type), 'enum')) {
            try {
                DB::statement("ALTER TABLE order_items MODIFY COLUMN `{$col->Field}` VARCHAR(100) NULL");
            } catch (\Throwable $ignore) {}
        }
    }

    $normalizedItems = !empty($items) ? $items : [[
        'id'    => $defaultMenuId,
        'name'  => 'Pesanan Jajanan Hits',
        'price' => $totalAmount,
        'qty'   => 1,
    ]];

    foreach ($normalizedItems as $item) {
        $price = (int) ($item['price'] ?? 0);
        $qty = (int) ($item['qty'] ?? 1);
        $name = (string) ($item['name'] ?? 'Menu Jajanan Hits');
        $rawItemId = (int) ($item['id'] ?? $defaultMenuId);

        $validMenuId = $defaultMenuId;
        if ($activeMenuTable) {
            $exists = DB::table($activeMenuTable)->where('id', $rawItemId)->exists();
            $validMenuId = $exists ? $rawItemId : $defaultMenuId;
        }

        $itemData = [];
        foreach ($itemCols as $col) {
            $field = $col->Field;
            if ($field === 'id') continue;

            if ($field === 'order_id') {
                $itemData[$field] = $orderId;
            } elseif (in_array($field, ['menu_makanan_id', 'menu_id', 'product_id', 'item_id'])) {
                $itemData[$field] = $validMenuId;
            } elseif (in_array($field, ['menu_name', 'product_name', 'nama_menu', 'name'])) {
                $itemData[$field] = $name;
            } elseif (in_array($field, ['price', 'harga', 'harga_satuan', 'unit_price'])) {
                $itemData[$field] = $price;
            } elseif (in_array($field, ['quantity', 'qty', 'jumlah'])) {
                $itemData[$field] = $qty;
            } elseif (in_array($field, ['subtotal', 'total_price', 'total'])) {
                $itemData[$field] = $price * $qty;
            } elseif (in_array($field, ['created_at', 'updated_at'])) {
                $itemData[$field] = now();
            } elseif ($col->Null === 'NO' && $col->Default === null) {
                $type = strtolower($col->Type);
                $itemData[$field] = (str_contains($type, 'int') || str_contains($type, 'dec') || str_contains($type, 'float')) ? 0 : 'default';
            }
        }

        DB::table('order_items')->insert($itemData);
    }

    return $orderCode;
};

Route::middleware(['auth'])->group(function () {
    Route::post('/profile/update', [AuthController::class, 'updateProfile'])->name('profile.update');

    Route::get('/admin/traffic', function (Request $request) {
        if ((Auth::user()->role ?? '') !== 'admin') {
            return redirect('/')->with('error', 'Akses ditolak. Halaman ini khusus Admin.');
        }

        try {
            if (!Schema::hasTable('orders')) {
                Schema::create('orders', function (Blueprint $table) {
                    $table->id();
                    $table->string('order_code')->unique();
                    $table->unsignedBigInteger('user_id')->nullable();
                    $table->string('customer_name')->default('Pelanggan');
                    $table->string('order_type')->default('Take Away');
                    $table->string('payment_type')->default('QRIS');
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

            $priceCol = Schema::hasColumn('orders', 'total_price')
                ? 'total_price'
                : (Schema::hasColumn('orders', 'total_amount') ? 'total_amount' : 'total');
            $qtyCol = Schema::hasColumn('order_items', 'quantity') ? 'quantity' : 'qty';
            $menuCol = Schema::hasColumn('order_items', 'menu_name')
                ? 'menu_name'
                : (Schema::hasColumn('order_items', 'product_name') ? 'product_name' : 'name');

            $totalOrders = DB::table('orders')->count();
            $paidOrders = Schema::hasColumn('orders', 'status')
                ? DB::table('orders')->whereIn('status', ['paid', 'settlement', 'success'])->count()
                : $totalOrders;

            $totalRevenue = Schema::hasColumn('orders', $priceCol)
                ? (int) (Schema::hasColumn('orders', 'status')
                    ? DB::table('orders')->whereIn('status', ['paid', 'settlement', 'success'])->sum($priceCol)
                    : DB::table('orders')->sum($priceCol))
                : 0;

            $totalCustomers = Schema::hasColumn('users', 'role')
                ? DB::table('users')->where('role', '!=', 'admin')->orWhereNull('role')->count()
                : DB::table('users')->count();

            $recentOrders = DB::table('orders')
                ->orderByDesc('id')
                ->limit(20)
                ->get()
                ->map(function ($o) use ($priceCol) {
                    $o->order_code = $o->order_code ?? ($o->order_number ?? ('ORD-' . $o->id));
                    $o->customer_name = $o->customer_name ?? 'Pelanggan';
                    $o->order_type = $o->order_type ?? 'Take Away';
                    $o->payment_type = $o->payment_type ?? ($o->payment_method ?? '-');
                    $o->total_price = $o->{$priceCol} ?? 0;
                    $o->status = $o->status ?? 'paid';
                    return $o;
                });

            $topMenus = Schema::hasColumn('order_items', $menuCol)
                ? DB::table('order_items')
                    ->whereNotNull($menuCol)
                    ->select(
                        "{$menuCol} as menu_name",
                        DB::raw("SUM({$qtyCol}) as total_qty"),
                        DB::raw(Schema::hasColumn('order_items', 'subtotal') ? 'SUM(subtotal) as total_sales' : "SUM({$qtyCol} * price) as total_sales")
                    )
                    ->groupBy($menuCol)
                    ->orderByDesc('total_qty')
                    ->get()
                : collect();

            if (!view()->exists('admin.traffic')) {
                return response(
                    '<div style="font-family:sans-serif;padding:24px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;color:#92400e;">' .
                    '<h3>File View Belum Ada: <code>resources/views/admin/traffic.blade.php</code></h3>' .
                    '<p>Buat file <code>resources/views/admin/traffic.blade.php</code> terlebih dahulu lalu push ke GitHub.</p>' .
                    '</div>',
                    200
                );
            }

            return view('admin.traffic', compact(
                'totalOrders',
                'paidOrders',
                'totalRevenue',
                'totalCustomers',
                'recentOrders',
                'topMenus'
            ));
        } catch (\Throwable $e) {
            return response(
                '<div style="font-family:sans-serif;padding:24px;background:#fff1f2;border:1px solid #fecdd3;border-radius:12px;color:#9f1239;">' .
                '<h3>Detail Error /admin/traffic:</h3>' .
                '<p><strong>Pesan:</strong> ' . e($e->getMessage()) . '</p>' .
                '<p><strong>File:</strong> ' . e($e->getFile()) . ' (Baris ' . $e->getLine() . ')</p>' .
                '</div>',
                200
            );
        }
    })->name('admin.traffic');
});

Route::post('/order/cash', function (Request $request) use ($saveOrderUniversal) {
    try {
        $total = (int) $request->input('total', 0);
        $items = $request->input('items', []);
        $orderType = (string) $request->input('order_type', 'Take Away');

        $orderCode = $saveOrderUniversal($items, $total, $orderType, 'TUNAI', 'cash', 'paid');

        return response()->json(['status' => 'success', 'order_code' => $orderCode]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Error Server: ' . $e->getMessage() . ' (Baris ' . $e->getLine() . ')',
        ], 500);
    }
})->name('order.cash');

// ==========================================================
// PEMBAYARAN MIDTRANS PRODUCTION (100% MIDTRANS)
// ==========================================================
Route::post('/midtrans/checkout', function (Request $request) use ($saveOrderUniversal, $getMidtransConfig) {
    try {
        $cfg = $getMidtransConfig();
        $serverKey = $cfg['server_key'];
        $isProduction = $cfg['is_production'];

        if (empty($serverKey)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'MIDTRANS_SERVER_KEY belum terisi di Railway Variables.',
            ], 500);
        }

        $grossAmount = (int) $request->input('total', 5500);
        $paymentMethod = strtoupper((string) $request->input('payment_method', 'QRIS'));
        $orderType = (string) $request->input('order_type', 'Take Away');
        $items = $request->input('items', []);

        $orderCode = $saveOrderUniversal($items, $grossAmount, $orderType, 'MIDTRANS-' . $paymentMethod, $paymentMethod, 'pending');

        $sanitizeText = function (string $text, string $fallback = 'Menu Jajanan Hits'): string {
            $clean = preg_replace('/[^a-zA-Z0-9.\-\/+,=_:\'@%() ]/', '', $text);
            $clean = trim(preg_replace('/\s+/', ' ', (string) $clean));
            return $clean !== '' ? substr($clean, 0, 50) : $fallback;
        };

        $itemDetails = [];
        $itemsSum = 0;
        foreach ($items as $idx => $item) {
            $itemPrice = (int) ($item['price'] ?? 0);
            $itemQty = (int) ($item['qty'] ?? 1);
            if ($itemPrice > 0 && $itemQty > 0) {
                $itemDetails[] = [
                    'id'       => (string) ($item['id'] ?? ('ITEM-' . ($idx + 1))),
                    'name'     => $sanitizeText((string) ($item['name'] ?? 'Menu Jajanan Hits')),
                    'price'    => $itemPrice,
                    'quantity' => $itemQty,
                ];
                $itemsSum += ($itemPrice * $itemQty);
            }
        }

        if (!empty($itemDetails) && $grossAmount > $itemsSum) {
            $itemDetails[] = [
                'id'       => 'FEE-01',
                'name'     => 'Biaya Layanan dan Packing',
                'price'    => $grossAmount - $itemsSum,
                'quantity' => 1,
            ];
        } elseif (empty($itemDetails) || $itemsSum !== $grossAmount) {
            $itemDetails = [[
                'id'       => $orderCode,
                'name'     => 'Pesanan Jajanan Hits',
                'price'    => $grossAmount,
                'quantity' => 1,
            ]];
        }

        $customerNameClean = $sanitizeText(
            Auth::check() ? (string) Auth::user()->name : 'Pelanggan Jajanan Hits',
            'Pelanggan Jajanan Hits'
        );

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderCode,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $customerNameClean,
                'email'      => Auth::check() ? Auth::user()->email : 'customer@jajananhits.com',
            ],
            'callbacks' => [
                'finish' => url('/?payment_success=' . $orderCode),
            ],
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->post($cfg['snap_api_url'], $payload);

        $resData = $response->json();

        if ($response->successful() && is_array($resData) && !empty($resData['token'])) {
            return response()->json([
                'status'       => 'success',
                'order_code'   => $orderCode,
                'snap_token'   => $resData['token'],
                'redirect_url' => $resData['redirect_url'] ?? null,
            ]);
        }

        $midtransErr = 'Midtrans HTTP ' . $response->status();
        if (is_array($resData) && !empty($resData['error_messages'][0])) {
            $midtransErr = $resData['error_messages'][0];
        }

        return response()->json([
            'status'  => 'error',
            'message' => $midtransErr . ' (Mode: ' . ($isProduction ? 'Production' : 'Sandbox') . ')',
            'detail'  => $resData,
        ], 400);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Error Server: ' . $e->getMessage() . ' (Baris ' . $e->getLine() . ')',
        ], 500);
    }
})->name('midtrans.checkout');

Route::get('/midtrans/status/{orderCode}', function (string $orderCode) use ($getMidtransConfig, $updateOrderStatusByCode) {
    try {
        $cfg = $getMidtransConfig();
        $response = Http::withBasicAuth($cfg['server_key'], '')
            ->acceptJson()
            ->get($cfg['core_api_url'] . '/' . urlencode($orderCode) . '/status');

        $data = $response->json();
        $txStatus = strtolower((string) ($data['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($data['fraud_status'] ?? 'accept'));

        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $updateOrderStatusByCode($orderCode, 'paid');
        } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
            $updateOrderStatusByCode($orderCode, 'failed');
        }

        return response()->json([
            'status'          => 'ok',
            'order_code'      => $orderCode,
            'midtrans_status' => strtoupper($txStatus ?: 'PENDING'),
            'raw'             => $data,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('midtrans.status');

Route::match(['get', 'post'], '/midtrans/notification', function (Request $request) use ($getMidtransConfig, $updateOrderStatusByCode) {
    if ($request->isMethod('get')) {
        return response()->json(['status' => 'OK', 'message' => 'Midtrans Production Notification Ready'], 200);
    }

    $cfg         = $getMidtransConfig();
    $orderId     = (string) $request->input('order_id', '');
    $statusCode  = (string) $request->input('status_code', '');
    $grossAmount = (string) $request->input('gross_amount', '');
    $signature   = (string) $request->input('signature_key', '');

    if ($orderId !== '' && $signature !== '') {
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $cfg['server_key']);
        if (!hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }
    }

    $txStatus    = strtolower((string) $request->input('transaction_status', ''));
    $fraudStatus = strtolower((string) $request->input('fraud_status', 'accept'));

    if ($orderId !== '') {
        if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
            $updateOrderStatusByCode($orderId, 'paid');
        } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
            $updateOrderStatusByCode($orderId, 'failed');
        }
    }

    return response()->json(['status' => 'OK'], 200);
})->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->name('midtrans.notification');