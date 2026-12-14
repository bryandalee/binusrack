<?php

namespace App\Http\Controllers;

use App\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $stats = [
            'orders' => $user->orders()->count(),
            'active' => $user->orders()->whereIn('status', ['pending_payment', 'waiting_verification', 'processing', 'shipped'])->count(),
            'spent' => $user->orders()->where('status', 'delivered')->sum('total'),
        ];

        return view('account.edit', compact('user', 'stats'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'email' => Input::email($request->input('email')),
            'phone' => Input::phone($request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
        ], [
            'phone.regex' => 'Format nomor HP tidak valid (contoh: 081234567890).',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ]);

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
