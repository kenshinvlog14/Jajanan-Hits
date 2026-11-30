<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthCustomController extends Controller
{
    private function getGoogleCallbackUrl(): string
    {
        $url = url('/auth/google/callback');

        if (!app()->environment('local')) {
            $url = preg_replace('/^http:/i', 'https:', $url);
        }

        return $url;
    }

    public function redirectToGoogle(Request $request)
    {
        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
        $clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET');

        if (empty($clientId) || empty($clientSecret)) {
            return redirect('/')->with('error', 'Variabel GOOGLE_CLIENT_ID atau GOOGLE_CLIENT_SECRET belum terbaca di Railway.');
        }

        config([
            'services.google.client_id' => $clientId,
            'services.google.client_secret' => $clientSecret,
            'services.google.redirect' => $this->getGoogleCallbackUrl(),
        ]);

        return Socialite::driver('google')
            ->stateless()
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
            $clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET');

            config([
                'services.google.client_id' => $clientId,
                'services.google.client_secret' => $clientSecret,
                'services.google.redirect' => $this->getGoogleCallbackUrl(),
            ]);

            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();

            $email = $googleUser->getEmail();
            $name = $googleUser->getName() ?: $googleUser->getNickname() ?: 'Pelanggan Google';

            $existingUser = DB::table('users')->where('email', $email)->first();

            if ($existingUser) {
                $updateData = [
                    'name' => $name,
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('users', 'google_id') && empty($existingUser->google_id)) {
                    $updateData['google_id'] = $googleUser->getId();
                }

                DB::table('users')->where('id', $existingUser->id)->update($updateData);
                $user = User::find($existingUser->id);
            } else {
                $insertData = [
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make(Str::random(24)),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn('users', 'role')) {
                    $insertData['role'] = $email === 'admin@jajananhits.com' ? 'admin' : 'customer';
                }

                if (Schema::hasColumn('users', 'google_id')) {
                    $insertData['google_id'] = $googleUser->getId();
                }

                $newId = DB::table('users')->insertGetId($insertData);
                $user = User::find($newId);
            }

            Auth::login($user, true);

            return redirect('/')->with('success', 'Berhasil masuk dengan akun Google!');
        } catch (\Throwable $e) {
            return redirect('/')->with('error', 'Detail gagal Google: ' . $e->getMessage());
        }
    }
}