<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Where signing in leads: customers to their tickets, agents to the inbox.
     * Admins get the dashboard itself.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        /** @var User $user */
        $user = $request->user();

        return match ($user->role) {
            UserRole::Customer => redirect()->route('tickets.index'),
            UserRole::Agent => redirect()->route('inbox'),
            UserRole::Admin => view('dashboard'),
        };
    }
}
