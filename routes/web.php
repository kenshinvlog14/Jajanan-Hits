<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\AuthCustomController;
use App\Http\Controllers\Admin\TrafficController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('kiosk.index');
})->name('home');

// Google OAuth Routes
Route::get('/auth/google', [AuthCustomController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [AuthCustomController::class, 'handleGoogleCallback']);

// OTP Registration & Verification Routes
Route::post('/register/send-otp', [AuthCustomController::class, 'sendOtp']);
Route::post('/register/verify-otp', [AuthCustomController::class, 'verifyOtp']);

// Standard Login Routes
Route::get('/login', function () {
    return redirect('/')->with('open_login', true);
})->name('login');

Route::post('/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    if (Auth::attempt($credentials, $request->boolean('remember'))) {
        $request->session()->regenerate();

        // Jika role adalah admin, langsung arahkan ke Dashboard Data Traffic
        if ((Auth::user()->role ?? '') === 'admin') {
            return redirect()->route('admin.traffic')->with('success', 'Selamat datang Admin!');
        }

        return redirect()->intended('/')->with('success', 'Berhasil masuk! Selamat datang kembali.');
    }

    return redirect('/')->with('error', 'Email atau password salah.')->withInput($request->only('email'));
});

// Dedicated Admin Login Routes
Route::get('/admin/login', function () {
    if (Auth::check() && (Auth::user()->role ?? '') === 'admin') {
        return redirect()->route('admin.traffic');
    }
    return view('admin.login');
})->name('admin.login');

Route::post('/admin/login', function (Request $request) {
    $credentials = $request->validate([
        'email' => ['required', 'email'],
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

// Logout Route
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/')->with('success', 'Anda telah keluar dari akun.');
})->name('logout');

// Authenticated Group Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/profile/update', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Dashboard Admin Data Traffic (Hanya untuk role 'admin')
    Route::get('/admin/traffic', function (Request $request) {
        if ((Auth::user()->role ?? '') !== 'admin') {
            return redirect('/')->with('error', 'Akses ditolak. Halaman ini khusus Admin.');
        }
        return app(TrafficController::class)->index($request);
    })->name('admin.traffic');
});

// Endpoint Simpan Pesanan Tunai (Cash) ke Database
Route::post('/order/cash', function (Request $request) {
    $orderCode = 'JH7-' . time() . '-' . rand(100, 999);
    $total = (int) $request->input('total', 0);
    $items = $request->input('items', []);

    $orderId = DB::table('orders')->insertGetId([
        'order_code'    => $orderCode,
        'user_id'       => Auth::id(),
        'customer_name' => Auth::check() ? Auth::user()->name : 'Pelanggan Kiosk',
        'order_type'    => $request->input('order_type', 'Take Away'),
        'payment_type'  => 'TUNAI',
        'total_price'   => $total,
        'status'        => 'paid',
        'created_at'    => now(),
        'updated_at'    => now(),
    ]);

    foreach ($items as $item) {
        DB::table('order_items')->insert([
            'order_id'   => $orderId,
            'menu_name'  => $item['name'],
            'price'      => (int) $item['price'],
            'quantity'   => (int) $item['qty'],
            'subtotal'   => (int) $item['price'] * (int) $item['qty'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return response()->json(['status' => 'success', 'order_code' => $orderCode]);
})->name('order.cash');

// Midtrans Snap Token Generator (Simpan Order Pending + Request Token)
Route::post('/midtrans/token', function (Request $request) {
    $serverKey = env('MIDTRANS_SERVER_KEY');
    $isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
    $snapUrl = $isProduction
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    $orderCode = 'JH7-' . time() . '-' . rand(100, 999);
    $grossAmount = (int) $request->input('total', 5500);
    $paymentMethod = $request->input('payment_method', 'QRIS');
    $items = $request->input('items', []);

    // Simpan ke tabel orders dengan status 'pending'
    $orderId = DB::table('orders')->insertGetId([
        'order_code'    => $orderCode,
        'user_id'       => Auth::id(),
        'customer_name' => Auth::check() ? Auth::user()->name : 'Pelanggan Jajanan Hits 7',
        'order_type'    => $request->input('order_type', 'Take Away'),
        'payment_type'  => $paymentMethod,
        'total_price'   => $grossAmount,
        'status'        => 'pending',
        'created_at'    => now(),
        'updated_at'    => now(),
    ]);

    foreach ($items as $item) {
        DB::table('order_items')->insert([
            'order_id'   => $orderId,
            'menu_name'  => $item['name'],
            'price'      => (int) $item['price'],
            'quantity'   => (int) $item['qty'],
            'subtotal'   => (int) $item['price'] * (int) $item['qty'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $payload = [
        'transaction_details' => [
            'order_id' => $orderCode,
            'gross_amount' => $grossAmount,
        ],
        'customer_details' => [
            'first_name' => Auth::check() ? Auth::user()->name : 'Pelanggan Jajanan Hits 7',
            'email' => Auth::check() ? Auth::user()->email : 'customer@jajananhits7.com',
        ],
    ];

    if ($paymentMethod === 'QRIS') {
        $payload['enabled_payments'] = ['other_qris', 'gopay', 'shopeepay'];
    }

    $response = Http::withBasicAuth($serverKey, '')
        ->withHeaders(['Accept' => 'application/json'])
        ->post($snapUrl, $payload);

    $resData = $response->json();
    $resData['order_code'] = $orderCode;

    return response()->json($resData, $response->status());
})->name('midtrans.token');

// Update Status Lunas Langsung dari Callback Frontend Snap onSuccess (Fallback untuk Sandbox/Local)
Route::post('/midtrans/confirm-client', function (Request $request) {
    $orderCode = $request->input('order_code');
    if ($orderCode) {
        DB::table('orders')->where('order_code', $orderCode)->update([
            'status'     => 'paid',
            'updated_at' => now(),
        ]);
    }
    return response()->json(['status' => 'updated']);
})->name('midtrans.confirm');

// Midtrans Webhook / Notification Callback Resmi
Route::post('/midtrans/callback', function (Request $request) {
    $orderCode = $request->input('order_id');
    $transactionStatus = $request->input('transaction_status');

    if ($orderCode) {
        if (in_array($transactionStatus, ['capture', 'settlement'])) {
            DB::table('orders')->where('order_code', $orderCode)->update(['status' => 'paid', 'updated_at' => now()]);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            DB::table('orders')->where('order_code', $orderCode)->update(['status' => 'failed', 'updated_at' => now()]);
        }
    }

    return response()->json(['status' => 'ok']);
});

use Illuminate\Support\Facades\Artisan;

Route::get('/setup-admin', function () {
    Artisan::call('migrate', ['--force' => true]);
    \App\Models\User::where('email', 'vlogica27@gmail.com')->update(['role' => 'admin']);
    return 'Migrasi tabel selesai & vlogica27@gmail.com sudah menjadi Admin!';
});