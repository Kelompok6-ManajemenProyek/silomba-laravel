<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ], [], [
            'username' => 'username atau email',
            'password' => 'kata sandi',
        ]);

        $identity = trim($credentials['username']);
        $user = User::query()
            ->where('username', $identity)
            ->orWhere('email', mb_strtolower($identity))
            ->first();

        if (! $user || $user->status !== 'aktif') {
            throw ValidationException::withMessages([
                'username' => 'Username/email atau kata sandi salah.',
            ]);
        }

        $storedPassword = (string) $user->getAuthPassword();
        $passwordInfo = password_get_info($storedPassword);
        $isLegacyPlaintext = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';

        $passwordIsValid = $isLegacyPlaintext
            ? hash_equals($storedPassword, $credentials['password'])
            : password_verify($credentials['password'], $storedPassword);

        if (
            ! $passwordIsValid
            || ! in_array($user->role, ['akama', 'pic', 'mahasiswa'], true)
        ) {
            throw ValidationException::withMessages([
                'username' => 'Username/email atau kata sandi salah.',
            ]);
        }

        if (
            $isLegacyPlaintext
            || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)
        ) {
            $user->forceFill([
                'password' => Hash::make($credentials['password']),
            ])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar.');
    }
}
