<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'current_password' => ['bail', 'nullable', 'required_with:password', 'string', 'current_password:web'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->name = $data['name'];

        if ($request->filled('password')) {
            $user->password = Hash::make($data['password']);
            $user->remember_token = Str::random(60);
        }

        $user->save();
        $request->session()->regenerate();

        return redirect()->route('profile.edit')->with('status', 'Your profile has been updated.');
    }
}
