<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class EscalationTypeController extends Controller
{
    /**
     * Frame of the escalation template configuration page ("Template
     * Eskalasi"). The Escalation task (T9) replaces this with the real form.
     */
    public function index(): View
    {
        return view('escalations.types');
    }
}
