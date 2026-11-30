<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    /**
     * Placeholder until the dashboard is built in T10: shows the role of the
     * logged-in user.
     */
    public function __invoke(Request $request): Response
    {
        $roleLabel = $request->user()->isDeveloper() ? 'Admin' : 'Agent';

        return response("Anda berhasil login sebagai {$roleLabel}");
    }
}
