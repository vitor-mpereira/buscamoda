<?php

namespace App\Modules\Identity\Http;

use App\Models\User;
use App\Modules\Identity\Actions\CatalogAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class MemberAccountController
{
    public function login(): View
    {
        return view('member.session', ['register' => false]);
    }

    public function register(): View
    {
        return view('member.session', ['register' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:16', 'max:72', 'confirmed'],
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Use uma senha com até 72 bytes.']);
        }
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        $user->sendEmailVerificationNotification();

        return to_route('member.account');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        if (strlen($data['password']) > 72 || ! Auth::attempt([
            'email' => mb_strtolower(trim($data['email'])), 'password' => $data['password'],
        ])) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha inválidos.']);
        }
        $request->session()->regenerate();

        return to_route('member.account');
    }

    public function show(Request $request, CatalogAccess $access): View
    {
        return view('member.account', ['allowed' => $access->allows($request->user())]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('member.login');
    }
}
