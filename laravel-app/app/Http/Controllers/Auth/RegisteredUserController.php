<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['mahasiswa', 'pic'])],
            'nama' => ['required', 'string', 'max:100'],
            'nim' => ['required', 'string', 'max:30', 'unique:users,nim'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'username' => [
                'required',
                'string',
                'min:4',
                'max:50',
                'regex:/^[A-Za-z0-9_.-]+$/',
                'unique:users,username',
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'persetujuan' => ['accepted'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'persetujuan.accepted' => 'Anda harus menyetujui ketentuan pendaftaran.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'email.unique' => 'Email sudah terdaftar.',
            'username.unique' => 'Username sudah terdaftar.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
        ]);

        $validated['email'] = mb_strtolower($validated['email']);
        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = 'aktif';

        User::query()->create($validated);

        return redirect()
            ->route('login')
            ->with('success', 'Pendaftaran berhasil. Silakan masuk menggunakan akun Anda.');
    }
}
