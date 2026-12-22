<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Buyer;
use App\Models\Farm;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.register', ['as' => $request->query('as') === 'farm' ? 'farm' : 'buyer']);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => is_string($request->input('email')) ? Str::lower(trim($request->input('email'))) ?: null : $request->input('email'),
            'phone_key' => is_string($request->input('phone')) ? Phone::key($request->input('phone')) : null,
        ]);

        $data = $request->validate([
            'as' => ['required', Rule::in(['buyer', 'farm'])], // staff accounts are made by admin only
            'business' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{7,}$/'],
            'phone_key' => ['nullable', 'unique:users,phone_key'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'type' => ['exclude_unless:as,buyer', 'required', Rule::in(Buyer::TYPES)],
            'address' => ['exclude_unless:as,buyer', 'required', 'string', 'max:255'],
            'buyer_area' => ['exclude_unless:as,buyer', 'required', Rule::in(array_keys(Buyer::AREAS))],
            'farm_area' => ['exclude_unless:as,farm', 'required', Rule::in(Farm::AREAS)],
        ], [
            'phone.regex' => 'Enter a phone number such as 012-345 6789.',
            'phone_key.unique' => 'This phone number already has an account. Log in instead.',
            'email.unique' => 'This email already has an account. Log in instead.',
            'buyer_area.in' => 'Choose one of the areas in the list.',
            'farm_area.in' => 'Choose one of the areas in the list.',
        ], ['business' => 'business or farm name', 'name' => 'your name', 'buyer_area' => 'delivery area', 'farm_area' => 'farm area', 'type' => 'type of business']);

        $role = Role::from($data['as']);
        $user = DB::transaction(function () use ($request, $role, $data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'], 'password' => $data['password']]);
            $user->role = $role;
            $user->save();
            $role === Role::Farm
                ? $user->farm()->create(['name' => $data['business'], 'area' => $data['farm_area'], 'mygap' => $request->boolean('mygap')])
                : $user->buyer()->create(['name' => $data['business'], 'type' => $data['type'], 'address' => $data['address'], 'area' => $data['buyer_area']]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($role->homeRoute());
    }
}
