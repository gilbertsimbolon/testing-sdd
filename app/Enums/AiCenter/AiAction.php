<?php

namespace App\Enums\AiCenter;

enum AiAction: string
{
    case GenerateReply = 'generate_reply';
    case ReplyUsingTemplate = 'reply_using_template';
    case ReplyUsingKnowledgeBase = 'reply_using_knowledge_base';
    case Escalate = 'escalate';
    case AssignHuman = 'assign_human';
    case AddInternalNote = 'add_internal_note';
    case TagConversation = 'tag_conversation';
    case CloseConversation = 'close_conversation';
    case Ignore = 'ignore';
    case MarkSpam = 'mark_spam';
    case NoReply = 'no_reply';
}
