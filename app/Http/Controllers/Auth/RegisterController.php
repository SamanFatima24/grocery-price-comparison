<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            // Customers and store owners can sign up; admins are created by other admins.
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_STORE_OWNER])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isStoreOwner()) {
            return redirect()->route('owner.store.create')->with('success', 'Welcome! Add your store details to get started.');
        }

        return redirect()->route('home')->with('success', 'Your account has been created.');
    }
}
