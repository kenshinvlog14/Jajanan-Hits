<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class SocialController
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            
            $user = User::updateOrCreate([
                'email' => $googleUser->getEmail(),
            ], [
                'name' => $googleUser->getName(),
                'password' => bcrypt(uniqid()),
                'is_verified_at' => now(),
            ]);

            Auth::login($user);

            return redirect('/')->with('success', 'Berhasil login dengan Google!');
        } catch (\Exception $e) {
            return redirect('/')->with('error', 'Gagal login dengan Google. Silakan coba lagi.');
        }
    }
}