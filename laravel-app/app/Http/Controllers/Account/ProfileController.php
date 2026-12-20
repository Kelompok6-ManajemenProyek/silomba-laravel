<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $action = $request->input('action');

        if ($action === 'profile') {
            $rules = [
                'nama' => ['required', 'string', 'max:150'],
                'email' => [
                    'required',
                    'email',
                    'max:150',
                    Rule::unique('users', 'email')->ignore($request->user()->id),
                ],
                'no_telpon' => ['nullable', 'string', 'max:25'],
            ];
            if ($request->user()->role === 'mahasiswa') {
                $rules += [
                    'nim' => [
                        'required',
                        'string',
                        'max:30',
                        Rule::unique('users', 'nim')->ignore($request->user()->id),
                    ],
                    'fakultas' => ['nullable', 'string', 'max:150'],
                    'program_studi' => ['nullable', 'string', 'max:150'],
                ];
            }

            $validated = $request->validate($rules, [
                'email.unique' => 'Email sudah digunakan akun lain.',
                'nim.unique' => 'NIM sudah digunakan akun lain.',
            ]);
            $updates = [
                'nama' => $validated['nama'],
                'email' => mb_strtolower($validated['email']),
                'no_telpon' => $validated['no_telpon'] ?: null,
            ];
            if ($request->user()->role === 'mahasiswa') {
                $updates += [
                    'nim' => $validated['nim'],
                    'fakultas' => $validated['fakultas'] ?: null,
                    'program_studi' => $validated['program_studi'] ?: null,
                ];
            }

            DB::table('users')
                ->where('id', $request->user()->id)
                ->update($updates + ['updated_at' => now()]);

            return back()->with('success', 'Profil berhasil diperbarui.');
        }

        if ($action === 'password') {
            $validated = $request->validate([
                'current_password' => ['required', 'string'],
                'new_password' => ['required', 'string', 'min:8'],
                'confirm_password' => ['required', 'same:new_password'],
            ], [
                'confirm_password.same' => 'Konfirmasi kata sandi tidak sama.',
            ]);

            $storedPassword = (string) $request->user()->getAuthPassword();
            $passwordInfo = password_get_info($storedPassword);
            $isLegacyPlaintext = ($passwordInfo['algoName'] ?? 'unknown') === 'unknown';
            $currentPasswordMatches = $isLegacyPlaintext
                ? hash_equals($storedPassword, $validated['current_password'])
                : Hash::check($validated['current_password'], $storedPassword);

            if (! $currentPasswordMatches) {
                return back()
                    ->withErrors(['current_password' => 'Kata sandi saat ini salah.'])
                    ->withInput();
            }

            DB::table('users')
                ->where('id', $request->user()->id)
                ->update([
                    'password' => Hash::make($validated['new_password']),
                    'updated_at' => now(),
                ]);

            return back()->with('success', 'Kata sandi berhasil diubah.');
        }

        if ($action === 'photo') {
            $validated = $request->validate([
                'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            ], [
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
                'foto.mimes' => 'Foto harus berformat JPG atau PNG.',
            ]);

            $mime = $validated['foto']->getMimeType();
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;

            if ($extension === null) {
                return back()->withErrors(['foto' => 'Format foto tidak didukung.']);
            }

            $directory = dirname(base_path())
                .DIRECTORY_SEPARATOR.'uploads'
                .DIRECTORY_SEPARATOR.'profil';
            File::ensureDirectoryExists($directory, 0755, true);
            $filename = Str::random(32).'.'.$extension;

            try {
                $validated['foto']->move($directory, $filename);
                DB::table('users')
                    ->where('id', $request->user()->id)
                    ->update(['foto' => $filename, 'updated_at' => now()]);
            } catch (Throwable $exception) {
                $path = $directory.DIRECTORY_SEPARATOR.$filename;

                if (File::exists($path)) {
                    File::delete($path);
                }

                throw $exception;
            }

            return back()->with('success', 'Foto profil diperbarui.');
        }

        abort(422, 'Tindakan profil tidak valid.');
    }

    public function photo(Request $request): BinaryFileResponse
    {
        $filename = basename((string) $request->user()->foto);
        abort_unless($filename !== '' && $filename === $request->user()->foto, 404);

        $path = dirname(base_path())
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.'profil'
            .DIRECTORY_SEPARATOR.$filename;
        abort_unless(File::isFile($path), 404);

        return response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
    }
}
