<?php

declare(strict_types=1);

namespace AlfaMaintenance\Http\Controllers;

use AlfaMaintenance\Support\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController
{
    /**
     * Login admin tersembunyi dari halaman maintenance. Hanya akun admin bypass
     * (root admin yang terdaftar) yang boleh masuk lewat pintu ini.
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $ok = Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
        ], false);

        if (! $ok) {
            return back()
                ->with('maintenance_login_error', 'Email atau password salah.')
                ->withInput(['email' => $data['email']]);
        }

        $user = Auth::user();
        if ($user === null || ! Maintenance::isBypassAdmin($user)) {
            Auth::logout();

            return back()
                ->with('maintenance_login_error', 'Akun ini bukan admin bypass maintenance.')
                ->withInput(['email' => $data['email']]);
        }

        $request->session()->regenerate();

        return redirect('/panel');
    }
}
