<?php

namespace App\Modul1\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modul1\Support\CurrentRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * T4-28: Profil Saya, Ubah kata sandi, dan ganti kata sandi awal (wireframe D4 dan S2).
 */
class ProfilController extends Controller
{
    /** Halaman Profil Saya (semua peran). */
    public function show(Request $request): View
    {
        $user = $request->user();
        $role = CurrentRole::for($user);
        $demo = app()->environment('local')
            ? (config('modul1.demo_accounts', [])[strtolower((string) $user->email)] ?? [])
            : [];

        return view('modul1.profil.index', [
            'user' => $user,
            'roleLabel' => config("modul1.roles.$role", ucfirst($role)),
            'identitas' => CurrentRole::identitas($user),
            'prodi' => $user->studyProgram->name ?? ($demo['prodi'] ?? '-'),
            'wajibGanti' => static::wajibGanti($user),
        ]);
    }

    /** Ubah kata sandi dari halaman Profil (wajib isi kata sandi saat ini). */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('kataSandi', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', static::aturan()],
        ], [], static::label());

        static::simpan($request->user(), $data['password']);

        return back()->with('status', 'Kata sandi berhasil diubah.');
    }

    /** Halaman S2: ganti kata sandi sementara (tidak bisa dilewati). */
    public function showGantiAwal(Request $request): View|RedirectResponse
    {
        if (! static::wajibGanti($request->user()) && ! $request->boolean('pratinjau')) {
            return redirect()->route('dashboard');
        }

        return view('modul1.profil.ganti-awal');
    }

    public function updateGantiAwal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', static::aturan()],
        ], [], static::label());

        if (Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru harus berbeda dari kata sandi sementara.',
            ]);
        }

        static::simpan($request->user(), $data['password']);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil dibuat. Selamat datang!');
    }

    /** Syarat kata sandi (sama dengan S2: minimal 8 karakter, ada huruf dan angka). */
    public static function aturan(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    /** Apakah pengguna masih memakai kata sandi sementara (kolom must_change_password, ERD v1.6). */
    public static function wajibGanti($user): bool
    {
        return (bool) ($user->must_change_password ?? false);
    }

    protected static function simpan($user, string $password): void
    {
        $user->password = Hash::make($password);

        if (Schema::hasColumn($user->getTable(), 'must_change_password')) {
            $user->must_change_password = false;
        }

        $user->save();
    }

    protected static function label(): array
    {
        return [
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ];
    }
}
