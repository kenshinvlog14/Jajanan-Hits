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
    public function redirectToGoogle(Request $request)
    {
        // Simpan penanda jika login Google dipicu dari halaman /admin/login
        if ($request->query('admin') == '1') {
            session(['google_admin_login' => true]);
        } else {
            session()->forget('google_admin_login');
        }

        return Socialite::driver('google')->stateless()->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            $isAdminLogin = session()->pull('google_admin_login', false);

            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Akun sudah ada: JANGAN timpa password agar login manual tetap berfungsi
                $updateData = [
                    'name' => $googleUser->getName() ?? $user->name,
                ];
                if (Schema::hasColumn('users', 'google_id') && empty($user->google_id)) {
                    $updateData['google_id'] = $googleUser->getId();
                }
                $user->update($updateData);
            } else {
                // Akun baru: buat dengan password acak
                $createData = [
                    'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Pelanggan Google',
                    'email' => $googleUser->getEmail(),
                    'password' => bcrypt(Str::random(24)),
                ];
                if (Schema::hasColumn('users', 'google_id')) {
                    $createData['google_id'] = $googleUser->getId();
                }
                $user = User::create($createData);
            }

            // Jika login berasal dari halaman /admin/login, wajib ber-role admin
            if ($isAdminLogin && ($user->role ?? '') !== 'admin') {
                return redirect()->route('admin.login')
                    ->with('error', 'Akun Google (' . $user->email . ') tidak memiliki hak akses Administrator.');
            }

            Auth::login($user, true);

            // Jika role adalah admin, langsung arahkan ke Dashboard Data Traffic
            if (($user->role ?? '') === 'admin') {
                return redirect()->route('admin.traffic')->with('success', 'Selamat datang Admin!');
            }

            return redirect('/')->with('success', 'Berhasil masuk dengan akun Google!');
        } catch (\Throwable $e) {
            $redirectRoute = session()->pull('google_admin_login', false) ? route('admin.login') : '/';
            return redirect($redirectRoute)->with('error', 'Gagal login Google: ' . $e->getMessage());
        }
    }
}