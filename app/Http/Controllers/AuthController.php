<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthCustomController extends Controller
{
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            $userData = [
                'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Pelanggan Google',
                'password' => bcrypt(Str::random(24)),
            ];

            if (Schema::hasColumn('users', 'google_id')) {
                $userData['google_id'] = $googleUser->getId();
            }

            $user = User::updateOrCreate(
                ['email' => $googleUser->getEmail()],
                $userData
            );

            Auth::login($user, true);

            return redirect('/')->with('success', 'Berhasil masuk dengan akun Google!');
        } catch (\Throwable $e) {
            return redirect('/')->with('error', 'Gagal login Google: ' . $e->getMessage());
        }
    }
}