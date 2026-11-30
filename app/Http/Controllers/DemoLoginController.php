<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    /**
     * Sign in as the seeded demo account for a role, without a password.
     */
    public function __invoke(Request $request, UserRole $role): RedirectResponse
    {
        abort_unless((bool) config('helpdesk.demo_mode'), 404);

        $user = User::query()
            ->where('is_demo', true)
            ->where('is_active', true)
            ->where('role', $role)
            ->first();

        abort_if($user === null, 404);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
