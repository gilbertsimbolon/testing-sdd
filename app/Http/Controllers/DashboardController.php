<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Placeholder until the dashboard is built in T10: shows the role of the
     * logged-in user and a logout button.
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'user' => $user,
            'roleLabel' => $user->isDeveloper() ? 'Admin' : 'Agent',
        ]);
    }
}
