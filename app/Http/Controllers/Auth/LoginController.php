<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Tampilkan form login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Proses autentikasi user.
     *
     * Input "email" pada form bisa berupa email akun login (users.email)
     * ATAU NIK pegawai (employees.nik). Kolom nik hanya ada di tabel
     * employees, bukan di users, sehingga jika input bukan format email,
     * sistem mencari employees.nik lalu me-resolve email akun login melalui
     * relasi employees -> users sebelum memanggil Auth::attempt().
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($credentials['email']);

        if (! filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $employee = Employee::query()->where('nik', $login)->with('user')->first();

            if (! $employee || ! $employee->user) {
                return back()->withErrors([
                    'email' => 'NIK pegawai atau Email yang dimasukkan salah.',
                ])->onlyInput('email');
            }

            $login = $employee->user->email;
        }

        if (! Auth::attempt(['email' => $login, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'NIK pegawai atau Email yang dimasukkan salah.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Logout user.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
