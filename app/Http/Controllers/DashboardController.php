<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class DashboardController extends Controller
{
    /**
     * Placeholder until the dashboard is built in T10.
     */
    public function __invoke(): Response
    {
        return response('Dashboard');
    }
}
