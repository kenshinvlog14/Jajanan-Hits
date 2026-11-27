@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4">
    <div class="bg-white p-8 rounded-2xl shadow-sm border">
        <h2 class="text-2xl font-black text-gray-800 mb-6">Pengaturan Profil Admin</h2>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ $user->name }}" required class="w-full px-4 py-2 border rounded-lg font-medium">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Alamat Email</label>
                <input type="email" name="email" value="{{ $user->email }}" required class="w-full px-4 py-2 border rounded-lg font-medium">
            </div>
            <div class="pt-4">
                <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-lg shadow transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection