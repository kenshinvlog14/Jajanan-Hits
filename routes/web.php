<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/*
|--------------------------------------------------------------------------
| HELPER PEMBAYARAN MANUAL (TUNAI)
|--------------------------------------------------------------------------
*/
if (!function_exists('processManualOrder')) {
    function processManualOrder(Request $request, string $defaultMethod)
    {
        $total = (int) round((float) $request->input('total', $request->input('total_price', 0)));
        if ($total <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Total pembayaran tidak valid.',
            ], 422);
        }

        $paymentMethod = strtoupper((string) $request->input('payment_method', $request->input('payment_type', $defaultMethod)));
        $orderType     = (string) $request->input('order_type', 'Take Away');
        $serviceFee    = (int) $request->input('service_fee', 2000);
        $user          = Auth::user();
        $customerName  = ($user && isset($user->name) && $user->name !== '')
            ? (string) $user->name
            : (string) $request->input('customer_name', 'Pelanggan Jajanan Hits');
        $customerEmail = ($user && isset($user->email) && $user->email !== '')
            ? (string) $user->email
            : (string) $request->input('customer_email', 'customer@jajananhits.com');
        $orderCode     = 'JH7-' . time() . '-' . random_int(100, 999);
        $items         = is_array($request->input('items')) ? $request->input('items') : [];

        try {
            if (Schema::hasTable('orders')) {
                $orderData = [];
                if (Schema::hasColumn('orders', 'order_code')) $orderData['order_code'] = $orderCode;
                if (Schema::hasColumn('orders', 'order_id')) $orderData['order_id'] = $orderCode;
                if (Schema::hasColumn('orders', 'user_id') && $user) $orderData['user_id'] = $user->id;
                if (Schema::hasColumn('orders', 'customer_name')) $orderData['customer_name'] = $customerName;
                if (Schema::hasColumn('orders', 'customer_email')) $orderData['customer_email'] = $customerEmail;
                if (Schema::hasColumn('orders', 'email')) $orderData['email'] = $customerEmail;
                if (Schema::hasColumn('orders', 'phone')) $orderData['phone'] = '081234567890';
                if (Schema::hasColumn('orders', 'order_type')) $orderData['order_type'] = $orderType;
                if (Schema::hasColumn('orders', 'payment_type')) $orderData['payment_type'] = $paymentMethod;
                if (Schema::hasColumn('orders', 'payment_method')) $orderData['payment_method'] = $paymentMethod;
                if (Schema::hasColumn('orders', 'total_price')) $orderData['total_price'] = $total;
                if (Schema::hasColumn('orders', 'total_amount')) $orderData['total_amount'] = $total;
                if (Schema::hasColumn('orders', 'total')) $orderData['total'] = $total;
                if (Schema::hasColumn('orders', 'service_fee')) $orderData['service_fee'] = $serviceFee;
                if (Schema::hasColumn('orders', 'status')) $orderData['status'] = 'paid';
                if (Schema::hasColumn('orders', 'created_at')) $orderData['created_at'] = now();
                if (Schema::hasColumn('orders', 'updated_at')) $orderData['updated_at'] = now();

                $orderIdDb = DB::table('orders')->insertGetId($orderData);

                if (!empty($items) && Schema::hasTable('order_items')) {
                    foreach ($items as $item) {
                        if (!is_array($item)) {
                            continue;
                        }

                        $qty   = max(1, (int) ($item['qty'] ?? $item['quantity'] ?? 1));
                        $price = (int) ($item['price'] ?? 0);
                        $name  = (string) ($item['name'] ?? 'Menu Jajanan Hits');

                        $itemRow = [];
                        if (Schema::hasColumn('order_items', 'order_id')) $itemRow['order_id'] = $orderIdDb;
                        if (Schema::hasColumn('order_items', 'menu_name')) $itemRow['menu_name'] = $name;
                        if (Schema::hasColumn('order_items', 'name')) $itemRow['name'] = $name;
                        if (Schema::hasColumn('order_items', 'qty')) $itemRow['qty'] = $qty;
                        if (Schema::hasColumn('order_items', 'quantity')) $itemRow['quantity'] = $qty;
                        if (Schema::hasColumn('order_items', 'price')) $itemRow['price'] = $price;
                        if (Schema::hasColumn('order_items', 'subtotal')) $itemRow['subtotal'] = $qty * $price;
                        if (Schema::hasColumn('order_items', 'created_at')) $itemRow['created_at'] = now();
                        if (Schema::hasColumn('order_items', 'updated_at')) $itemRow['updated_at'] = now();

                        if (!empty($itemRow)) {
                            DB::table('order_items')->insert($itemRow);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Simpan order manual gagal: ' . $e->getMessage());
        }

        $homeUrl = url('/');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'       => 'success',
                'success'      => true,
                'message'      => 'Pesanan berhasil dibuat.',
                'order_code'   => $orderCode,
                'redirect_url' => $homeUrl,
            ]);
        }

        return redirect()->to($homeUrl);
    }
}

if (!function_exists('readEnvFallbackValue')) {
    function readEnvFallbackValue(string $key): string
    {
        $envPath = base_path('.env');
        if (!is_file($envPath) || !is_readable($envPath)) {
            return '';
        }

        $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return '';
        }

        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            if (preg_match('/^' . preg_quote($key, '/') . '\s*=\s*(.*)$/', $trimmed, $matches)) {
                return trim((string) $matches[1], " \t\n\r\0\x0B\"'");
            }
        }

        return '';
    }
}

if (!function_exists('cleanMidtransServerKey')) {
    function cleanMidtransServerKey(): string
    {
        $rawKey = (string) (
            config('services.midtrans.server_key')
            ?: ($_ENV['MIDTRANS_SERVER_KEY'] ?? $_SERVER['MIDTRANS_SERVER_KEY'] ?? env('MIDTRANS_SERVER_KEY', ''))
        );

        if ($rawKey === '') {
            $rawKey = readEnvFallbackValue('MIDTRANS_SERVER_KEY');
        }

        $key = trim($rawKey, " \t\n\r\0\x0B\"'");
        $key = preg_replace('/\s+/', '', $key);
        $key = preg_replace(
            '/^(SB-Mid-server|Mid-server)[\s:-]+(SB-Mid-server-|Mid-server-)/i',
            '$2',
            $key
        );

        return (string) $key;
    }
}

if (!function_exists('detectMidtransProductionMode')) {
    function detectMidtransProductionMode(string $serverKey): bool
    {
        if (str_starts_with($serverKey, 'SB-Mid-server-')) {
            return false;
        }
        if (str_starts_with($serverKey, 'Mid-server-')) {
            return true;
        }

        $rawFlag = config('services.midtrans.is_production')
            ?? ($_ENV['MIDTRANS_IS_PRODUCTION'] ?? $_SERVER['MIDTRANS_IS_PRODUCTION'] ?? env('MIDTRANS_IS_PRODUCTION', true));

        return filter_var($rawFlag, FILTER_VALIDATE_BOOLEAN);
    }
}

if (!function_exists('resolveMidtransEnabledPayments')) {
    function resolveMidtransEnabledPayments(string $paymentMethod): array
    {
        $method = strtoupper(trim($paymentMethod));

        if ($method === 'QRIS') {
            return ['other_qris', 'gopay', 'shopeepay'];
        }

        if (in_array($method, ['BANK', 'BANK_TRANSFER', 'VA', 'VIRTUAL_ACCOUNT', 'TRANSFER'], true)) {
            return [
                'bca_va',
                'bni_va',
                'bri_va',
                'mandiri_va',
                'permata_va',
                'echannel',
                'other_va',
                'bank_transfer',
            ];
        }

        return ['other_qris', 'gopay', 'shopeepay', 'bca_va', 'bni_va', 'bri_va', 'mandiri_va', 'permata_va'];
    }
}

/*
|--------------------------------------------------------------------------
| 1. HALAMAN UTAMA / KIOSK BERANDA
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    $menus = Schema::hasTable('menus')
        ? DB::table('menus')->get()
        : (Schema::hasTable('products') ? DB::table('products')->get() : collect());

    foreach (['kiosk.index', 'kiosk', 'home', 'index', 'welcome'] as $viewName) {
        if (view()->exists($viewName)) {
            return view($viewName, ['menus' => $menus]);
        }
    }

    abort(404, 'View halaman utama tidak ditemukan.');
})->name('home');

/*
|--------------------------------------------------------------------------
| 2. AUTENTIKASI (LOGIN, REGISTER, ADMIN LOGIN, GOOGLE OAUTH, LOGOUT)
|--------------------------------------------------------------------------
*/
Route::get('/login', function () {
    foreach (['auth.login', 'login', 'kiosk.index'] as $viewName) {
        if (view()->exists($viewName)) {
            return view($viewName);
        }
    }

    return redirect()->route('home');
})->name('login');

Route::get('/admin/login', function () {
    foreach (['admin.login', 'auth.admin-login', 'auth.login', 'login', 'kiosk.index'] as $viewName) {
        if (view()->exists($viewName)) {
            return view($viewName);
        }
    }

    return redirect()->route('home');
})->name('admin.login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email'    => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();
        $user = Auth::user();

        $role = ($user && isset($user->role)) ? (string) $user->role : '';
        $isAdminFlag = ($user && isset($user->is_admin)) ? (bool) $user->is_admin : false;

        if ($role === 'admin' || $isAdminFlag) {
            return redirect()->intended(route('admin.traffic'));
        }

        return redirect()->intended(route('home'));
    }

    return back()
        ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
        ->withInput($request->only('email'));
})->name('login.post');

Route::post('/register', function (Request $request) {
    $validated = $request->validate([
        'name'     => ['required', 'string', 'max:255'],
        'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:6'],
    ]);

    $userData = [
        'name'     => $validated['name'],
        'email'    => $validated['email'],
        'password' => Hash::make($validated['password']),
    ];

    if (Schema::hasColumn('users', 'role')) {
        $userData['role'] = 'customer';
    }
    if (Schema::hasColumn('users', 'email_verified_at')) {
        $userData['email_verified_at'] = now();
    }

    $user = User::create($userData);
    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->route('home')->with('success', 'Pendaftaran berhasil! Selamat datang, ' . $user->name . '.');
})->name('register');

Route::get('/auth/google', function () {
    if (!class_exists(Socialite::class)) {
        return redirect()->route('home')->with('error', 'Laravel Socialite belum terpasang.');
    }

    return Socialite::driver('google')->redirect();
})->name('google.login');

Route::get('/auth/google/callback', function () {
    try {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            $googleUser = Socialite::driver('google')->stateless()->user();
        }

        $email = (string) $googleUser->getEmail();
        $user = User::where('email', $email)->first();

        if (!$user) {
            $newUserData = [
                'name'     => (string) ($googleUser->getName() ?: 'Pelanggan Jajanan Hits'),
                'email'    => $email,
                'password' => Hash::make(Str::random(24)),
            ];

            if (Schema::hasColumn('users', 'google_id')) {
                $newUserData['google_id'] = (string) $googleUser->getId();
            }
            if (Schema::hasColumn('users', 'role')) {
                $newUserData['role'] = 'customer';
            }
            if (Schema::hasColumn('users', 'email_verified_at')) {
                $newUserData['email_verified_at'] = now();
            }

            $user = User::create($newUserData);
        } elseif (Schema::hasColumn('users', 'google_id') && empty($user->google_id)) {
            $user->google_id = (string) $googleUser->getId();
            $user->save();
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        $role = isset($user->role) ? (string) $user->role : '';
        $isAdminFlag = isset($user->is_admin) ? (bool) $user->is_admin : false;

        return ($role === 'admin' || $isAdminFlag)
            ? redirect()->route('admin.traffic')
            : redirect()->route('home');
    } catch (\Throwable $e) {
        Log::error('Google OAuth Error: ' . $e->getMessage());
        return redirect()->route('home')->with('error', 'Login Google gagal, silakan coba lagi.');
    }
})->name('google.callback');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->name('logout');

/*
|--------------------------------------------------------------------------
| 3. CHECKOUT MIDTRANS (QRIS & PEMBAYARAN BANK) + TUNAI
|--------------------------------------------------------------------------
*/
Route::get('/midtrans/debug', function () {
    $serverKey = cleanMidtransServerKey();
    $isProd = detectMidtransProductionMode($serverKey);
    $len = strlen($serverKey);
    $masked = $len > 10
        ? substr($serverKey, 0, 14) . '...' . substr($serverKey, -4)
        : ($len > 0 ? '[TERISI PENDEK]' : '[KOSONG]');

    return response()->json([
        'has_server_key' => $serverKey !== '',
        'key_length'     => $len,
        'key_preview'    => $masked,
        'mode'           => $isProd ? 'Production' : 'Sandbox',
        'endpoint'       => $isProd
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions',
    ]);
});

Route::post('/order/cash', function (Request $request) {
    return processManualOrder($request, 'TUNAI');
})->name('order.cash');

Route::post('/midtrans/checkout', function (Request $request) {
    $total = (int) round((float) $request->input('total', $request->input('total_price', 0)));
    if ($total <= 0) {
        return response()->json([
            'status'  => 'error',
            'message' => 'Total pembayaran tidak valid.',
        ], 422);
    }

    $rawMethod     = strtoupper((string) $request->input('payment_method', $request->input('payment_type', 'QRIS')));
    $paymentMethod = in_array($rawMethod, ['BANK', 'BANK_TRANSFER', 'VA', 'VIRTUAL_ACCOUNT', 'TRANSFER'], true)
        ? 'BANK'
        : ($rawMethod === 'QRIS' ? 'QRIS' : $rawMethod);
    $orderType     = (string) $request->input('order_type', 'Take Away');
    $user          = Auth::user();

    $customerName = ($user && isset($user->name) && $user->name !== '')
        ? (string) $user->name
        : (string) $request->input('customer_name', 'Pelanggan Jajanan Hits');
    $customerEmail = ($user && isset($user->email) && $user->email !== '')
        ? (string) $user->email
        : (string) $request->input('customer_email', 'customer@jajananhits.com');
    $orderCode = 'JH7-' . time() . '-' . random_int(100, 999);

    $isDirectCash = in_array($paymentMethod, ['TUNAI', 'CASH'], true);
    $snapToken = null;
    $midtransRedirectUrl = null;
    $midtransError = null;

    if (!$isDirectCash) {
        $serverKey = cleanMidtransServerKey();

        if ($serverKey === '') {
            $midtransError = 'MIDTRANS_SERVER_KEY belum terpasang atau kosong saat dibaca Laravel.';
        } else {
            $isProduction = detectMidtransProductionMode($serverKey);
            $snapEndpoint = $isProduction
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            $payload = [
                'transaction_details' => [
                    'order_id'     => $orderCode,
                    'gross_amount' => $total,
                ],
                'customer_details' => [
                    'first_name' => $customerName,
                    'email'      => $customerEmail,
                ],
                'enabled_payments' => resolveMidtransEnabledPayments($paymentMethod),
            ];

            try {
                $response = Http::withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->timeout(20)
                    ->post($snapEndpoint, $payload);

                $jsonBody = $response->json() ?? [];
                if ($response->successful() && !empty($jsonBody['token'])) {
                    $snapToken = $jsonBody['token'];
                    $midtransRedirectUrl = $jsonBody['redirect_url'] ?? null;
                } else {
                    $modeLabel = $isProduction ? 'Production' : 'Sandbox';
                    $detailMsg = is_array($jsonBody['error_messages'] ?? null)
                        ? implode(', ', $jsonBody['error_messages'])
                        : ($jsonBody['status_message'] ?? $response->body());
                    $midtransError = 'Midtrans HTTP ' . $response->status() . ' (Mode: ' . $modeLabel . ')' . ($detailMsg !== '' ? ': ' . $detailMsg : '');
                }
            } catch (\Throwable $e) {
                Log::warning('Midtrans Snap request gagal: ' . $e->getMessage());
                $midtransError = 'Koneksi ke Midtrans gagal: ' . $e->getMessage();
            }
        }
    }

    $items = is_array($request->input('items')) ? $request->input('items') : [];
    $serviceFee = (int) $request->input('service_fee', 2000);
    $paymentLabel = $isDirectCash ? $paymentMethod : 'MIDTRANS-' . $paymentMethod;
    $statusLabel = $isDirectCash ? 'paid' : 'pending';

    try {
        if (Schema::hasTable('orders')) {
            $orderData = [];
            if (Schema::hasColumn('orders', 'order_code')) $orderData['order_code'] = $orderCode;
            if (Schema::hasColumn('orders', 'order_id')) $orderData['order_id'] = $orderCode;
            if (Schema::hasColumn('orders', 'user_id') && $user) $orderData['user_id'] = $user->id;
            if (Schema::hasColumn('orders', 'customer_name')) $orderData['customer_name'] = $customerName;
            if (Schema::hasColumn('orders', 'customer_email')) $orderData['customer_email'] = $customerEmail;
            if (Schema::hasColumn('orders', 'email')) $orderData['email'] = $customerEmail;
            if (Schema::hasColumn('orders', 'phone')) $orderData['phone'] = '081234567890';
            if (Schema::hasColumn('orders', 'order_type')) $orderData['order_type'] = $orderType;
            if (Schema::hasColumn('orders', 'payment_type')) $orderData['payment_type'] = $paymentLabel;
            if (Schema::hasColumn('orders', 'payment_method')) $orderData['payment_method'] = $paymentLabel;
            if (Schema::hasColumn('orders', 'total_price')) $orderData['total_price'] = $total;
            if (Schema::hasColumn('orders', 'total_amount')) $orderData['total_amount'] = $total;
            if (Schema::hasColumn('orders', 'total')) $orderData['total'] = $total;
            if (Schema::hasColumn('orders', 'service_fee')) $orderData['service_fee'] = $serviceFee;
            if (Schema::hasColumn('orders', 'status')) $orderData['status'] = $statusLabel;
            if (Schema::hasColumn('orders', 'snap_token') && $snapToken) $orderData['snap_token'] = $snapToken;
            if (Schema::hasColumn('orders', 'created_at')) $orderData['created_at'] = now();
            if (Schema::hasColumn('orders', 'updated_at')) $orderData['updated_at'] = now();

            $orderIdDb = DB::table('orders')->insertGetId($orderData);

            if (!empty($items) && Schema::hasTable('order_items')) {
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $qty   = max(1, (int) ($item['qty'] ?? $item['quantity'] ?? 1));
                    $price = (int) ($item['price'] ?? 0);
                    $name  = (string) ($item['name'] ?? 'Menu Jajanan Hits');

                    $itemRow = [];
                    if (Schema::hasColumn('order_items', 'order_id')) $itemRow['order_id'] = $orderIdDb;
                    if (Schema::hasColumn('order_items', 'menu_name')) $itemRow['menu_name'] = $name;
                    if (Schema::hasColumn('order_items', 'name')) $itemRow['name'] = $name;
                    if (Schema::hasColumn('order_items', 'qty')) $itemRow['qty'] = $qty;
                    if (Schema::hasColumn('order_items', 'quantity')) $itemRow['quantity'] = $qty;
                    if (Schema::hasColumn('order_items', 'price')) $itemRow['price'] = $price;
                    if (Schema::hasColumn('order_items', 'subtotal')) $itemRow['subtotal'] = $qty * $price;
                    if (Schema::hasColumn('order_items', 'created_at')) $itemRow['created_at'] = now();
                    if (Schema::hasColumn('order_items', 'updated_at')) $itemRow['updated_at'] = now();

                    if (!empty($itemRow)) {
                        DB::table('order_items')->insert($itemRow);
                    }
                }
            }
        }
    } catch (\Throwable $e) {
        Log::error('Simpan order gagal saat checkout: ' . $e->getMessage());
    }

    if (!$isDirectCash && !$snapToken) {
        return response()->json([
            'status'         => 'error',
            'message'        => $midtransError ?: 'Snap token tidak berhasil dibuat.',
            'midtrans_error' => $midtransError,
            'order_code'     => $orderCode,
        ], 200)->header('X-Checkout-Handler', 'routes-web-midtrans-only');
    }

    return response()->json([
        'status'         => 'success',
        'snap_token'     => $snapToken,
        'order_code'     => $orderCode,
        'payment_method' => $paymentMethod,
        'midtrans_url'   => $midtransRedirectUrl,
        'redirect_url'   => $midtransRedirectUrl ?: url('/'),
        'midtrans_error' => $midtransError,
    ], 200)->header('X-Checkout-Handler', 'routes-web-midtrans-only');
})->name('midtrans.checkout');

/*
|--------------------------------------------------------------------------
| 4. MIDTRANS WEBHOOK NOTIFICATION (ANTI-403)
|--------------------------------------------------------------------------
*/
Route::post('/midtrans/notification', function (Request $request) {
    $payload = $request->all();

    $orderCode         = (string) ($payload['order_id'] ?? '');
    $statusCode        = (string) ($payload['status_code'] ?? '');
    $grossAmount       = (string) ($payload['gross_amount'] ?? '');
    $signatureKey      = (string) ($payload['signature_key'] ?? '');
    $transactionStatus = (string) ($payload['transaction_status'] ?? '');
    $fraudStatus       = (string) ($payload['fraud_status'] ?? '');

    if ($orderCode === '' || str_starts_with($orderCode, 'payment_notif_test_')) {
        return response()->json(['status' => 'ok', 'message' => 'Test notification acknowledged'], 200);
    }

    $serverKey = cleanMidtransServerKey();
    $expectedSignature = hash('sha512', $orderCode . $statusCode . $grossAmount . $serverKey);

    if ($signatureKey === '' || !hash_equals($expectedSignature, $signatureKey)) {
        Log::warning('Midtrans signature tidak cocok', ['order_code' => $orderCode]);
        return response()->json(['status' => 'ignored', 'message' => 'Signature mismatch'], 200);
    }

    $query = DB::table('orders')->where('order_code', $orderCode);
    if (Schema::hasColumn('orders', 'order_id')) {
        $query->orWhere('order_id', $orderCode);
    }
    $order = $query->first();

    if (!$order) {
        return response()->json(['status' => 'ok', 'message' => 'Order not found'], 200);
    }

    $currentStatus = isset($order->status) ? (string) $order->status : 'pending';

    if ($transactionStatus === 'capture') {
        $newStatus = ($fraudStatus === 'accept') ? 'paid' : 'pending';
    } elseif ($transactionStatus === 'settlement') {
        $newStatus = 'paid';
    } elseif ($transactionStatus === 'pending') {
        $newStatus = 'pending';
    } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)) {
        $newStatus = 'expired';
    } else {
        $newStatus = $currentStatus;
    }

    $updateData = ['status' => $newStatus];
    if (Schema::hasColumn('orders', 'updated_at')) {
        $updateData['updated_at'] = now();
    }

    DB::table('orders')->where('id', $order->id)->update($updateData);

    return response()->json(['status' => 'ok'], 200);
})->name('midtrans.notification');

/*
|--------------------------------------------------------------------------
| 5. DASHBOARD ADMIN TRAFFIC & HAPUS DATA TRANSAKSI
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    Route::get('/admin/traffic', function () {
        $user = Auth::user();
        $role = ($user && isset($user->role)) ? (string) $user->role : '';
        $isAdminFlag = ($user && isset($user->is_admin)) ? (bool) $user->is_admin : false;

        if (Schema::hasColumn('users', 'role') && $role !== 'admin' && !$isAdminFlag) {
            abort(403, 'Akses khusus Admin.');
        }

        $paidStatuses = ['paid', 'settlement', 'success'];

        $totalRevenue = (int) DB::table('orders')
            ->whereIn('status', $paidStatuses)
            ->sum('total_price');

        $totalOrders = (int) DB::table('orders')->count();

        $paidOrders = (int) DB::table('orders')
            ->whereIn('status', $paidStatuses)
            ->count();

        $totalCustomers = Schema::hasColumn('users', 'role')
            ? (int) DB::table('users')->where('role', '!=', 'admin')->count()
            : (int) DB::table('users')->count();

        $recentOrders = DB::table('orders')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $topMenus = collect();
        if (Schema::hasTable('order_items')) {
            $nameCol = Schema::hasColumn('order_items', 'menu_name') ? 'order_items.menu_name' : 'order_items.name';
            $qtyCol  = Schema::hasColumn('order_items', 'qty') ? 'order_items.qty' : 'order_items.quantity';

            $topMenus = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', $paidStatuses)
                ->select(
                    DB::raw("$nameCol as menu_name"),
                    DB::raw("SUM($qtyCol) as total_qty"),
                    DB::raw("SUM($qtyCol * order_items.price) as total_sales")
                )
                ->groupBy(DB::raw($nameCol))
                ->orderByDesc('total_qty')
                ->limit(5)
                ->get();
        }

        foreach (['traffic', 'admin.traffic'] as $viewName) {
            if (view()->exists($viewName)) {
                return view($viewName, [
                    'totalRevenue'   => $totalRevenue,
                    'totalOrders'    => $totalOrders,
                    'paidOrders'     => $paidOrders,
                    'totalCustomers' => $totalCustomers,
                    'recentOrders'   => $recentOrders,
                    'topMenus'       => $topMenus,
                ]);
            }
        }

        abort(404, 'View traffic.blade.php tidak ditemukan.');
    })->name('admin.traffic');

    Route::delete('/admin/traffic/{id}', function ($id) {
        $query = DB::table('orders')
            ->where('id', $id)
            ->orWhere('order_code', $id);

        if (Schema::hasColumn('orders', 'order_id')) {
            $query->orWhere('order_id', $id);
        }

        $order = $query->first();

        if (!$order) {
            return back()->with('success', 'Data transaksi tidak ditemukan.');
        }

        if (Schema::hasTable('order_items')) {
            DB::table('order_items')->where('order_id', $order->id)->delete();
        }

        DB::table('orders')->where('id', $order->id)->delete();

        $codeLabel = isset($order->order_code) ? (string) $order->order_code : (string) $id;
        return back()->with('success', 'Transaksi ' . $codeLabel . ' berhasil dihapus.');
    })->name('admin.traffic.destroy');

    Route::delete('/admin/traffic-clear-pending', function () {
        $pendingIds = DB::table('orders')
            ->whereIn('status', ['pending', 'expired', 'cancel', 'deny'])
            ->pluck('id');

        $count = $pendingIds->count();

        if ($count > 0) {
            if (Schema::hasTable('order_items')) {
                DB::table('order_items')->whereIn('order_id', $pendingIds)->delete();
            }

            DB::table('orders')->whereIn('id', $pendingIds)->delete();
        }

        return back()->with('success', $count . ' transaksi Pending/Expired berhasil dihapus.');
    })->name('admin.traffic.clearPending');
});