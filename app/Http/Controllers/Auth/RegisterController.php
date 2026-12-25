<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $data['email'] = strtolower($data['email']);
        if (User::whereRaw('LOWER(email) = ?', [$data['email']])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'The email has already been taken.',
            ]);
        }

        $user = User::create($data + ['role' => 'student']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('lost-reports.index');
    }
}
