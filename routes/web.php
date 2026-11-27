<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\AuthCustomController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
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
Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store']);

// Logout Route
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout');

// Authenticated Group Routes
Route::middleware(['auth'])->group(function () {
    Route::post('/profile/update', [AuthController::class, 'updateProfile'])->name('profile.update');
});

// Midtrans Snap Token Generator (Khusus QRIS & Transfer)
Route::post('/midtrans/token', function (Request $request) {
    $serverKey = env('MIDTRANS_SERVER_KEY');
    $isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
    $snapUrl = $isProduction
        ? 'https://app.midtrans.com/snap/v1/transactions'
        : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    $orderId = 'JH7-' . time() . '-' . rand(100, 999);
    $grossAmount = (int) $request->input('total', 5500);

    $payload = [
        'transaction_details' => [
            'order_id' => $orderId,
            'gross_amount' => $grossAmount,
        ],
        'customer_details' => [
            'first_name' => Auth::check() ? Auth::user()->name : 'Pelanggan Jajanan Hits 7',
            'email' => Auth::check() ? Auth::user()->email : 'customer@jajananhits7.com',
        ],
    ];

    // Kunci metode ke QRIS jika user memilih QRIS
    if ($request->input('payment_method') === 'QRIS') {
        $payload['enabled_payments'] = ['other_qris', 'gopay', 'shopeepay'];
    }

    $response = Http::withBasicAuth($serverKey, '')
        ->withHeaders(['Accept' => 'application/json'])
        ->post($snapUrl, $payload);

    return response()->json($response->json(), $response->status());
})->name('midtrans.token');

// Midtrans Webhook / Notification Callback
Route::post('/midtrans/callback', function (Request $request) {
    return response()->json(['status' => 'ok']);
});