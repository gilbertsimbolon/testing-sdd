<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class InboxController extends Controller
{
    /**
     * Frame of the Conversations page (three columns like GoHighLevel). The
     * panels are filled by the Inbox task (T6); until then they show an empty
     * state so the menu, route and responsive layout can be checked.
     */
    public function index(): View
    {
        return view('inbox.index');
    }
}
