<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // <-- Pastikan baris ini ada di sini!
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Carbon\Carbon;

class AuthCustomController 
{
    // --- 1. GOOGLE OAUTH ---
    public function redirectToGoogle() {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback() {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                $user->update(['google_id' => $googleUser->getId()]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(uniqid())
                ]);
            }

            Auth::login($user);
            return redirect()->to('/')->with('success', 'Berhasil masuk dengan akun Google!');
        } catch (\Exception $e) {
            return redirect()->to('/')->with('error', 'Gagal login dengan Google. Silakan coba lagi.');
        }
    }

    // ... (lanjutan method sendOtp dan verifyOtp Anda)
}