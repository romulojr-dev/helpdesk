<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Customers start on their tickets. Staff get the dashboard.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        if ($request->user()?->isStaff()) {
            return view('dashboard');
        }

        return redirect()->route('tickets.index');
    }
}
