<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __invoke(Request $request, Role $role): RedirectResponse
    {
        abort_unless(config('app.demo'), 404);

        // Only seeded demo accounts, never someone who registered.
        $user = User::where('role', $role)->where('email', 'like', '%@demo.test')->orderBy('id')->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($role->homeRoute());
    }
}
