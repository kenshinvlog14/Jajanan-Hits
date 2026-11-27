<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Mail\SendOtpMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function sendOtp(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
        ]);

        $otp = rand(100000, 999999);

        Cache::put('otp_' . $request->email, [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'otp' => $otp
        ], now()->addMinutes(10));

        try {
            Mail::to($request->email)->send(new SendOtpMail($otp));

            return response()->json([
                'status' => 'success',
                'message' => 'Kode OTP berhasil dikirim ke Gmail Anda!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengirim email: ' . $e->getMessage()
            ], 500);
        }
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $cachedData = Cache::get('otp_' . $request->email);

        if (!$cachedData || $cachedData['otp'] != $request->otp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode OTP salah atau sudah kadaluarsa.'
            ], 400);
        }

        $user = User::create([
            'name' => $cachedData['name'],
            'email' => $cachedData['email'],
            'password' => $cachedData['password'],
        ]);

        Cache::forget('otp_' . $request->email);
        auth()->login($user);

        return response()->json([
            'status' => 'success',
            'message' => 'Akun berhasil diverifikasi dan terdaftar!'
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized'
            ], 401);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Data diri berhasil diperbarui!'
        ]);
    }
}