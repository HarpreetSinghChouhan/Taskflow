<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('manager');

        return view('profile.edit', compact('user'));
    }

    // Only name and phone are saved. Email and role are never read from the request.
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'name.min'    => 'Full name must be at least 3 characters.',
            'phone.regex' => 'Phone number can contain only digits, spaces, +, - and brackets.',
        ]);

        $request->user()->update([
            'name'  => $data['name'],
            'phone' => $data['phone'] ?? null,
        ]);

        return redirect()->route('profile.edit')->with('success', 'Profile updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => [
                'required', 'string', 'min:6', 'confirmed', 'different:current_password',
                'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[0-9]/', 'regex:/[@#$%^&*!~?<>]/',
            ],
        ], [
            'current_password.current_password' => 'Your current password is not correct.',
            'password.regex'                    => 'Password needs 1 uppercase, 1 lowercase, 1 number and 1 special character (@#$%^&*!~?<>).',
            'password.different'                => 'The new password must be different from the current one.',
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('profile.edit')->with('success', 'Password changed.');
    }
}