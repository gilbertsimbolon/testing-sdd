<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Conversation;

trait AuthorizesConversationAccess
{
    /**
     * GHL conversations have no per-user owner: every user who holds the
     * `inbox` permission may open them (09.3). A row that is not linked to GHL
     * does not exist for the inbox.
     */
    protected function authorizeConversation(Conversation $conversation): void
    {
        abort_unless(auth()->user()?->can('inbox'), 403);
        abort_if(blank($conversation->ghl_conversation_id), 404);
    }
}
