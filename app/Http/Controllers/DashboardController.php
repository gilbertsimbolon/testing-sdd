<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Placeholder until the dashboard is built in T10. The dashboard is hidden
     * from agents: they are sent to their own landing page (Conversations).
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->homeRoute() !== 'dashboard') {
            return redirect()->route($user->homeRoute());
        }

        return view('dashboard', [
            'user' => $user,
            'roleLabel' => $user->isDeveloper() ? 'Admin' : 'Agent',
        ]);
    }
}
