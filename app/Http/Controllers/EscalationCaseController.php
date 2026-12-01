<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class EscalationCaseController extends Controller
{
    /**
     * Frame of the escalation case list. The Escalation task (T9) replaces this
     * with the real list; until then the sidebar menu has a page to open.
     */
    public function index(): View
    {
        return view('escalations.index');
    }
}
